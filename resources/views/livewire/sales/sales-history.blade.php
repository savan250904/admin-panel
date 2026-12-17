@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Sales &amp; GST Invoices</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Immutable invoice history scoped to your authorized branches.</p>
        </div>
        @can('pos.sell')
            <a href="{{ route('pos.terminal') }}" class="px-4 py-2 rounded-xl bg-emerald-500 text-slate-950 text-xs sm:text-sm font-semibold">+ New POS Bill</a>
        @endcan
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-col sm:flex-row gap-3">
        <input type="text" wire:model.live.debounce.250ms="search" placeholder="Search invoice number, customer name, or phone..."
               class="flex-1 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3.5 py-2 text-sm">
        <select wire:model.live="methodFilter" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="">All Tenders</option>
            <option value="cash">Cash</option>
            <option value="upi">UPI / QR</option>
            <option value="card">Card</option>
            <option value="bank_transfer">Bank Transfer</option>
        </select>
        <select wire:model.live="statusFilter" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 px-3 py-2 text-sm">
            <option value="completed">Completed</option>
            <option value="held">Held Carts</option>
            <option value="all">All Status</option>
        </select>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Invoice</th>
                        <th class="px-4 py-3 text-left font-semibold">Branch</th>
                        <th class="px-4 py-3 text-left font-semibold">Customer</th>
                        <th class="px-4 py-3 text-left font-semibold">Tender</th>
                        <th class="px-4 py-3 text-right font-semibold">Tax</th>
                        <th class="px-4 py-3 text-right font-semibold">Total</th>
                        <th class="px-4 py-3 text-right font-semibold">Print / Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($sales as $sale)
                        <tr wire:key="sale-row-{{ $sale->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="px-4 py-3">
                                <a href="{{ route('sales.show', $sale) }}" class="font-mono font-semibold text-emerald-600 hover:underline">
                                    {{ $sale->invoice_number ?: 'HELD-#'.$sale->id }}
                                </a>
                                <div class="text-xs text-slate-400">{{ ($sale->sold_at ?? $sale->updated_at)->setTimezone($timezone)->format('d M Y, h:i A') }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs">{{ $sale->branch?->name }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $sale->customer?->name ?? 'Walk-in' }}</div>
                                @if($sale->customer?->gstin)
                                    <div class="text-[11px] font-mono text-slate-400">GSTIN: {{ $sale->customer->gstin }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs uppercase font-medium">{{ $sale->payments->pluck('method')->unique()->implode(', ') ?: 'Held' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-xs">{{ $currency }}{{ number_format((float) $sale->tax_total, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-bold">{{ $currency }}{{ number_format((float) $sale->grand_total, 2) }}</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap text-xs font-semibold">
                                <a href="{{ route('sales.show', $sale) }}" class="text-slate-600 dark:text-slate-300 hover:underline">View</a>
                                @if($sale->status === 'completed')
                                    <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank" class="text-emerald-600 hover:underline">80mm</a>
                                    <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a4']) }}" target="_blank" class="text-indigo-600 hover:underline">A4</a>
                                    <a href="{{ route('sales.pdf', $sale) }}" class="text-sky-600 hover:underline">PDF</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No sales found matching your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-slate-800">{{ $sales->links() }}</div>
    </div>
</div>
