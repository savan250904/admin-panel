<?php

namespace App\Livewire\Inventory;

use App\Models\AuditLog;
use App\Models\ProductVariant;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Services\Inventory\InsufficientStockException;
use App\Services\Inventory\StockLedgerService;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Inventory & Stock Ledger')]
class InventoryManager extends Component
{
    use WithPagination;

    public string $tab = 'balances';

    public string $stockFilter = 'all';

    public string $search = '';

    // Stock Adjustment Modal
    public bool $showAdjustModal = false;

    public ?int $adjustVariantId = null;

    public string $adjustDirection = 'in';

    public string $adjustQty = '1';

    public string $adjustUnitCost = '';

    public string $adjustNotes = '';

    public string $statusMessage = '';

    public string $errorMessage = '';

    public function mount(): void
    {
        Gate::authorize('inventory.view');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['balances', 'ledger'], true)) {
            $this->tab = $tab;
            $this->resetPage();
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStockFilter(): void
    {
        $this->resetPage();
    }

    public function openAdjustModal(int $variantId): void
    {
        Gate::authorize('inventory.adjust');
        $user = Auth::user();

        $variant = ProductVariant::query()
            ->where('business_id', $user->business_id)
            ->findOrFail($variantId);

        $this->resetValidation();
        $this->errorMessage = '';
        $this->adjustVariantId = $variant->id;
        $this->adjustDirection = 'in';
        $this->adjustQty = '1';
        $this->adjustUnitCost = (string) $variant->cost_price;
        $this->adjustNotes = '';
        $this->showAdjustModal = true;
    }

    public function submitAdjustment(): void
    {
        Gate::authorize('inventory.adjust');
        $this->errorMessage = '';
        $this->statusMessage = '';

        $validated = $this->validate([
            'adjustVariantId' => ['required', 'integer'],
            'adjustDirection' => ['required', 'in:in,out'],
            'adjustQty' => ['required', 'numeric', 'gt:0', 'max:999999'],
            'adjustUnitCost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'adjustNotes' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $user = Auth::user();
        $branch = app(BranchContext::class)->activeBranch($user);
        if (! $branch) {
            $this->errorMessage = 'Please select an active branch to adjust stock.';

            return;
        }

        $variant = ProductVariant::query()
            ->with('product')
            ->where('business_id', $user->business_id)
            ->findOrFail((int) $validated['adjustVariantId']);

        $qtyFormatted = number_format((float) $validated['adjustQty'], 4, '.', '');
        $delta = $validated['adjustDirection'] === 'in'
            ? $qtyFormatted
            : bcmul($qtyFormatted, '-1', 4);

        $movementType = $validated['adjustDirection'] === 'in' ? 'adjustment_in' : 'adjustment_out';
        $unitCost = $validated['adjustDirection'] === 'in' && $validated['adjustUnitCost'] !== '' && $validated['adjustUnitCost'] !== null
            ? number_format((float) $validated['adjustUnitCost'], 2, '.', '')
            : null;

        try {
            $movement = app(StockLedgerService::class)->adjustStock(
                branch: $branch,
                variant: $variant,
                quantityDelta: $delta,
                movementType: $movementType,
                actor: $user,
                unitCost: $unitCost,
                sourceType: 'manual_adjustment',
                sourceId: null,
                notes: $validated['adjustNotes'],
                allowNegative: (bool) ($user->business?->allow_negative_stock ?? false),
            );

            AuditLog::query()->create([
                'business_id' => $user->business_id,
                'branch_id' => $branch->id,
                'user_id' => $user->id,
                'action' => 'inventory.adjusted',
                'auditable_type' => StockMovement::class,
                'auditable_id' => $movement->id,
                'new_values' => [
                    'variant_id' => $variant->id,
                    'delta' => $delta,
                    'balance_after' => $movement->balance_after,
                    'notes' => $validated['adjustNotes'],
                ],
                'created_at' => now('UTC'),
            ]);

            $this->showAdjustModal = false;
            $this->statusMessage = "Stock adjusted for {$variant->displayName()} in {$branch->name}. New balance: {$movement->balance_after}.";
        } catch (InsufficientStockException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function render(): View
    {
        Gate::authorize('inventory.view');

        $user = Auth::user();
        $branchContext = app(BranchContext::class);
        $branchIds = $branchContext->scopedBranchIds($user);
        $activeBranch = $branchContext->activeBranch($user);

        $balances = StockBalance::query()
            ->with(['branch', 'variant.product.category', 'variant.product.unit'])
            ->join('product_variants', 'product_variants.id', '=', 'stock_balances.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('stock_balances.business_id', $user->business_id)
            ->whereIn('stock_balances.branch_id', count($branchIds) ? $branchIds : [0])
            ->where('products.is_service', false)
            ->when(trim($this->search) !== '', function ($q): void {
                $term = trim($this->search);
                $q->where(function ($inner) use ($term): void {
                    $inner->where('product_variants.sku', 'like', "%{$term}%")
                        ->orWhere('product_variants.barcode', 'like', "%{$term}%")
                        ->orWhere('products.name', 'like', "%{$term}%");
                });
            })
            ->when($this->stockFilter === 'low', fn ($q) => $q->where('stock_balances.quantity', '>', 0)->whereColumn('stock_balances.quantity', '<=', 'product_variants.reorder_threshold'))
            ->when($this->stockFilter === 'out', fn ($q) => $q->where('stock_balances.quantity', '<=', 0))
            ->select('stock_balances.*')
            ->orderBy('stock_balances.quantity')
            ->paginate(12);

        $movements = StockMovement::query()
            ->with(['branch', 'variant.product', 'actor'])
            ->where('business_id', $user->business_id)
            ->whereIn('branch_id', count($branchIds) ? $branchIds : [0])
            ->when(trim($this->search) !== '', function ($q): void {
                $term = trim($this->search);
                $q->whereHas('variant', fn ($v) => $v->where('sku', 'like', "%{$term}%")
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%")));
            })
            ->latest('occurred_at')
            ->latest('id')
            ->paginate(15);

        $adjustVariant = $this->adjustVariantId
            ? ProductVariant::query()->with('product')->where('business_id', $user->business_id)->find($this->adjustVariantId)
            : null;

        return view('livewire.inventory.inventory-manager', [
            'business' => $user->business,
            'activeBranch' => $activeBranch,
            'balances' => $balances,
            'movements' => $movements,
            'adjustVariant' => $adjustVariant,
            'timezone' => $user->business?->timezone ?? 'Asia/Kolkata',
        ]);
    }
}
