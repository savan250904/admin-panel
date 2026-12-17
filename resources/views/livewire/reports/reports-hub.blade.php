@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Operational Reports &amp; Exports</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Reconciled to immutable invoice snapshots and branch ledger balances (operational reporting, not full double-entry accounting).</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" wire:model.live="fromDate" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2">
            <span class="text-slate-400">to</span>
            <input type="date" wire:model.live="toDate" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2">
            @can('reports.export')
                <a href="{{ route('exports.sales-summary', ['from' => $fromDate, 'to' => $toDate]) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-500 text-slate-950 font-semibold">
                    Export Sales CSV
                </a>
                <a href="{{ route('exports.stock-valuation') }}"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 font-semibold">
                    Export Valuation CSV
                </a>
            @endcan
        </div>
    </div>

    <!-- Report Tabs -->
    <div class="inline-flex flex-wrap gap-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1">
        @foreach([
            'sales' => 'Sales & Tax Summary',
            'products' => 'Product Performance',
            'valuation' => 'Stock Valuation',
            'shifts' => 'Cash Shift Reconciliation',
        ] as $key => $label)
            <button type="button" wire:click="setTab('{{ $key }}')"
                    class="px-4 py-1.5 rounded-lg text-xs font-semibold cursor-pointer {{ $tab === $key ? 'bg-emerald-500 text-slate-950' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                {{ $label }}
            </button>
        @endforeach
    </div>

    @if($tab === 'sales')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Gross Sales (Incl. Tax)</div>
                <div class="text-xl font-bold tabular-nums mt-1">{{ $currency }}{{ number_format((float) $summary['gross_sales'], 2) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Net Sales (Excl. Tax)</div>
                <div class="text-xl font-bold tabular-nums mt-1">{{ $currency }}{{ number_format((float) $summary['net_sales_excl_tax'], 2) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">GST Collected</div>
                <div class="text-xl font-bold tabular-nums mt-1">{{ $currency }}{{ number_format((float) $summary['tax_collected'], 2) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Gross Profit (Net - COGS)</div>
                <div class="text-xl font-bold tabular-nums mt-1 text-emerald-600">{{ $currency }}{{ number_format((float) $summary['gross_profit'], 2) }}</div>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <h3 class="text-base font-semibold mb-3">Collections by Payment Method</h3>
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                <thead class="text-xs uppercase text-slate-500">
                    <tr>
                        <th class="py-2 text-left">Method</th>
                        <th class="py-2 text-right">Payments Count</th>
                        <th class="py-2 text-right">Amount Collected</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($paymentBreakdown as $row)
                        <tr>
                            <td class="py-2.5 uppercase font-semibold text-xs">{{ $row->method }}</td>
                            <td class="py-2.5 text-right tabular-nums">{{ $row->tx_count }}</td>
                            <td class="py-2.5 text-right tabular-nums font-bold">{{ $currency }}{{ number_format((float) $row->total_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-slate-500">No payments in selected period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($tab === 'products')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Product / SKU</th>
                            <th class="px-4 py-3 text-right">Qty Sold</th>
                            <th class="px-4 py-3 text-right">Net Revenue</th>
                            <th class="px-4 py-3 text-right">GST</th>
                            <th class="px-4 py-3 text-right">COGS (Snapshot)</th>
                            <th class="px-4 py-3 text-right">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($productRows as $row)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold">{{ $row->product_name_snapshot }}</div>
                                    <div class="text-xs font-mono text-slate-400">{{ $row->sku_snapshot }}</div>
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $row->total_qty, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $row->net_revenue, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $row->tax_amount, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $row->cogs, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-bold text-emerald-600">{{ $currency }}{{ number_format((float) $row->gross_profit, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No product sales in selected range.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'valuation')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Total Stock Value (Weighted Avg Cost)</div>
                <div class="text-xl font-bold tabular-nums mt-1">{{ $currency }}{{ number_format((float) $totalCostValuation, 2) }}</div>
            </div>
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4">
                <div class="text-xs text-slate-500">Potential Retail Valuation</div>
                <div class="text-xl font-bold tabular-nums mt-1 text-emerald-600">{{ $currency }}{{ number_format((float) $totalRetailValuation, 2) }}</div>
            </div>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Branch</th>
                            <th class="px-4 py-3 text-left">Product</th>
                            <th class="px-4 py-3 text-right">Qty</th>
                            <th class="px-4 py-3 text-right">Avg Cost</th>
                            <th class="px-4 py-3 text-right">Cost Value</th>
                            <th class="px-4 py-3 text-right">Retail Value</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @foreach($valuationRows as $bal)
                            <tr>
                                <td class="px-4 py-3 text-xs">{{ $bal->branch->name }}</td>
                                <td class="px-4 py-3 font-medium">{{ $bal->variant->displayName() }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $bal->quantity, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $bal->avg_cost, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) bcmul((string) $bal->quantity, (string) $bal->avg_cost, 2), 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold">{{ $currency }}{{ number_format((float) bcmul((string) $bal->quantity, (string) $bal->variant->retail_price, 2), 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 text-left">Opened ({{ $timezone }})</th>
                            <th class="px-4 py-3 text-left">Branch / Register</th>
                            <th class="px-4 py-3 text-left">Cashier</th>
                            <th class="px-4 py-3 text-right">Opening</th>
                            <th class="px-4 py-3 text-right">Expected</th>
                            <th class="px-4 py-3 text-right">Counted</th>
                            <th class="px-4 py-3 text-right">Variance</th>
                            <th class="px-4 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                        @forelse($shiftRows as $shift)
                            <tr>
                                <td class="px-4 py-3 text-xs">{{ $shift->opened_at->setTimezone($timezone)->format('d M Y, h:i A') }}</td>
                                <td class="px-4 py-3 text-xs">{{ $shift->branch->code }} &middot; {{ $shift->register->name }}</td>
                                <td class="px-4 py-3 text-xs">{{ $shift->user->name }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $currency }}{{ number_format((float) $shift->opening_cash, 2) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $shift->expected_cash !== null ? $currency.number_format((float) $shift->expected_cash, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $shift->counted_cash !== null ? $currency.number_format((float) $shift->counted_cash, 2) : '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums font-semibold {{ (float) ($shift->variance ?? 0) < 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                    {{ $shift->variance !== null ? $currency.number_format((float) $shift->variance, 2) : '—' }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-xs uppercase font-semibold {{ $shift->status === 'open' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $shift->status }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8 text-center text-slate-500">No shift history recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
