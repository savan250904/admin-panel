<?php

namespace App\Livewire\Products;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Services\Inventory\StockLedgerService;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Picqer\Barcode\BarcodeGeneratorSVG;

#[Layout('layouts::app')]
#[Title('Products & Barcodes')]
class ProductCatalog extends Component
{
    use WithPagination;

    public string $search = '';

    public string $categoryFilter = '';

    public string $statusFilter = 'all';

    // Modal state
    public bool $showFormModal = false;

    public ?int $editingProductId = null;

    public ?int $editingVariantId = null;

    public string $name = '';

    public string $variantName = 'Standard';

    public string $sku = '';

    public string $barcode = '';

    public string $hsnSacCode = '';

    public ?int $categoryId = null;

    public ?int $brandId = null;

    public ?int $unitId = null;

    public ?int $taxRateId = null;

    public string $costPrice = '0.00';

    public string $retailPrice = '0.00';

    public string $wholesalePrice = '';

    public string $reorderThreshold = '5';

    public string $openingStock = '0';

    public bool $isService = false;

    public bool $isActive = true;

    public bool $showBarcodeModal = false;

    public ?int $barcodeVariantId = null;

    public string $statusMessage = '';

    public function mount(): void
    {
        Gate::authorize('products.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategoryFilter(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        Gate::authorize('products.manage');
        $user = Auth::user();

        $this->resetValidation();
        $this->editingProductId = null;
        $this->editingVariantId = null;
        $this->name = '';
        $this->variantName = 'Standard';
        $this->sku = 'PRD-'.strtoupper(Str::random(5));
        $this->barcode = '8901'.random_int(100000000, 999999999);
        $this->hsnSacCode = '';
        $this->categoryId = Category::query()->where('business_id', $user->business_id)->value('id');
        $this->brandId = Brand::query()->where('business_id', $user->business_id)->value('id');
        $this->unitId = Unit::query()->where('business_id', $user->business_id)->value('id');
        $this->taxRateId = TaxRate::query()->where('business_id', $user->business_id)->where('rate', '18.0000')->value('id')
            ?? TaxRate::query()->where('business_id', $user->business_id)->value('id');
        $this->costPrice = '0.00';
        $this->retailPrice = '0.00';
        $this->wholesalePrice = '';
        $this->reorderThreshold = '5';
        $this->openingStock = '0';
        $this->isService = false;
        $this->isActive = true;
        $this->showFormModal = true;
    }

    public function openEditModal(int $variantId): void
    {
        Gate::authorize('products.manage');
        $user = Auth::user();

        $variant = ProductVariant::query()
            ->with('product')
            ->where('business_id', $user->business_id)
            ->findOrFail($variantId);

        $this->resetValidation();
        $this->editingProductId = $variant->product_id;
        $this->editingVariantId = $variant->id;
        $this->name = $variant->product->name;
        $this->variantName = $variant->name;
        $this->sku = $variant->sku;
        $this->barcode = (string) ($variant->barcode ?? '');
        $this->hsnSacCode = (string) ($variant->product->hsn_sac_code ?? '');
        $this->categoryId = $variant->product->category_id;
        $this->brandId = $variant->product->brand_id;
        $this->unitId = $variant->product->unit_id;
        $this->taxRateId = $variant->product->tax_rate_id;
        $this->costPrice = (string) $variant->cost_price;
        $this->retailPrice = (string) $variant->retail_price;
        $this->wholesalePrice = $variant->wholesale_price !== null ? (string) $variant->wholesale_price : '';
        $this->reorderThreshold = (string) (float) $variant->reorder_threshold;
        $this->openingStock = '0';
        $this->isService = (bool) $variant->product->is_service;
        $this->isActive = (bool) $variant->product->is_active;
        $this->showFormModal = true;
    }

    public function saveProduct(): void
    {
        Gate::authorize('products.manage');
        $user = Auth::user();
        $businessId = (int) $user->business_id;

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:200'],
            'variantName' => ['required', 'string', 'max:100'],
            'sku' => [
                'required',
                'string',
                'max:64',
                Rule::unique('product_variants', 'sku')
                    ->where('business_id', $businessId)
                    ->ignore($this->editingVariantId),
            ],
            'barcode' => [
                'nullable',
                'string',
                'max:64',
                Rule::unique('product_variants', 'barcode')
                    ->where('business_id', $businessId)
                    ->ignore($this->editingVariantId),
            ],
            'hsnSacCode' => ['nullable', 'string', 'max:16'],
            'categoryId' => ['nullable', Rule::exists('categories', 'id')->where('business_id', $businessId)],
            'brandId' => ['nullable', Rule::exists('brands', 'id')->where('business_id', $businessId)],
            'unitId' => ['required', Rule::exists('units', 'id')->where('business_id', $businessId)],
            'taxRateId' => ['nullable', Rule::exists('tax_rates', 'id')->where('business_id', $businessId)],
            'costPrice' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'retailPrice' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'wholesalePrice' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'reorderThreshold' => ['required', 'numeric', 'min:0', 'max:999999'],
            'openingStock' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'isService' => ['boolean'],
            'isActive' => ['boolean'],
        ]);

        DB::transaction(function () use ($validated, $user, $businessId): void {
            $barcodeVal = trim((string) ($validated['barcode'] ?? '')) ?: null;

            if ($this->editingProductId && $this->editingVariantId) {
                $product = Product::query()->where('business_id', $businessId)->findOrFail($this->editingProductId);
                $variant = ProductVariant::query()->where('business_id', $businessId)->findOrFail($this->editingVariantId);

                $product->update([
                    'category_id' => $validated['categoryId'],
                    'brand_id' => $validated['brandId'],
                    'unit_id' => $validated['unitId'],
                    'tax_rate_id' => $validated['taxRateId'],
                    'name' => $validated['name'],
                    'sku' => $validated['sku'],
                    'hsn_sac_code' => $validated['hsnSacCode'] ?: null,
                    'is_service' => $validated['isService'],
                    'is_active' => $validated['isActive'],
                ]);

                $variant->update([
                    'name' => $validated['variantName'],
                    'sku' => $validated['sku'],
                    'barcode' => $barcodeVal,
                    'cost_price' => number_format((float) $validated['costPrice'], 2, '.', ''),
                    'retail_price' => number_format((float) $validated['retailPrice'], 2, '.', ''),
                    'wholesale_price' => $validated['wholesalePrice'] !== '' && $validated['wholesalePrice'] !== null
                        ? number_format((float) $validated['wholesalePrice'], 2, '.', '')
                        : null,
                    'reorder_threshold' => number_format((float) $validated['reorderThreshold'], 4, '.', ''),
                    'is_active' => $validated['isActive'],
                ]);

                if ($barcodeVal) {
                    ProductBarcode::query()->updateOrCreate(
                        ['business_id' => $businessId, 'product_variant_id' => $variant->id, 'is_primary' => true],
                        ['barcode' => $barcodeVal, 'symbology' => 'CODE128']
                    );
                }

                AuditLog::query()->create([
                    'business_id' => $businessId,
                    'user_id' => $user->id,
                    'action' => 'product.updated',
                    'auditable_type' => Product::class,
                    'auditable_id' => $product->id,
                    'new_values' => ['sku' => $variant->sku, 'retail_price' => $variant->retail_price],
                    'created_at' => now('UTC'),
                ]);

                $this->statusMessage = "Updated {$product->name}.";
            } else {
                $product = Product::query()->create([
                    'business_id' => $businessId,
                    'category_id' => $validated['categoryId'],
                    'brand_id' => $validated['brandId'],
                    'unit_id' => $validated['unitId'],
                    'tax_rate_id' => $validated['taxRateId'],
                    'name' => $validated['name'],
                    'sku' => $validated['sku'],
                    'hsn_sac_code' => $validated['hsnSacCode'] ?: null,
                    'is_service' => $validated['isService'],
                    'is_active' => $validated['isActive'],
                ]);

                $variant = ProductVariant::query()->create([
                    'business_id' => $businessId,
                    'product_id' => $product->id,
                    'name' => $validated['variantName'],
                    'sku' => $validated['sku'],
                    'barcode' => $barcodeVal,
                    'cost_price' => number_format((float) $validated['costPrice'], 2, '.', ''),
                    'retail_price' => number_format((float) $validated['retailPrice'], 2, '.', ''),
                    'wholesale_price' => $validated['wholesalePrice'] !== '' && $validated['wholesalePrice'] !== null
                        ? number_format((float) $validated['wholesalePrice'], 2, '.', '')
                        : null,
                    'reorder_threshold' => number_format((float) $validated['reorderThreshold'], 4, '.', ''),
                    'is_active' => $validated['isActive'],
                ]);

                if ($barcodeVal) {
                    ProductBarcode::query()->create([
                        'business_id' => $businessId,
                        'product_variant_id' => $variant->id,
                        'barcode' => $barcodeVal,
                        'symbology' => 'CODE128',
                        'is_primary' => true,
                    ]);
                }

                $branch = app(BranchContext::class)->activeBranch($user);
                $qty = (float) ($validated['openingStock'] ?? 0);
                if ($branch && ! $validated['isService']) {
                    app(StockLedgerService::class)->adjustStock(
                        branch: $branch,
                        variant: $variant,
                        quantityDelta: number_format($qty, 4, '.', ''),
                        movementType: 'opening',
                        actor: $user,
                        unitCost: number_format((float) $validated['costPrice'], 2, '.', ''),
                        notes: 'Initial catalog opening stock',
                    );
                }

                AuditLog::query()->create([
                    'business_id' => $businessId,
                    'user_id' => $user->id,
                    'action' => 'product.created',
                    'auditable_type' => Product::class,
                    'auditable_id' => $product->id,
                    'new_values' => ['sku' => $variant->sku, 'opening_stock' => $qty],
                    'created_at' => now('UTC'),
                ]);

                $this->statusMessage = "Created {$product->name}.";
            }
        }, 3);

        $this->showFormModal = false;
    }

    public function openBarcodeModal(int $variantId): void
    {
        Gate::authorize('products.view');
        $this->barcodeVariantId = $variantId;
        $this->showBarcodeModal = true;
    }

    public function render(): View
    {
        Gate::authorize('products.view');

        $user = Auth::user();
        $branchContext = app(BranchContext::class);
        $branchIds = $branchContext->scopedBranchIds($user);

        $variants = ProductVariant::query()
            ->with([
                'product.category',
                'product.brand',
                'product.unit',
                'product.taxRate',
                'stockBalances' => fn ($q) => $q->whereIn('branch_id', $branchIds),
            ])
            ->where('business_id', $user->business_id)
            ->when(trim($this->search) !== '', function ($q): void {
                $term = trim($this->search);
                $q->where(function ($inner) use ($term): void {
                    $inner->where('sku', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%")
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%"));
                });
            })
            ->when($this->categoryFilter !== '', function ($q): void {
                $q->whereHas('product', fn ($p) => $p->where('category_id', (int) $this->categoryFilter));
            })
            ->when($this->statusFilter === 'active', fn ($q) => $q->where('is_active', true))
            ->when($this->statusFilter === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderByDesc('id')
            ->paginate(12);

        $barcodeVariant = null;
        $barcodeSvg = null;
        if ($this->showBarcodeModal && $this->barcodeVariantId) {
            $barcodeVariant = ProductVariant::query()
                ->with('product')
                ->where('business_id', $user->business_id)
                ->find($this->barcodeVariantId);

            if ($barcodeVariant && ($barcodeVariant->barcode || $barcodeVariant->sku)) {
                $generator = new BarcodeGeneratorSVG;
                $code = $barcodeVariant->barcode ?: $barcodeVariant->sku;
                $barcodeSvg = $generator->getBarcode($code, $generator::TYPE_CODE_128, 2, 56);
            }
        }

        return view('livewire.products.product-catalog', [
            'business' => $user->business,
            'variants' => $variants,
            'categories' => Category::query()->where('business_id', $user->business_id)->orderBy('name')->get(),
            'brands' => Brand::query()->where('business_id', $user->business_id)->orderBy('name')->get(),
            'units' => Unit::query()->where('business_id', $user->business_id)->orderBy('name')->get(),
            'taxRates' => TaxRate::query()->where('business_id', $user->business_id)->orderBy('rate')->get(),
            'barcodeVariant' => $barcodeVariant,
            'barcodeSvg' => $barcodeSvg,
        ]);
    }
}
