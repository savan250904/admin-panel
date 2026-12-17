<?php

namespace Tests\Feature;

use App\Models\StockBalance;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockLedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPrototypeFixtures;
use Tests\TestCase;

class InventoryLedgerTest extends TestCase
{
    use BuildsPrototypeFixtures;
    use RefreshDatabase;

    public function test_weighted_average_cost_and_ledger_movements_update_atomically(): void
    {
        $fx = $this->bootstrapStore();
        $ledger = app(StockLedgerService::class);

        $first = $ledger->adjustStock(
            branch: $fx['branch1'],
            variant: $fx['variant'],
            quantityDelta: '10.0000',
            movementType: 'opening',
            actor: $fx['owner'],
            unitCost: '100.00',
            notes: 'Opening batch',
        );

        $this->assertSame('10.0000', $first->balance_after);

        $second = $ledger->adjustStock(
            branch: $fx['branch1'],
            variant: $fx['variant'],
            quantityDelta: '10.0000',
            movementType: 'adjustment_in',
            actor: $fx['owner'],
            unitCost: '120.00',
            notes: 'Second batch',
        );

        $this->assertSame('20.0000', $second->balance_after);

        $balance = StockBalance::query()
            ->where('branch_id', $fx['branch1']->id)
            ->where('product_variant_id', $fx['variant']->id)
            ->firstOrFail();

        $this->assertSame('20.0000', $balance->quantity);
        $this->assertSame('110.00', $balance->avg_cost);
    }

    public function test_negative_stock_is_blocked_by_default(): void
    {
        $fx = $this->bootstrapStore();
        $ledger = app(StockLedgerService::class);

        $ledger->adjustStock($fx['branch1'], $fx['variant'], '3.0000', 'opening', $fx['owner'], '100.00');

        $this->expectException(InsufficientStockException::class);

        $ledger->adjustStock($fx['branch1'], $fx['variant'], '-4.0000', 'adjustment_out', $fx['owner']);
    }
}
