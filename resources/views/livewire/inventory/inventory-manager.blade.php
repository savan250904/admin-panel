@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Inventory &amp; Auditable Stock Ledger</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Weighted-average cost per branch and immutable movement history.</p>
        </div>

        <div class="flex items-center gap-2">
            @can('reports.export')
                <a href="{{ route('exports.stock-valuation') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    Export Valuation CSV
                </a>
            @endcan
        </div>
    </div>

    @if($statusMessage)
        <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 px-4 py-3 text-sm text-emerald-800 dark:text-emerald-200">
            {{ $statusMessage }}
        </div>
    @endif
    @if($errorMessage)
        <div class="rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-200 dark:border-rose-800 px-4 py-3 text-sm text-rose-700 dark:text-rose-200">
            {{ $errorMessage }}
        </div>
    @endif

    <!-- Tabs & Filters -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="inline-flex rounded-xl bg-slate-100 dark:bg-slate-800 p-1">
            <button type="button" wire:click="setTab('balances')"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold cursor-pointer {{ $tab === 'balances' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Stock Balances
            </button>
            <button type="button" wire:click="setTab('ledger')"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold cursor-pointer {{ $tab === 'ledger' ? 'bg-white dark:bg-slate-900 text-slate-900 dark:text-white shadow-xs' : 'text-slate-600 dark:text-slate-300' }}">
                Movement Ledger
            </button>
        </div>

        <div class="flex flex-1 sm:max-w-lg gap-2">
            <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search SKU, barcode, or product..."
                   class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
            @if($tab === 'balances')
                <select wire:model.live="stockFilter" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
                    <option value="all">All Levels</option>
                    <option value="low">Low Stock</option>
                    <option value="out">Out of Stock</option>
                </select>
            @endif
        </div>
    </div>

    @if($tab === 'balances')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Branch</th>
                            <th class="px-4 py-3 text-left font-semibold">Product</th>
                            <th class="px-4 py-3 text-right font-semibold">On Hand</th>
                            <th class="px-4 py-3 text-right font-semibold">Reorder Min</th>
                            <th class="px-4 py-3 text-right font-semibold">Avg Cost</th>
                            <th class="px-4 py-3 text-right font-semibold">Stock Value</th>
                            <th class="px-4 py-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($balances as $bal)
                            @php
                                $qty = (float) $bal->quantity;
                                $min = (float) $bal->variant->reorder_threshold;
                                $value = bcmul((string) $bal->quantity, (string) $bal->avg_cost, 2);
                            @endphp
                            <tr wire:key="bal-{{ $bal->id }}">
                                <td class="px-4 py-3 text-xs font-medium">{{ $bal->branch->name }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900 dark:text-white">{{ $bal->variant->displayName() }}</div>
                                    <div class="text-xs font-mono text-slate-400">{{ $bal->variant->sku }}</div>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $qty <= 0 ? 'bg-rose-100 text-rose-700' : ($qty <= $min ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800') }}">
                                        {{ number_format($qty, 2) }} {{ $bal->variant->product->unit?->short_name }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums text-xs text-slate-500">{{ number_format($min, 0) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $bal->avg_cost, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ $currency }}{{ number_format((float) $value, 2) }}</td>
                                <td class="px-4 py-3 text-right">
                                    @can('inventory.adjust')
                                        <button type="button" wire:click="openAdjustModal({{ $bal->product_variant_id }})"
                                                class="text-xs font-semibold text-emerald-600 hover:underline cursor-pointer">
                                            Adjust
                                        </button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No stock records match your filter.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $balances->links() }}</div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Time ({{ $timezone }})</th>
                            <th class="px-4 py-3 text-left font-semibold">Branch</th>
                            <th class="px-4 py-3 text-left font-semibold">Product</th>
                            <th class="px-4 py-3 text-left font-semibold">Type</th>
                            <th class="px-4 py-3 text-right font-semibold">Delta</th>
                            <th class="px-4 py-3 text-right font-semibold">After</th>
                            <th class="px-4 py-3 text-left font-semibold">Actor / Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($movements as $mov)
                            @php $pos = (float) $mov->quantity_delta >= 0; @endphp
                            <tr wire:key="mov-{{ $mov->id }}">
                                <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $mov->occurred_at->setTimezone($timezone)->format('d M Y, h:i A') }}</td>
                                <td class="px-4 py-3 text-xs">{{ $mov->branch->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $mov->variant?->displayName() }}</div>
                                    <div class="text-xs font-mono text-slate-400">{{ $mov->variant?->sku }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs uppercase font-semibold">{{ str_replace('_', ' ', $mov->movement_type) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold {{ $pos ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $pos ? '+' : '' }}{{ number_format((float) $mov->quantity_delta, 2) }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $mov->balance_after, 2) }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">
                                    <div>{{ $mov->actor?->name ?? 'System' }}</div>
                                    <div>{{ $mov->notes ?: '—' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No ledger movements yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $movements->links() }}</div>
        </div>
    @endif

    <!-- Adjust Stock Modal -->
    @if($showAdjustModal && $adjustVariant)
        <div class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-md w-full p-6 space-y-4 border border-slate-200 dark:border-slate-800">
                <div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Adjust Stock</h3>
                    <p class="text-xs text-slate-500">{{ $adjustVariant->displayName() }} &middot; Branch: {{ $activeBranch?->name }}</p>
                </div>
                <div class="space-y-3 text-sm">
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Adjustment Type</label>
                            <select wire:model.live="adjustDirection" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                                <option value="in">Stock In (+)</option>
                                <option value="out">Stock Out (-)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Quantity *</label>
                            <input type="number" step="0.01" min="0.01" wire:model="adjustQty" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                            @error('adjustQty') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    @if($adjustDirection === 'in')
                        <div>
                            <label class="block text-xs font-semibold mb-1">Incoming Unit Cost ({{ $currency }})</label>
                            <input type="number" step="0.01" min="0" wire:model="adjustUnitCost" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        </div>
                    @endif
                    <div>
                        <label class="block text-xs font-semibold mb-1">Reason / Audit Note *</label>
                        <input type="text" wire:model="adjustNotes" placeholder="e.g. Restock from vendor or damaged stock write-off" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2">
                        @error('adjustNotes') <span class="text-xs text-rose-500">{{ $message }}</span> @enderror
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showAdjustModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="button" wire:click="submitAdjustment" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs font-bold cursor-pointer">Post Adjustment</button>
                </div>
            </div>
        </div>
    @endif
</div>
