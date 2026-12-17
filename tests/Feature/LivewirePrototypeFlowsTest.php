<?php

namespace Tests\Feature;

use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Livewire\Inventory\InventoryManager;
use App\Livewire\Pos\PosTerminal;
use App\Livewire\Products\ProductCatalog;
use App\Livewire\Reports\ReportsHub;
use App\Livewire\Sales\SalesHistory;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\StockBalance;
use App\Services\Inventory\StockLedgerService;
use App\Services\Payments\ShiftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\BuildsPrototypeFixtures;
use Tests\TestCase;

class LivewirePrototypeFlowsTest extends TestCase
{
    use BuildsPrototypeFixtures;
    use RefreshDatabase;

    public function test_dashboard_and_reports_render_and_filter(): void
    {
        $fx = $this->bootstrapStore();

        Livewire::actingAs($fx['owner'])
            ->test(ExecutiveDashboard::class)
            ->assertOk()
            ->assertSee('Store Performance Overview')
            ->call('setPeriod', '30d')
            ->assertDispatched('dashboard-chart-updated');

        Livewire::actingAs($fx['accountant'])
            ->test(ReportsHub::class)
            ->assertOk()
            ->call('setTab', 'products')
            ->assertSee('Product')
            ->call('setTab', 'valuation')
            ->assertSee('Weighted Avg Cost')
            ->call('setTab', 'shifts')
            ->assertSee('Status');
    }

    public function test_pos_terminal_complete_sale_flow_and_print_pdf_routes(): void
    {
        $fx = $this->bootstrapStore();
        app(StockLedgerService::class)->adjustStock($fx['branch1'], $fx['variant'], '12.0000', 'opening', $fx['owner'], '100.00');
        app(ShiftService::class)->openShift($fx['branch1'], $fx['register1'], $fx['cashier'], '1000.00');

        Livewire::actingAs($fx['cashier'])
            ->test(PosTerminal::class)
            ->set('search', $fx['variant']->barcode)
            ->call('handleBarcodeEnter')
            ->assertCount('cartItems', 1)
            ->call('incrementQty', 0)
            ->assertSet('cartItems.0.quantity', 2.0)
            ->set('paymentTab', 'cash')
            ->set('tenderedCash', '500.00')
            ->call('completeSale')
            ->assertSet('errorMessage', '')
            ->assertCount('cartItems', 0);

        $sale = Sale::query()->where('status', 'completed')->firstOrFail();
        $this->assertSame('472.00', $sale->grand_total);

        // Verify HTML print views and DomPDF download
        $this->actingAs($fx['cashier'])->get(route('sales.print', ['sale' => $sale, 'format' => '80mm']))->assertOk()->assertSee($sale->invoice_number);
        $this->actingAs($fx['cashier'])->get(route('sales.print', ['sale' => $sale, 'format' => 'a4']))->assertOk()->assertSee($sale->invoice_number);

        $pdfResponse = $this->actingAs($fx['cashier'])->get(route('sales.pdf', $sale));
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        Livewire::actingAs($fx['cashier'])
            ->test(SalesHistory::class)
            ->assertOk()
            ->assertSee($sale->invoice_number);
    }

    public function test_product_catalog_creation_barcode_preview_and_inventory_adjustment(): void
    {
        $fx = $this->bootstrapStore();

        Livewire::actingAs($fx['manager'])
            ->test(ProductCatalog::class)
            ->call('openCreateModal')
            ->set('name', 'Ceramic Mug')
            ->set('variantName', '350ml')
            ->set('sku', 'MUG-350')
            ->set('barcode', '8901112223334')
            ->set('unitId', $fx['unit']->id)
            ->set('taxRateId', $fx['tax18']->id)
            ->set('costPrice', '90.00')
            ->set('retailPrice', '199.00')
            ->set('openingStock', '15')
            ->call('saveProduct')
            ->assertHasNoErrors();

        $createdVariant = ProductVariant::query()->where('sku', 'MUG-350')->firstOrFail();
        $balance = StockBalance::query()
            ->where('branch_id', $fx['branch1']->id)
            ->where('product_variant_id', $createdVariant->id)
            ->firstOrFail();
        $this->assertSame('15.0000', $balance->quantity);

        Livewire::actingAs($fx['manager'])
            ->test(ProductCatalog::class)
            ->call('openBarcodeModal', $createdVariant->id)
            ->assertSet('showBarcodeModal', true)
            ->assertSeeHtml('<svg');

        Livewire::actingAs($fx['manager'])
            ->test(InventoryManager::class)
            ->call('openAdjustModal', $createdVariant->id)
            ->set('adjustDirection', 'in')
            ->set('adjustQty', '5')
            ->set('adjustUnitCost', '110.00')
            ->set('adjustNotes', 'Vendor top-up')
            ->call('submitAdjustment')
            ->assertHasNoErrors();

        $this->assertSame('20.0000', $balance->fresh()->quantity);
    }
}
