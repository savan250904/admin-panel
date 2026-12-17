<?php

namespace App\Livewire\Pos;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Customer;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Payments\ShiftService;
use App\Services\Sales\FinalizeSaleService;
use App\Services\Sales\SaleValidationException;
use App\Services\Sales\ShiftRequiredException;
use App\Services\Tax\TaxCalculatorService;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts::app')]
#[Title('POS Billing Terminal')]
class PosTerminal extends Component
{
    public string $search = '';

    public ?int $selectedCategoryId = null;

    public ?int $customerId = null;

    public string $taxMode = 'exclusive';

    public string $orderDiscountType = 'fixed';

    public string $orderDiscountValue = '0';

    public string $notes = '';

    public ?int $heldSaleId = null;

    public string $idempotencyKey = '';

    /** @var array<int, array<string, mixed>> */
    public array $cartItems = [];

    // Payment UI state
    public string $paymentTab = 'cash';

    public string $tenderedCash = '';

    public string $paymentReference = '';

    /** @var array<int, array<string, string>> */
    public array $splitPayments = [
        ['method' => 'cash', 'amount' => '', 'reference_code' => ''],
        ['method' => 'upi', 'amount' => '', 'reference_code' => ''],
    ];

    // Modals & notifications
    public bool $showOpenShiftModal = false;

    public ?int $registerId = null;

    public string $openingCash = '2000.00';

    public string $openingNotes = '';

    public bool $showCloseShiftModal = false;

    public string $countedCash = '';

    public string $closingNotes = '';

    public bool $showHeldModal = false;

    public bool $showCustomerModal = false;

    public string $newCustomerName = '';

    public string $newCustomerPhone = '';

    public string $newCustomerGstin = '';

    public string $newCustomerStateCode = '24';

    public string $newCustomerStateName = 'Gujarat';

    public ?int $completedSaleId = null;

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('pos.sell');

        $user = Auth::user();
        $branch = $this->resolveBranch();

        $this->taxMode = $user->business?->tax_mode ?? 'exclusive';
        $this->idempotencyKey = (string) Str::uuid();

        $walkIn = Customer::query()
            ->where('business_id', $user->business_id)
            ->where('is_walk_in', true)
            ->first();

        $this->customerId = $walkIn?->id;

        if ($branch) {
            $this->registerId = Register::query()
                ->where('branch_id', $branch->id)
                ->where('is_active', true)
                ->value('id');
        }
    }

    public function selectCategory(?int $categoryId): void
    {
        $this->selectedCategoryId = $categoryId;
    }

    public function handleBarcodeEnter(): void
    {
        $term = trim($this->search);
        if ($term === '') {
            return;
        }

        $user = Auth::user();

        $exactVariant = ProductVariant::query()
            ->with('product')
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->where(function ($q) use ($term): void {
                $q->where('barcode', $term)->orWhere('sku', $term);
            })
            ->first();

        if ($exactVariant) {
            $this->addVariant($exactVariant->id);
            $this->search = '';

            return;
        }

        $matches = ProductVariant::query()
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->whereHas('product', fn ($q) => $q->where('is_active', true)->where('name', 'like', '%'.$term.'%'))
            ->limit(2)
            ->get();

        if ($matches->count() === 1) {
            $this->addVariant($matches->first()->id);
            $this->search = '';
        }
    }

    public function addVariant(int $variantId): void
    {
        Gate::authorize('pos.sell');
        $this->errorMessage = '';
        $this->statusMessage = '';

        $user = Auth::user();
        $branch = $this->resolveBranch();

        if (! $branch) {
            $this->errorMessage = 'No active branch found for your account.';

            return;
        }

        $variant = ProductVariant::query()
            ->with(['product.unit', 'product.taxRate'])
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->find($variantId);

        if (! $variant || ! $variant->product || ! $variant->product->is_active) {
            $this->errorMessage = 'Selected product is unavailable.';

            return;
        }

        $stockQty = $this->branchStockForVariant($branch->id, $variant->id);
        $allowNegative = (bool) ($user->business?->allow_negative_stock ?? false);

        $existingIndex = $this->findCartIndex($variant->id);
        $nextQty = $existingIndex !== null
            ? bcadd((string) $this->cartItems[$existingIndex]['quantity'], '1', 4)
            : '1.0000';

        if (! $variant->product->is_service && ! $allowNegative && bccomp($nextQty, $stockQty, 4) > 0) {
            $this->errorMessage = "Insufficient stock for {$variant->displayName()} in {$branch->name} (Available: ".number_format((float) $stockQty, 2).').';

            return;
        }

        if ($existingIndex !== null) {
            $this->cartItems[$existingIndex]['quantity'] = (float) $nextQty;
        } else {
            $taxRate = $variant->product->taxRate && ! $variant->product->taxRate->is_exempt
                ? (string) $variant->product->taxRate->rate
                : '0.0000';

            $this->cartItems[] = [
                'product_variant_id' => $variant->id,
                'name' => $variant->displayName(),
                'sku' => $variant->sku,
                'hsn' => $variant->product->hsn_sac_code ?: '-',
                'unit' => $variant->product->unit?->short_name ?? 'PCS',
                'unit_price' => (string) $variant->retail_price,
                'tax_rate' => $taxRate,
                'is_service' => (bool) $variant->product->is_service,
                'stock_available' => (float) $stockQty,
                'quantity' => 1,
                'discount_type' => 'fixed',
                'discount_value' => '0',
            ];
        }

        $this->syncDefaultCashTender();
    }

    public function incrementQty(int $index): void
    {
        if (! isset($this->cartItems[$index])) {
            return;
        }

        $variantId = (int) $this->cartItems[$index]['product_variant_id'];
        $this->addVariant($variantId);
    }

    public function decrementQty(int $index): void
    {
        if (! isset($this->cartItems[$index])) {
            return;
        }

        $current = (float) $this->cartItems[$index]['quantity'];
        if ($current <= 1) {
            $this->removeCartItem($index);

            return;
        }

        $this->cartItems[$index]['quantity'] = $current - 1;
        $this->syncDefaultCashTender();
    }

    public function updateCartQty(int $index, mixed $qty): void
    {
        if (! isset($this->cartItems[$index])) {
            return;
        }

        $this->errorMessage = '';
        $num = (float) $qty;
        if ($num <= 0) {
            $this->removeCartItem($index);

            return;
        }

        $user = Auth::user();
        $branch = $this->resolveBranch();
        $item = $this->cartItems[$index];

        if ($branch && ! $item['is_service'] && ! ($user->business?->allow_negative_stock ?? false)) {
            $avail = (float) $this->branchStockForVariant($branch->id, (int) $item['product_variant_id']);
            if ($num > $avail) {
                $this->errorMessage = "Only {$avail} {$item['unit']} available for {$item['name']}.";
                $this->cartItems[$index]['quantity'] = max(1, floor($avail));

                return;
            }
        }

        $this->cartItems[$index]['quantity'] = $num;
        $this->syncDefaultCashTender();
    }

    public function removeCartItem(int $index): void
    {
        if (! isset($this->cartItems[$index])) {
            return;
        }

        array_splice($this->cartItems, $index, 1);
        $this->syncDefaultCashTender();
    }

    public function clearCart(): void
    {
        $this->cartItems = [];
        $this->heldSaleId = null;
        $this->orderDiscountValue = '0';
        $this->notes = '';
        $this->tenderedCash = '';
        $this->paymentReference = '';
        $this->errorMessage = '';
        $this->statusMessage = '';
        $this->idempotencyKey = (string) Str::uuid();
    }

    public function setExactCash(): void
    {
        $totals = $this->computePreview();
        $this->paymentTab = 'cash';
        $this->tenderedCash = $totals['grand_total'];
    }

    public function addCashDenomination(int $amount): void
    {
        $this->paymentTab = 'cash';
        $current = is_numeric($this->tenderedCash) ? $this->tenderedCash : '0.00';
        $this->tenderedCash = bcadd((string) $current, (string) $amount, 2);
    }

    public function addSplitRow(): void
    {
        if (count($this->splitPayments) < 4) {
            $this->splitPayments[] = ['method' => 'card', 'amount' => '', 'reference_code' => ''];
        }
    }

    public function removeSplitRow(int $idx): void
    {
        if (count($this->splitPayments) > 1 && isset($this->splitPayments[$idx])) {
            array_splice($this->splitPayments, $idx, 1);
        }
    }

    public function holdCurrentCart(): void
    {
        Gate::authorize('pos.sell');
        $this->errorMessage = '';
        $this->statusMessage = '';

        $branch = $this->resolveBranch();
        if (! $branch) {
            $this->errorMessage = 'Active branch required.';

            return;
        }

        try {
            $sale = app(FinalizeSaleService::class)->holdCart($branch, Auth::user(), [
                'held_sale_id' => $this->heldSaleId,
                'customer_id' => $this->customerId,
                'tax_mode' => $this->taxMode,
                'order_discount_type' => $this->orderDiscountType,
                'order_discount_value' => $this->orderDiscountValue,
                'notes' => $this->notes,
                'items' => $this->cartItems,
            ]);

            $this->clearCart();
            $this->statusMessage = "Cart held (#{$sale->id}). You can resume it anytime from Held Carts.";
        } catch (SaleValidationException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function resumeHeldCart(int $saleId): void
    {
        Gate::authorize('pos.sell');
        $branch = $this->resolveBranch();
        if (! $branch) {
            return;
        }

        $sale = Sale::query()
            ->with(['items.variant.product.unit', 'items.variant.product.taxRate'])
            ->where('business_id', Auth::user()->business_id)
            ->where('branch_id', $branch->id)
            ->where('status', 'held')
            ->find($saleId);

        if (! $sale) {
            $this->errorMessage = 'Held cart could not be found.';

            return;
        }

        $this->cartItems = [];
        foreach ($sale->items as $item) {
            if (! $item->variant) {
                continue;
            }
            $stock = $this->branchStockForVariant($branch->id, $item->product_variant_id);
            $this->cartItems[] = [
                'product_variant_id' => $item->product_variant_id,
                'name' => $item->variant->displayName(),
                'sku' => $item->sku_snapshot,
                'hsn' => $item->hsn_sac_snapshot ?: '-',
                'unit' => $item->unit_short_snapshot,
                'unit_price' => (string) $item->variant->retail_price,
                'tax_rate' => (string) ($item->variant->product?->taxRate?->rate ?? '0.0000'),
                'is_service' => (bool) ($item->variant->product?->is_service ?? false),
                'stock_available' => (float) $stock,
                'quantity' => (float) $item->quantity,
                'discount_type' => $item->discount_type,
                'discount_value' => (string) $item->discount_value,
            ];
        }

        $this->heldSaleId = $sale->id;
        $this->customerId = $sale->customer_id;
        $this->taxMode = $sale->tax_mode;
        $this->notes = (string) ($sale->notes ?? '');
        $this->showHeldModal = false;
        $this->syncDefaultCashTender();
        $this->statusMessage = "Resumed held cart #{$sale->id}.";
    }

    public function discardHeldCart(int $saleId): void
    {
        Gate::authorize('pos.sell');
        $branch = $this->resolveBranch();
        if (! $branch) {
            return;
        }

        Sale::query()
            ->where('business_id', Auth::user()->business_id)
            ->where('branch_id', $branch->id)
            ->where('status', 'held')
            ->whereKey($saleId)
            ->delete();

        $this->statusMessage = 'Held cart discarded.';
    }

    public function openShift(): void
    {
        Gate::authorize('pos.shift');
        $this->errorMessage = '';

        $validated = $this->validate([
            'registerId' => ['required', 'integer'],
            'openingCash' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'openingNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = $this->resolveBranch();
        if (! $branch) {
            $this->errorMessage = 'Active branch required.';

            return;
        }

        $register = Register::query()
            ->where('branch_id', $branch->id)
            ->findOrFail((int) $validated['registerId']);

        try {
            app(ShiftService::class)->openShift(
                $branch,
                $register,
                Auth::user(),
                number_format((float) $validated['openingCash'], 2, '.', ''),
                $validated['openingNotes'] ?? null
            );

            $this->showOpenShiftModal = false;
            $this->openingNotes = '';
            $this->statusMessage = 'Register shift opened. POS billing is active.';
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function openCloseShiftModal(): void
    {
        Gate::authorize('pos.shift');
        $branch = $this->resolveBranch();
        if (! $branch) {
            return;
        }

        $shiftService = app(ShiftService::class);
        $shift = $shiftService->activeShiftForBranch($branch->id);
        if (! $shift) {
            $this->errorMessage = 'No open shift to close.';

            return;
        }

        $this->countedCash = $shiftService->expectedCashForShift($shift);
        $this->closingNotes = '';
        $this->showCloseShiftModal = true;
    }

    public function closeShift(): void
    {
        Gate::authorize('pos.shift');
        $this->errorMessage = '';

        $validated = $this->validate([
            'countedCash' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'closingNotes' => ['nullable', 'string', 'max:255'],
        ]);

        $branch = $this->resolveBranch();
        if (! $branch) {
            return;
        }

        $shiftService = app(ShiftService::class);
        $shift = $shiftService->activeShiftForBranch($branch->id);

        if (! $shift) {
            $this->errorMessage = 'No open shift found.';

            return;
        }

        try {
            $closed = $shiftService->closeShift(
                $shift,
                Auth::user(),
                number_format((float) $validated['countedCash'], 2, '.', ''),
                $validated['closingNotes'] ?? null
            );

            $this->showCloseShiftModal = false;
            $this->statusMessage = "Shift closed. Variance: ₹{$closed->variance}.";
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function saveQuickCustomer(): void
    {
        Gate::authorize('customers.manage');

        $validated = $this->validate([
            'newCustomerName' => ['required', 'string', 'max:120'],
            'newCustomerPhone' => ['nullable', 'string', 'max:32'],
            'newCustomerGstin' => ['nullable', 'string', 'max:20'],
            'newCustomerStateCode' => ['required', 'string', 'max:5'],
            'newCustomerStateName' => ['required', 'string', 'max:60'],
        ]);

        $customer = Customer::query()->create([
            'business_id' => Auth::user()->business_id,
            'name' => $validated['newCustomerName'],
            'phone' => $validated['newCustomerPhone'] ?: null,
            'gstin' => $validated['newCustomerGstin'] ? strtoupper($validated['newCustomerGstin']) : null,
            'state_code' => $validated['newCustomerStateCode'],
            'state_name' => $validated['newCustomerStateName'],
            'is_walk_in' => false,
            'is_active' => true,
        ]);

        $this->customerId = $customer->id;
        $this->newCustomerName = '';
        $this->newCustomerPhone = '';
        $this->newCustomerGstin = '';
        $this->showCustomerModal = false;
        $this->statusMessage = "Customer {$customer->name} added and selected.";
    }

    public function completeSale(): void
    {
        Gate::authorize('pos.sell');
        $this->errorMessage = '';
        $this->statusMessage = '';

        $branch = $this->resolveBranch();
        if (! $branch) {
            $this->errorMessage = 'Active branch required.';

            return;
        }

        if (count($this->cartItems) === 0) {
            $this->errorMessage = 'Add at least one item to complete a sale.';

            return;
        }

        $preview = $this->computePreview();
        $payments = [];

        if ($this->paymentTab === 'split') {
            foreach ($this->splitPayments as $row) {
                if (is_numeric($row['amount']) && (float) $row['amount'] > 0) {
                    $payments[] = [
                        'method' => $row['method'],
                        'amount' => $row['amount'],
                        'reference_code' => $row['reference_code'] ?? '',
                    ];
                }
            }
        } elseif ($this->paymentTab === 'cash') {
            $cashAmt = is_numeric($this->tenderedCash) && (float) $this->tenderedCash > 0
                ? $this->tenderedCash
                : $preview['grand_total'];

            $payments[] = [
                'method' => 'cash',
                'amount' => $cashAmt,
                'reference_code' => null,
            ];
        } else {
            $payments[] = [
                'method' => $this->paymentTab,
                'amount' => $preview['grand_total'],
                'reference_code' => $this->paymentReference,
            ];
        }

        try {
            $sale = app(FinalizeSaleService::class)->finalize($branch, Auth::user(), [
                'idempotency_key' => $this->idempotencyKey,
                'held_sale_id' => $this->heldSaleId,
                'customer_id' => $this->customerId,
                'tax_mode' => $this->taxMode,
                'order_discount_type' => $this->orderDiscountType,
                'order_discount_value' => $this->orderDiscountValue,
                'notes' => $this->notes,
                'items' => $this->cartItems,
                'payments' => $payments,
            ]);

            $this->completedSaleId = $sale->id;
            $this->clearCart();
            $this->statusMessage = "Invoice {$sale->invoice_number} completed!";
        } catch (ShiftRequiredException|InsufficientStockException|SaleValidationException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function computePreview(): array
    {
        $user = Auth::user();
        $branch = $this->resolveBranch();
        $calc = app(TaxCalculatorService::class);

        $customer = $this->customerId
            ? Customer::query()->where('business_id', $user->business_id)->find($this->customerId)
            : null;

        $placeOfSupply = (string) ($customer?->state_code ?: ($branch?->state_code ?? '24'));
        $isInterstate = $branch !== null && $placeOfSupply !== $branch->state_code;

        $subtotal = '0.00';
        $itemDiscTotal = '0.00';
        $netBeforeOrder = '0.00';
        $preLines = [];

        foreach ($this->cartItems as $item) {
            $qty = number_format(max(0, (float) ($item['quantity'] ?? 0)), 4, '.', '');
            $price = (string) ($item['unit_price'] ?? '0');
            $gross = $calc->roundMoney(bcmul($qty, $price, 6));

            $pre = $calc->calculateLine(
                quantity: $qty,
                unitPrice: $price,
                discountType: ($item['discount_type'] ?? 'fixed') === 'percent' ? 'percent' : 'fixed',
                discountValue: (string) ($item['discount_value'] ?? '0'),
                taxRatePercent: '0',
                taxMode: 'exempt',
                isInterstate: $isInterstate,
            );

            $subtotal = bcadd($subtotal, $gross, 2);
            $itemDiscTotal = bcadd($itemDiscTotal, $pre['discount_amount'], 2);
            $netBeforeOrder = bcadd($netBeforeOrder, $pre['line_total'], 2);

            $preLines[] = [
                'qty' => $qty,
                'price' => $price,
                'item_disc' => $pre['discount_amount'],
                'net' => $pre['line_total'],
                'rate' => (string) ($item['tax_rate'] ?? '0'),
            ];
        }

        $orderDiscVal = is_numeric($this->orderDiscountValue) ? (string) $this->orderDiscountValue : '0';
        if ($this->orderDiscountType === 'percent') {
            $pct = bccomp($orderDiscVal, '100', 4) > 0 ? '100' : (bccomp($orderDiscVal, '0', 4) < 0 ? '0' : $orderDiscVal);
            $orderDisc = $calc->roundMoney(bcdiv(bcmul($netBeforeOrder, $pct, 6), '100', 6));
        } else {
            $orderDisc = bccomp($orderDiscVal, '0', 2) < 0 ? '0.00' : $calc->roundMoney($orderDiscVal);
        }

        if (bccomp($orderDisc, $netBeforeOrder, 2) > 0) {
            $orderDisc = $netBeforeOrder;
        }

        $taxable = '0.00';
        $cgst = '0.00';
        $sgst = '0.00';
        $igst = '0.00';
        $tax = '0.00';
        $grand = '0.00';
        $allocated = '0.00';
        $count = count($preLines);
        $lineTotals = [];

        foreach ($preLines as $idx => $line) {
            $share = '0.00';
            if (bccomp($orderDisc, '0.00', 2) > 0 && bccomp($netBeforeOrder, '0.00', 2) > 0) {
                if ($idx === $count - 1) {
                    $share = bcsub($orderDisc, $allocated, 2);
                } else {
                    $ratio = bcdiv($line['net'], $netBeforeOrder, 8);
                    $share = $calc->roundMoney(bcmul($orderDisc, $ratio, 6));
                    $allocated = bcadd($allocated, $share, 2);
                }
            }

            $res = $calc->calculateLine(
                quantity: $line['qty'],
                unitPrice: $line['price'],
                discountType: 'fixed',
                discountValue: bcadd($line['item_disc'], $share, 2),
                taxRatePercent: $line['rate'],
                taxMode: $this->taxMode,
                isInterstate: $isInterstate,
            );

            $lineTotals[] = $res['line_total'];
            $taxable = bcadd($taxable, $res['taxable_amount'], 2);
            $cgst = bcadd($cgst, $res['cgst_amount'], 2);
            $sgst = bcadd($sgst, $res['sgst_amount'], 2);
            $igst = bcadd($igst, $res['igst_amount'], 2);
            $tax = bcadd($tax, $res['tax_amount'], 2);
            $grand = bcadd($grand, $res['line_total'], 2);
        }

        $cashTendered = is_numeric($this->tenderedCash) ? $calc->roundMoney((string) $this->tenderedCash) : $grand;
        $changeDue = bccomp($cashTendered, $grand, 2) > 0 ? bcsub($cashTendered, $grand, 2) : '0.00';

        return [
            'is_interstate' => $isInterstate,
            'place_of_supply' => $placeOfSupply,
            'subtotal' => $subtotal,
            'discount_total' => bcadd($itemDiscTotal, $orderDisc, 2),
            'taxable_total' => $taxable,
            'cgst_total' => $cgst,
            'sgst_total' => $sgst,
            'igst_total' => $igst,
            'tax_total' => $tax,
            'grand_total' => $grand,
            'change_due' => $changeDue,
            'line_totals' => $lineTotals,
        ];
    }

    private function resolveBranch(): ?Branch
    {
        return app(BranchContext::class)->activeBranch(Auth::user());
    }

    private function branchStockForVariant(int $branchId, int $variantId): string
    {
        $qty = StockBalance::query()
            ->where('branch_id', $branchId)
            ->where('product_variant_id', $variantId)
            ->value('quantity');

        return $qty !== null ? (string) $qty : '0.0000';
    }

    private function findCartIndex(int $variantId): ?int
    {
        foreach ($this->cartItems as $idx => $item) {
            if ((int) $item['product_variant_id'] === $variantId) {
                return $idx;
            }
        }

        return null;
    }

    private function syncDefaultCashTender(): void
    {
        $preview = $this->computePreview();
        $this->tenderedCash = $preview['grand_total'];
    }

    public function render(): View
    {
        Gate::authorize('pos.sell');

        $user = Auth::user();
        $branch = $this->resolveBranch();
        $shiftService = app(ShiftService::class);
        $activeShift = $branch ? $shiftService->activeShiftForBranch($branch->id) : null;
        $expectedShiftCash = $activeShift ? $shiftService->expectedCashForShift($activeShift) : '0.00';

        $categories = Category::query()
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $customers = Customer::query()
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->orderByDesc('is_walk_in')
            ->orderBy('name')
            ->get();

        $registers = $branch
            ? Register::query()->where('branch_id', $branch->id)->where('is_active', true)->get()
            : collect();

        $term = trim($this->search);
        $variants = ProductVariant::query()
            ->with([
                'product.category',
                'product.unit',
                'product.taxRate',
                'stockBalances' => fn ($q) => $q->where('branch_id', $branch?->id ?? 0),
            ])
            ->where('business_id', $user->business_id)
            ->where('is_active', true)
            ->whereHas('product', function ($q): void {
                $q->where('is_active', true);
                if ($this->selectedCategoryId) {
                    $q->where('category_id', $this->selectedCategoryId);
                }
            })
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($inner) use ($term): void {
                    $inner->where('sku', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
                });
            })
            ->orderBy('id')
            ->limit(24)
            ->get();

        $heldCarts = $branch
            ? Sale::query()
                ->with(['customer', 'items'])
                ->where('business_id', $user->business_id)
                ->where('branch_id', $branch->id)
                ->where('status', 'held')
                ->latest('updated_at')
                ->get()
            : collect();

        $completedSale = $this->completedSaleId
            ? Sale::query()->where('business_id', $user->business_id)->find($this->completedSaleId)
            : null;

        return view('livewire.pos.pos-terminal', [
            'business' => $user->business,
            'branch' => $branch,
            'activeShift' => $activeShift,
            'expectedShiftCash' => $expectedShiftCash,
            'categories' => $categories,
            'customers' => $customers,
            'registers' => $registers,
            'variants' => $variants,
            'heldCarts' => $heldCarts,
            'preview' => $this->computePreview(),
            'completedSale' => $completedSale,
        ]);
    }
}
