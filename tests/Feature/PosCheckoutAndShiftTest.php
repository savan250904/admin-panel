<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockLedgerService;
use App\Services\Payments\ShiftService;
use App\Services\Sales\FinalizeSaleService;
use App\Services\Sales\ShiftRequiredException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPrototypeFixtures;
use Tests\TestCase;

class PosCheckoutAndShiftTest extends TestCase
{
    use BuildsPrototypeFixtures;
    use RefreshDatabase;

    public function test_sale_requires_an_open_register_shift(): void
    {
        $fx = $this->bootstrapStore();
        app(StockLedgerService::class)->adjustStock($fx['branch1'], $fx['variant'], '10.0000', 'opening', $fx['owner'], '100.00');

        $this->expectException(ShiftRequiredException::class);

        app(FinalizeSaleService::class)->finalize($fx['branch1'], $fx['cashier'], [
            'idempotency_key' => 'idem-no-shift',
            'items' => [['product_variant_id' => $fx['variant']->id, 'quantity' => 1]],
            'payments' => [['method' => 'cash', 'amount' => '236.00']],
        ]);
    }

    public function test_checkout_uses_authoritative_db_prices_deducts_stock_and_is_idempotent(): void
    {
        $fx = $this->bootstrapStore();
        app(StockLedgerService::class)->adjustStock($fx['branch1'], $fx['variant'], '10.0000', 'opening', $fx['owner'], '100.00');
        $shift = app(ShiftService::class)->openShift($fx['branch1'], $fx['register1'], $fx['cashier'], '1000.00');

        $saleService = app(FinalizeSaleService::class);

        // Client passes a forged unit_price=1.00 which must be ignored by server
        $payload = [
            'idempotency_key' => 'idem-checkout-001',
            'customer_id' => $fx['walkIn']->id,
            'tax_mode' => 'exclusive',
            'items' => [
                ['product_variant_id' => $fx['variant']->id, 'quantity' => 2, 'unit_price' => 1.00],
            ],
            'payments' => [
                ['method' => 'upi', 'amount' => '100.00', 'reference_code' => 'UPI-123'],
                ['method' => 'cash', 'amount' => '400.00'],
            ],
        ];

        $sale = $saleService->finalize($fx['branch1'], $fx['cashier'], $payload);

        // 2 x 200.00 = 400.00 + 18% GST (72.00) = 472.00; Paid: 100 UPI + 400 Cash -> Change due 28.00
        $this->assertSame('400.00', $sale->taxable_total);
        $this->assertSame('36.00', $sale->cgst_total);
        $this->assertSame('36.00', $sale->sgst_total);
        $this->assertSame('472.00', $sale->grand_total);
        $this->assertSame('472.00', $sale->paid_total);
        $this->assertSame('28.00', $sale->change_due);

        $balance = StockBalance::query()
            ->where('branch_id', $fx['branch1']->id)
            ->where('product_variant_id', $fx['variant']->id)
            ->firstOrFail();
        $this->assertSame('8.0000', $balance->quantity);

        // Repeat call with identical idempotency key must return same sale and NOT deduct stock again
        $duplicate = $saleService->finalize($fx['branch1'], $fx['cashier'], $payload);
        $this->assertSame($sale->id, $duplicate->id);
        $this->assertSame(1, Sale::query()->where('status', 'completed')->count());
        $this->assertSame('8.0000', $balance->fresh()->quantity);

        // Cash drawer should reflect 1000.00 opening + 372.00 net cash = 1372.00
        $expectedCash = app(ShiftService::class)->expectedCashForShift($shift);
        $this->assertSame('1372.00', $expectedCash);
        $this->assertSame(2, CashMovement::query()->where('shift_id', $shift->id)->count());

        $closed = app(ShiftService::class)->closeShift($shift, $fx['cashier'], '1370.00', 'Short by 2 rupees');
        $this->assertSame('1372.00', $closed->expected_cash);
        $this->assertSame('1370.00', $closed->counted_cash);
        $this->assertSame('-2.00', $closed->variance);
    }

    public function test_interstate_sale_charges_igst_and_hold_resume_works(): void
    {
        $fx = $this->bootstrapStore();
        app(StockLedgerService::class)->adjustStock($fx['branch1'], $fx['variant'], '5.0000', 'opening', $fx['owner'], '100.00');
        app(ShiftService::class)->openShift($fx['branch1'], $fx['register1'], $fx['cashier'], '500.00');

        $saleService = app(FinalizeSaleService::class);

        $held = $saleService->holdCart($fx['branch1'], $fx['cashier'], [
            'customer_id' => $fx['interstateCustomer']->id,
            'tax_mode' => 'exclusive',
            'items' => [['product_variant_id' => $fx['variant']->id, 'quantity' => 1]],
        ]);

        $this->assertSame('held', $held->status);
        $this->assertNull($held->invoice_number);

        // Stock must NOT be deducted while held
        $bal = StockBalance::query()->where('branch_id', $fx['branch1']->id)->where('product_variant_id', $fx['variant']->id)->firstOrFail();
        $this->assertSame('5.0000', $bal->quantity);

        $completed = $saleService->finalize($fx['branch1'], $fx['cashier'], [
            'idempotency_key' => 'idem-from-held',
            'held_sale_id' => $held->id,
            'customer_id' => $fx['interstateCustomer']->id,
            'tax_mode' => 'exclusive',
            'items' => [['product_variant_id' => $fx['variant']->id, 'quantity' => 1]],
            'payments' => [['method' => 'card', 'amount' => '236.00', 'reference_code' => 'CARD-991']],
        ]);

        $this->assertSame($held->id, $completed->id);
        $this->assertSame('completed', $completed->status);
        $this->assertTrue($completed->is_interstate);
        $this->assertSame('0.00', $completed->cgst_total);
        $this->assertSame('36.00', $completed->igst_total);
        $this->assertSame('4.0000', $bal->fresh()->quantity);
    }

    public function test_checkout_blocks_insufficient_stock(): void
    {
        $fx = $this->bootstrapStore();
        app(StockLedgerService::class)->adjustStock($fx['branch1'], $fx['variant'], '1.0000', 'opening', $fx['owner'], '100.00');
        app(ShiftService::class)->openShift($fx['branch1'], $fx['register1'], $fx['cashier'], '500.00');

        $this->expectException(InsufficientStockException::class);

        app(FinalizeSaleService::class)->finalize($fx['branch1'], $fx['cashier'], [
            'idempotency_key' => 'idem-oversell',
            'items' => [['product_variant_id' => $fx['variant']->id, 'quantity' => 2]],
            'payments' => [['method' => 'cash', 'amount' => '500.00']],
        ]);
    }
}
