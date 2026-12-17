@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Product Catalog &amp; Barcodes</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Manage SKUs, HSN/SAC codes, GST slabs, pricing &amp; barcode labels.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('reports.export')
                <a href="{{ route('exports.products') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    Export CSV
                </a>
            @endcan
            @can('products.manage')
                <button type="button" wire:click="openCreateModal"
                        class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-semibold cursor-pointer">
                    + Add Product
                </button>
            @endcan
        </div>
    </div>

    @if($statusMessage)
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $statusMessage }}
        </div>
    @endif

    <!-- Filters -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search by product name, SKU, or barcode..."
               class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3.5 py-2 text-sm">
        <select wire:model.live="categoryFilter" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
            @endforeach
        </select>
        <select wire:model.live="statusFilter" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="all">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Product</th>
                        <th class="px-4 py-3 text-left font-semibold">SKU / Barcode</th>
                        <th class="px-4 py-3 text-left font-semibold">HSN / GST</th>
                        <th class="px-4 py-3 text-right font-semibold">Cost</th>
                        <th class="px-4 py-3 text-right font-semibold">Retail Price</th>
                        <th class="px-4 py-3 text-right font-semibold">Scoped Stock</th>
                        <th class="px-4 py-3 text-right font-semibold">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($variants as $variant)
                        @php
                            $qty = $variant->stockBalances->sum(fn ($b) => (float) $b->quantity);
                        @endphp
                        <tr wire:key="prod-row-{{ $variant->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $variant->displayName() }}</div>
                                <div class="text-xs text-slate-500">{{ $variant->product->category?->name ?? 'Uncategorized' }} &middot; {{ $variant->product->unit?->short_name }}</div>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">
                                <div class="text-slate-800 dark:text-slate-200">{{ $variant->sku }}</div>
                                <div class="text-slate-400">{{ $variant->barcode ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">
                                <div>{{ $variant->product->hsn_sac_code ?: '—' }}</div>
                                <div class="text-slate-500">{{ $variant->product->taxRate?->name ?? '0%' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                {{ $currency }}{{ number_format((float) $variant->cost_price, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-900 dark:text-white">
                                {{ $currency }}{{ number_format((float) $variant->retail_price, 2) }}
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $qty <= 0 ? 'bg-rose-100 text-rose-700' : ($qty <= (float) $variant->reorder_threshold ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                    {{ number_format($qty, 0) }} {{ $variant->product->unit?->short_name }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap text-xs font-semibold">
                                <button type="button" wire:click="openBarcodeModal({{ $variant->id }})" class="text-indigo-600 hover:underline cursor-pointer">Barcode</button>
                                @can('products.manage')
                                    <button type="button" wire:click="openEditModal({{ $variant->id }})" class="text-emerald-600 hover:underline cursor-pointer">Edit</button>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-500">No products found matching your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">
            {{ $variants->links() }}
        </div>
    </div>

    <!-- Create / Edit Product Modal -->
    @if($showFormModal)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4 overflow-y-auto">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-2xl w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800 my-8">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ $editingProductId ? 'Edit Product' : 'Add New Product' }}</h3>
                    <button type="button" wire:click="$set('showFormModal', false)" class="text-slate-400 hover:text-slate-600 cursor-pointer">&times;</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold mb-1">Product Name *</label>
                        <input type="text" wire:model="name" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        @error('name') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">SKU *</label>
                        <input type="text" wire:model="sku" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 font-mono">
                        @error('sku') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Barcode</label>
                        <input type="text" wire:model="barcode" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 font-mono">
                        @error('barcode') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Variant Name *</label>
                        <input type="text" wire:model="variantName" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">HSN / SAC Code</label>
                        <input type="text" wire:model="hsnSacCode" placeholder="e.g. 85044090" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Category</label>
                        <select wire:model="categoryId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                            <option value="">None</option>
                            @foreach($categories as $cat) <option value="{{ $cat->id }}">{{ $cat->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Unit (UQC) *</label>
                        <select wire:model="unitId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                            @foreach($units as $unit) <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->uqc_code }})</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">GST Tax Rate</label>
                        <select wire:model="taxRateId" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                            <option value="">Exempt (0%)</option>
                            @foreach($taxRates as $rate) <option value="{{ $rate->id }}">{{ $rate->name }}</option> @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Cost Price ({{ $currency }}) *</label>
                        <input type="number" step="0.01" min="0" wire:model="costPrice" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Retail Price ({{ $currency }}) *</label>
                        <input type="number" step="0.01" min="0" wire:model="retailPrice" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Wholesale Price ({{ $currency }})</label>
                        <input type="number" step="0.01" min="0" wire:model="wholesalePrice" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Reorder Threshold *</label>
                        <input type="number" step="0.01" min="0" wire:model="reorderThreshold" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                    </div>
                    @if(! $editingProductId)
                        <div>
                            <label class="block text-xs font-semibold mb-1">Opening Stock (Active Branch)</label>
                            <input type="number" step="1" min="0" wire:model="openingStock" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        </div>
                    @endif
                    <div class="sm:col-span-2 flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer">
                            <input type="checkbox" wire:model="isService" class="rounded text-emerald-500">
                            <span>Service item (skip stock tracking)</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-medium cursor-pointer">
                            <input type="checkbox" wire:model="isActive" class="rounded text-emerald-500">
                            <span>Active for POS</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showFormModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="button" wire:click="saveProduct" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold cursor-pointer">Save Product</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Barcode Label Preview Modal -->
    @if($showBarcodeModal && $barcodeVariant)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-sm w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800 text-center">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Barcode Label Preview</h3>
                <div class="p-4 rounded-xl bg-white text-slate-950 border border-slate-200 inline-block mx-auto space-y-1">
                    <div class="text-xs font-bold">{{ $barcodeVariant->displayName() }}</div>
                    @if($barcodeSvg)
                        <div class="flex justify-center py-1">{!! $barcodeSvg !!}</div>
                    @endif
                    <div class="text-xs font-mono">{{ $barcodeVariant->barcode ?: $barcodeVariant->sku }}</div>
                    <div class="text-sm font-black">{{ $currency }}{{ number_format((float) $barcodeVariant->retail_price, 2) }}</div>
                </div>
                <div class="flex justify-center gap-2">
                    <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Print Label</button>
                    <button type="button" wire:click="$set('showBarcodeModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Close</button>
                </div>
            </div>
        </div>
    @endif
</div>
