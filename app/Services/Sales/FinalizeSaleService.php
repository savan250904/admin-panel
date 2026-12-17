<?php

namespace App\Services\Sales;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\InvoiceSequence;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\StockBalance;
use App\Models\User;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockLedgerService;
use App\Services\Payments\ShiftService;
use App\Services\Tax\TaxCalculatorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FinalizeSaleService
{
    public function __construct(
        private TaxCalculatorService $taxCalculator,
        private StockLedgerService $stockLedger,
        private ShiftService $shiftService,
    ) {}

    /**
     * Save or update a held cart without deducting stock or generating an invoice number.
     *
     * @param  array<string, mixed>  $payload
     */
    public function holdCart(Branch $branch, User $cashier, array $payload): Sale
    {
        $items = $payload['items'] ?? [];

        if (count($items) === 0) {
            throw new SaleValidationException('Cannot hold an empty cart.');
        }

        return DB::transaction(function () use ($branch, $cashier, $payload, $items): Sale {
            $computed = $this->computeInvoice($branch, $payload, $items);

            $heldSale = null;
            if (! empty($payload['held_sale_id'])) {
                $heldSale = Sale::query()
                    ->where('business_id', $branch->business_id)
                    ->where('branch_id', $branch->id)
                    ->where('status', 'held')
                    ->find($payload['held_sale_id']);
            }

            if ($heldSale) {
                $heldSale->items()->delete();
                $heldSale->update([
                    'customer_id' => $computed['customer']?->id,
                    'user_id' => $cashier->id,
                    'tax_mode' => $computed['tax_mode'],
                    'place_of_supply_state_code' => $computed['place_of_supply_state_code'],
                    'is_interstate' => $computed['is_interstate'],
                    'subtotal' => $computed['subtotal'],
                    'discount_total' => $computed['discount_total'],
                    'taxable_total' => $computed['taxable_total'],
                    'cgst_total' => $computed['cgst_total'],
                    'sgst_total' => $computed['sgst_total'],
                    'igst_total' => $computed['igst_total'],
                    'tax_total' => $computed['tax_total'],
                    'grand_total' => $computed['grand_total'],
                    'notes' => $payload['notes'] ?? null,
                ]);
            } else {
                $heldSale = Sale::query()->create([
                    'business_id' => $branch->business_id,
                    'branch_id' => $branch->id,
                    'customer_id' => $computed['customer']?->id,
                    'user_id' => $cashier->id,
                    'status' => 'held',
                    'tax_mode' => $computed['tax_mode'],
                    'place_of_supply_state_code' => $computed['place_of_supply_state_code'],
                    'is_interstate' => $computed['is_interstate'],
                    'subtotal' => $computed['subtotal'],
                    'discount_total' => $computed['discount_total'],
                    'taxable_total' => $computed['taxable_total'],
                    'cgst_total' => $computed['cgst_total'],
                    'sgst_total' => $computed['sgst_total'],
                    'igst_total' => $computed['igst_total'],
                    'tax_total' => $computed['tax_total'],
                    'grand_total' => $computed['grand_total'],
                    'paid_total' => '0.00',
                    'change_due' => '0.00',
                    'notes' => $payload['notes'] ?? null,
                ]);
            }

            foreach ($computed['lines'] as $line) {
                SaleItem::query()->create(array_merge($line['record'], ['sale_id' => $heldSale->id]));
            }

            return $heldSale->fresh(['items', 'customer']);
        }, 3);
    }

    /**
     * Finalize a sale atomically with idempotency, deterministic row locks, and stock ledger updates.
     *
     * @param  array<string, mixed>  $payload
     */
    public function finalize(Branch $branch, User $cashier, array $payload): Sale
    {
        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            $idempotencyKey = (string) Str::uuid();
        }

        $items = $payload['items'] ?? [];
        if (count($items) === 0) {
            throw new SaleValidationException('Cart must contain at least one item.');
        }

        $paymentsInput = $payload['payments'] ?? [];
        if (count($paymentsInput) === 0) {
            throw new SaleValidationException('At least one payment entry is required.');
        }

        return DB::transaction(function () use ($branch, $cashier, $payload, $items, $paymentsInput, $idempotencyKey): Sale {
            // 1. Idempotency check inside transaction
            $existing = Sale::query()
                ->where('business_id', $branch->business_id)
                ->where('idempotency_key', $idempotencyKey)
                ->where('status', 'completed')
                ->first();

            if ($existing) {
                return $existing->load(['items', 'payments', 'customer', 'branch']);
            }

            // 2. Require an open register shift
            $shift = Shift::query()
                ->where('branch_id', $branch->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->latest('opened_at')
                ->first();

            if (! $shift) {
                throw new ShiftRequiredException('An open register shift is required before completing sales.');
            }

            // 3. Recompute prices, discounts, and GST server-side
            $computed = $this->computeInvoice($branch, $payload, $items);

            // 4. Validate and normalize tender payments
            $normalizedPayments = $this->normalizePayments($paymentsInput, $computed['grand_total']);

            // 5. Lock branch stock balances in ascending variant ID order to prevent deadlocks
            $requestedQtyByVariant = [];
            $variantModels = [];
            foreach ($computed['lines'] as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $variantModels[$variant->id] = $variant;

                if ($variant->product->is_service) {
                    continue;
                }

                $existingQty = $requestedQtyByVariant[$variant->id] ?? '0.0000';
                $requestedQtyByVariant[$variant->id] = bcadd($existingQty, $line['record']['quantity'], 4);
            }

            $variantIds = array_keys($requestedQtyByVariant);
            sort($variantIds, SORT_NUMERIC);

            $allowNegative = (bool) ($branch->business?->allow_negative_stock ?? false);
            $lockedBalances = [];

            foreach ($variantIds as $variantId) {
                $balance = StockBalance::query()
                    ->where('branch_id', $branch->id)
                    ->where('product_variant_id', $variantId)
                    ->lockForUpdate()
                    ->first();

                if (! $balance) {
                    $balance = StockBalance::query()->create([
                        'business_id' => $branch->business_id,
                        'branch_id' => $branch->id,
                        'product_variant_id' => $variantId,
                        'quantity' => '0.0000',
                        'avg_cost' => $variantModels[$variantId]->cost_price ?? '0.00',
                    ]);
                    $balance = StockBalance::query()->whereKey($balance->id)->lockForUpdate()->firstOrFail();
                }

                $needed = $requestedQtyByVariant[$variantId];
                $remaining = bcsub((string) $balance->quantity, $needed, 4);

                if (! $allowNegative && bccomp($remaining, '0.0000', 4) < 0) {
                    throw new InsufficientStockException(
                        "Insufficient stock for {$variantModels[$variantId]->displayName()}. Available: {$balance->quantity}, requested: {$needed}."
                    );
                }

                $lockedBalances[$variantId] = $balance;
            }

            // 6. Allocate unique sequential invoice number
            $invoiceNumber = $this->nextInvoiceNumber($branch);

            // 7. Create or convert held sale
            $sale = null;
            if (! empty($payload['held_sale_id'])) {
                $sale = Sale::query()
                    ->where('business_id', $branch->business_id)
                    ->where('branch_id', $branch->id)
                    ->where('status', 'held')
                    ->lockForUpdate()
                    ->find($payload['held_sale_id']);
            }

            $saleData = [
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'register_id' => $shift->register_id,
                'shift_id' => $shift->id,
                'customer_id' => $computed['customer']?->id,
                'user_id' => $cashier->id,
                'invoice_number' => $invoiceNumber,
                'idempotency_key' => $idempotencyKey,
                'status' => 'completed',
                'tax_mode' => $computed['tax_mode'],
                'place_of_supply_state_code' => $computed['place_of_supply_state_code'],
                'is_interstate' => $computed['is_interstate'],
                'subtotal' => $computed['subtotal'],
                'discount_total' => $computed['discount_total'],
                'taxable_total' => $computed['taxable_total'],
                'cgst_total' => $computed['cgst_total'],
                'sgst_total' => $computed['sgst_total'],
                'igst_total' => $computed['igst_total'],
                'tax_total' => $computed['tax_total'],
                'grand_total' => $computed['grand_total'],
                'paid_total' => $computed['grand_total'],
                'change_due' => $normalizedPayments['change_due'],
                'notes' => $payload['notes'] ?? null,
                'sold_at' => now('UTC'),
            ];

            if ($sale) {
                $sale->items()->delete();
                $sale->update($saleData);
            } else {
                $sale = Sale::query()->create($saleData);
            }

            // 8. Persist line items with historical cost snapshots and deduct stock atomically
            foreach ($computed['lines'] as $line) {
                /** @var ProductVariant $variant */
                $variant = $line['variant'];
                $record = $line['record'];

                $costSnapshot = isset($lockedBalances[$variant->id])
                    ? (string) $lockedBalances[$variant->id]->avg_cost
                    : (string) $variant->cost_price;

                $record['unit_cost_snapshot'] = $costSnapshot;
                $record['sale_id'] = $sale->id;

                SaleItem::query()->create($record);

                if (! $variant->product->is_service) {
                    $negDelta = bcmul((string) $record['quantity'], '-1', 4);
                    $this->stockLedger->adjustStock(
                        branch: $branch,
                        variant: $variant,
                        quantityDelta: $negDelta,
                        movementType: 'sale',
                        actor: $cashier,
                        unitCost: $costSnapshot,
                        sourceType: Sale::class,
                        sourceId: $sale->id,
                        notes: "POS Sale {$invoiceNumber}",
                        allowNegative: $allowNegative,
                    );
                }
            }

            // 9. Record payments and cash drawer movements
            foreach ($normalizedPayments['entries'] as $entry) {
                $payment = Payment::query()->create([
                    'business_id' => $branch->business_id,
                    'branch_id' => $branch->id,
                    'sale_id' => $sale->id,
                    'user_id' => $cashier->id,
                    'method' => $entry['method'],
                    'amount' => $entry['amount'],
                    'tendered_amount' => $entry['tendered_amount'],
                    'reference_code' => $entry['reference_code'],
                    'paid_at' => now('UTC'),
                ]);

                if ($entry['method'] === 'cash' && bccomp($entry['amount'], '0.00', 2) > 0) {
                    $this->shiftService->recordCashMovement(
                        shift: $shift,
                        user: $cashier,
                        type: 'sale_cash',
                        amount: $entry['amount'],
                        referenceType: Payment::class,
                        referenceId: $payment->id,
                        notes: "Cash sale {$invoiceNumber}",
                    );
                }
            }

            AuditLog::query()->create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'user_id' => $cashier->id,
                'action' => 'sale.completed',
                'auditable_type' => Sale::class,
                'auditable_id' => $sale->id,
                'new_values' => [
                    'invoice_number' => $invoiceNumber,
                    'grand_total' => $computed['grand_total'],
                    'items_count' => count($computed['lines']),
                ],
                'created_at' => now('UTC'),
            ]);

            return $sale->fresh(['items', 'payments', 'customer', 'branch', 'cashier']);
        }, 3);
    }

    /**
     * Recompute line & invoice totals authoritatively from database records.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function computeInvoice(Branch $branch, array $payload, array $items): array
    {
        $business = $branch->business;
        $taxMode = (string) ($payload['tax_mode'] ?? $business?->tax_mode ?? 'exclusive');
        if (! in_array($taxMode, ['exclusive', 'inclusive', 'exempt'], true)) {
            $taxMode = 'exclusive';
        }

        $customer = null;
        if (! empty($payload['customer_id'])) {
            $customer = Customer::query()
                ->where('business_id', $branch->business_id)
                ->find($payload['customer_id']);
        }

        $placeOfSupply = (string) ($customer?->state_code ?: $branch->state_code);
        $isInterstate = $placeOfSupply !== '' && $placeOfSupply !== $branch->state_code;

        $variantIds = array_values(array_unique(array_map(
            fn (array $row): int => (int) ($row['product_variant_id'] ?? 0),
            $items
        )));

        $variants = ProductVariant::query()
            ->with(['product.unit', 'product.taxRate'])
            ->where('business_id', $branch->business_id)
            ->whereIn('id', $variantIds)
            ->get()
            ->keyBy('id');

        $preOrderLines = [];
        $subtotalGross = '0.00';
        $itemDiscountTotal = '0.00';
        $netBeforeOrderDiscount = '0.00';

        foreach ($items as $item) {
            $variantId = (int) ($item['product_variant_id'] ?? 0);
            $variant = $variants->get($variantId);
            if (! $variant || ! $variant->is_active || ! $variant->product || ! $variant->product->is_active) {
                throw new SaleValidationException('One or more selected products are unavailable.');
            }

            $qty = number_format((float) ($item['quantity'] ?? 0), 4, '.', '');
            if (bccomp($qty, '0.0000', 4) <= 0) {
                throw new SaleValidationException("Quantity for {$variant->displayName()} must be greater than zero.");
            }

            $unitPrice = (string) $variant->retail_price;
            $gross = $this->taxCalculator->roundMoney(bcmul($qty, $unitPrice, 6));

            $itemDiscType = ($item['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
            $itemDiscValue = (string) ($item['discount_value'] ?? '0');

            $preCalc = $this->taxCalculator->calculateLine(
                quantity: $qty,
                unitPrice: $unitPrice,
                discountType: $itemDiscType,
                discountValue: $itemDiscValue,
                taxRatePercent: '0.0000',
                taxMode: 'exempt',
                isInterstate: $isInterstate,
            );

            $lineAfterItemDiscount = $preCalc['line_total'];
            $subtotalGross = bcadd($subtotalGross, $gross, 2);
            $itemDiscountTotal = bcadd($itemDiscountTotal, $preCalc['discount_amount'], 2);
            $netBeforeOrderDiscount = bcadd($netBeforeOrderDiscount, $lineAfterItemDiscount, 2);

            $taxRatePercent = $variant->product->taxRate && ! $variant->product->taxRate->is_exempt
                ? (string) $variant->product->taxRate->rate
                : '0.0000';

            $preOrderLines[] = [
                'variant' => $variant,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'gross' => $gross,
                'item_discount_type' => $itemDiscType,
                'item_discount_value' => $this->taxCalculator->roundMoney($itemDiscValue),
                'item_discount_amount' => $preCalc['discount_amount'],
                'net_after_item_discount' => $lineAfterItemDiscount,
                'tax_rate_percent' => $taxRatePercent,
            ];
        }

        // Order-level discount allocation across lines so GST totals always reconcile exactly.
        $orderDiscountType = ($payload['order_discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed';
        $orderDiscountValue = (string) ($payload['order_discount_value'] ?? '0');

        if ($orderDiscountType === 'percent') {
            $pct = bccomp($orderDiscountValue, '100', 4) > 0 ? '100' : (bccomp($orderDiscountValue, '0', 4) < 0 ? '0' : $orderDiscountValue);
            $orderDiscountAmount = $this->taxCalculator->roundMoney(
                bcdiv(bcmul($netBeforeOrderDiscount, $pct, 6), '100', 6)
            );
        } else {
            $orderDiscountAmount = bccomp($orderDiscountValue, '0', 2) < 0 ? '0.00' : $this->taxCalculator->roundMoney($orderDiscountValue);
        }

        if (bccomp($orderDiscountAmount, $netBeforeOrderDiscount, 2) > 0) {
            $orderDiscountAmount = $netBeforeOrderDiscount;
        }

        $allocatedSoFar = '0.00';
        $lineCount = count($preOrderLines);
        $finalLines = [];
        $taxableTotal = '0.00';
        $cgstTotal = '0.00';
        $sgstTotal = '0.00';
        $igstTotal = '0.00';
        $taxTotal = '0.00';
        $grandTotal = '0.00';
        $totalDiscountAll = bcadd($itemDiscountTotal, $orderDiscountAmount, 2);

        foreach ($preOrderLines as $idx => $line) {
            $orderShare = '0.00';
            if (bccomp($orderDiscountAmount, '0.00', 2) > 0 && bccomp($netBeforeOrderDiscount, '0.00', 2) > 0) {
                if ($idx === $lineCount - 1) {
                    $orderShare = bcsub($orderDiscountAmount, $allocatedSoFar, 2);
                } else {
                    $ratio = bcdiv($line['net_after_item_discount'], $netBeforeOrderDiscount, 8);
                    $orderShare = $this->taxCalculator->roundMoney(bcmul($orderDiscountAmount, $ratio, 6));
                    $allocatedSoFar = bcadd($allocatedSoFar, $orderShare, 2);
                }
            }

            $combinedDiscount = bcadd($line['item_discount_amount'], $orderShare, 2);
            $calc = $this->taxCalculator->calculateLine(
                quantity: $line['qty'],
                unitPrice: $line['unit_price'],
                discountType: 'fixed',
                discountValue: $combinedDiscount,
                taxRatePercent: $line['tax_rate_percent'],
                taxMode: $taxMode,
                isInterstate: $isInterstate,
            );

            $taxableTotal = bcadd($taxableTotal, $calc['taxable_amount'], 2);
            $cgstTotal = bcadd($cgstTotal, $calc['cgst_amount'], 2);
            $sgstTotal = bcadd($sgstTotal, $calc['sgst_amount'], 2);
            $igstTotal = bcadd($igstTotal, $calc['igst_amount'], 2);
            $taxTotal = bcadd($taxTotal, $calc['tax_amount'], 2);
            $grandTotal = bcadd($grandTotal, $calc['line_total'], 2);

            /** @var ProductVariant $variant */
            $variant = $line['variant'];

            $finalLines[] = [
                'variant' => $variant,
                'record' => [
                    'product_variant_id' => $variant->id,
                    'product_name_snapshot' => $variant->product->name,
                    'variant_name_snapshot' => $variant->name,
                    'sku_snapshot' => $variant->sku,
                    'hsn_sac_snapshot' => $variant->product->hsn_sac_code,
                    'unit_short_snapshot' => $variant->product->unit?->short_name ?? 'PCS',
                    'quantity' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'unit_cost_snapshot' => $variant->cost_price,
                    'discount_type' => $line['item_discount_type'],
                    'discount_value' => $line['item_discount_value'],
                    'discount_amount' => $calc['discount_amount'],
                    'tax_rate_snapshot' => $line['tax_rate_percent'],
                    'taxable_amount' => $calc['taxable_amount'],
                    'cgst_amount' => $calc['cgst_amount'],
                    'sgst_amount' => $calc['sgst_amount'],
                    'igst_amount' => $calc['igst_amount'],
                    'tax_amount' => $calc['tax_amount'],
                    'line_total' => $calc['line_total'],
                ],
            ];
        }

        return [
            'customer' => $customer,
            'tax_mode' => $taxMode,
            'place_of_supply_state_code' => $placeOfSupply,
            'is_interstate' => $isInterstate,
            'subtotal' => $subtotalGross,
            'discount_total' => $totalDiscountAll,
            'taxable_total' => $taxableTotal,
            'cgst_total' => $cgstTotal,
            'sgst_total' => $sgstTotal,
            'igst_total' => $igstTotal,
            'tax_total' => $taxTotal,
            'grand_total' => $grandTotal,
            'lines' => $finalLines,
        ];
    }

    /**
     * Validate tender rows and calculate exact settled amounts + change due.
     *
     * @param  array<int, array<string, mixed>>  $paymentsInput
     * @return array{change_due: string, entries: array<int, array<string, mixed>>}
     */
    private function normalizePayments(array $paymentsInput, string $grandTotal): array
    {
        $allowedMethods = ['cash', 'card', 'upi', 'bank_transfer'];
        $totalTendered = '0.00';
        $nonCashTotal = '0.00';
        $cashTotal = '0.00';
        $normalized = [];

        foreach ($paymentsInput as $row) {
            $method = (string) ($row['method'] ?? '');
            if (! in_array($method, $allowedMethods, true)) {
                throw new SaleValidationException("Unsupported payment method: {$method}.");
            }

            $tendered = $this->taxCalculator->roundMoney((string) ($row['amount'] ?? '0'));
            if (bccomp($tendered, '0.00', 2) <= 0) {
                throw new SaleValidationException('Payment amount must be greater than zero.');
            }

            $totalTendered = bcadd($totalTendered, $tendered, 2);
            if ($method === 'cash') {
                $cashTotal = bcadd($cashTotal, $tendered, 2);
            } else {
                $nonCashTotal = bcadd($nonCashTotal, $tendered, 2);
            }

            $normalized[] = [
                'method' => $method,
                'tendered_amount' => $tendered,
                'amount' => $tendered,
                'reference_code' => isset($row['reference_code']) && $row['reference_code'] !== ''
                    ? mb_substr((string) $row['reference_code'], 0, 100)
                    : null,
            ];
        }

        if (bccomp($totalTendered, $grandTotal, 2) < 0) {
            throw new SaleValidationException("Total payment ({$totalTendered}) is less than grand total ({$grandTotal}).");
        }

        if (bccomp($nonCashTotal, $grandTotal, 2) > 0) {
            throw new SaleValidationException('Card/UPI/Bank payments cannot exceed the invoice total.');
        }

        $changeDue = bcsub($totalTendered, $grandTotal, 2);
        if (bccomp($changeDue, $cashTotal, 2) > 0) {
            throw new SaleValidationException('Change due cannot exceed cash tendered.');
        }

        // Deduct change due from the cash payment entry so sum(payments.amount) === grand_total.
        $remainingChangeToDeduct = $changeDue;
        foreach ($normalized as &$entry) {
            if ($entry['method'] === 'cash' && bccomp($remainingChangeToDeduct, '0.00', 2) > 0) {
                if (bccomp($entry['amount'], $remainingChangeToDeduct, 2) >= 0) {
                    $entry['amount'] = bcsub($entry['amount'], $remainingChangeToDeduct, 2);
                    $remainingChangeToDeduct = '0.00';
                } else {
                    $remainingChangeToDeduct = bcsub($remainingChangeToDeduct, $entry['amount'], 2);
                    $entry['amount'] = '0.00';
                }
            }
        }
        unset($entry);

        return [
            'change_due' => $changeDue,
            'entries' => $normalized,
        ];
    }

    private function nextInvoiceNumber(Branch $branch): string
    {
        $now = now($branch->business?->timezone ?? 'Asia/Kolkata');
        $year = (int) $now->format('Y');
        $month = (int) $now->format('n');
        $fyStart = $month >= 4 ? $year : $year - 1;
        $fiscalYear = sprintf('%d-%02d', $fyStart, ($fyStart + 1) % 100);
        $shortFy = sprintf('%02d%02d', $fyStart % 100, ($fyStart + 1) % 100);

        $sequence = InvoiceSequence::query()
            ->where('branch_id', $branch->id)
            ->where('series_key', 'INV')
            ->where('fiscal_year', $fiscalYear)
            ->lockForUpdate()
            ->first();

        if (! $sequence) {
            $sequence = InvoiceSequence::query()->create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'series_key' => 'INV',
                'fiscal_year' => $fiscalYear,
                'prefix' => $branch->invoice_prefix,
                'last_number' => 0,
            ]);
            $sequence = InvoiceSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
        }

        $next = $sequence->last_number + 1;
        $sequence->update(['last_number' => $next]);

        return $sequence->prefix.$shortFy.'-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
