@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="space-y-6">
    <!-- Filter & Status Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white">Store Performance Overview</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Live operational metrics from MySQL ledger &middot; Timezone: {{ $timezone }}
            </p>
        </div>

        <div class="flex items-center gap-2">
            <div class="inline-flex rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-1 shadow-xs">
                @foreach(['today' => 'Today', '7d' => '7 Days', '30d' => '30 Days'] as $key => $label)
                    <button type="button" wire:click="setPeriod('{{ $key }}')"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $period === $key ? 'bg-emerald-500 text-slate-950 shadow-xs' : 'text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            @can('pos.sell')
                <a href="{{ route('pos.terminal') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-semibold shadow-xs transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Open POS</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- KPI Cards Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Net Sales (Excl. Tax)</span>
                <span class="h-8 w-8 rounded-lg bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                {{ $currency }}{{ number_format((float) $summary['net_sales_excl_tax'], 2) }}
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                Gross Collected: {{ $currency }}{{ number_format((float) $summary['gross_sales'], 2) }}
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Est. Gross Profit</span>
                <span class="h-8 w-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                {{ $currency }}{{ number_format((float) $summary['gross_profit'], 2) }}
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                COGS Snapshot: {{ $currency }}{{ number_format((float) $summary['cogs'], 2) }}
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Transactions</span>
                <span class="h-8 w-8 rounded-lg bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                {{ number_format((int) $summary['transactions_count']) }}
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                Avg Ticket: {{ $currency }}{{ number_format((float) $summary['avg_ticket'], 2) }}
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Stock Alerts</span>
                <span class="h-8 w-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-bold tabular-nums text-slate-900 dark:text-white">
                {{ $summary['low_stock_count'] + $summary['out_of_stock_count'] }}
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                <span class="text-rose-600 dark:text-rose-400 font-semibold">{{ $summary['out_of_stock_count'] }} Out</span> &middot;
                <span class="text-amber-600 dark:text-amber-400 font-semibold">{{ $summary['low_stock_count'] }} Low</span>
            </div>
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Register Shift</span>
                <span class="h-8 w-8 rounded-lg {{ $activeShift ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400' }} flex items-center justify-center">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                </span>
            </div>
            <div class="mt-3 text-lg font-bold text-slate-900 dark:text-white">
                @if($activeShift)
                    <span class="text-emerald-600 dark:text-emerald-400">Open</span>
                @else
                    <span class="text-amber-600 dark:text-amber-400">Closed</span>
                @endif
            </div>
            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400 truncate">
                @if($activeShift)
                    Drawer: <span class="font-semibold tabular-nums">{{ $currency }}{{ number_format((float) $expectedCash, 2) }}</span>
                @else
                    {{ $activeBranch?->name ?? 'Select branch' }}
                @endif
            </div>
        </div>
    </div>

    <!-- Main Chart + Top Products -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white">Sales &amp; Gross Profit Trend</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Computed from completed invoices &amp; cost snapshots</p>
                </div>
                <div wire:loading class="text-xs text-emerald-600 font-medium">Refreshing...</div>
            </div>
            <div class="relative h-72 w-full" wire:ignore
                 x-data="{
                     chart: null,
                     renderChart(payload) {
                         const canvas = this.$refs.canvas;
                         if (!canvas || !window.Chart) return;
                         if (this.chart) this.chart.destroy();
                         this.chart = new window.Chart(canvas.getContext('2d'), {
                             type: 'line',
                             data: {
                                 labels: payload.labels,
                                 datasets: [
                                     {
                                         label: 'Gross Revenue ({{ $currency }})',
                                         data: payload.revenue,
                                         borderColor: '#10B981',
                                         backgroundColor: 'rgba(16, 185, 129, 0.12)',
                                         tension: 0.35,
                                         fill: true,
                                         borderWidth: 2.5
                                     },
                                     {
                                         label: 'Est. Gross Profit ({{ $currency }})',
                                         data: payload.profit,
                                         borderColor: '#6366F1',
                                         backgroundColor: 'rgba(99, 102, 241, 0.08)',
                                         tension: 0.35,
                                         fill: true,
                                         borderWidth: 2
                                     }
                                 ]
                             },
                             options: {
                                 responsive: true,
                                 maintainAspectRatio: false,
                                 plugins: { legend: { position: 'top' } },
                                 scales: { y: { beginAtZero: true } }
                             }
                         });
                     }
                 }"
                 x-init="renderChart(@js($chartData))"
                 x-on:dashboard-chart-updated.window="renderChart($event.detail.chart)">
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>

        <!-- Top Products -->
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Top Selling Products</h3>
                @can('reports.view')
                    <a href="{{ route('reports.index') }}" class="text-xs font-medium text-emerald-600 hover:text-emerald-500">Full Report</a>
                @endcan
            </div>

            @if($topProducts->isEmpty())
                <div class="flex-1 flex items-center justify-center text-sm text-slate-500 dark:text-slate-400 py-8">
                    No completed sales in selected date range.
                </div>
            @else
                <div class="space-y-3">
                    @foreach($topProducts as $item)
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60">
                            <div class="min-w-0">
                                <div class="text-sm font-medium text-slate-900 dark:text-white truncate">{{ $item->product_name_snapshot }}</div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ $item->sku_snapshot }} &middot; {{ number_format((float) $item->total_qty, 0) }} sold
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                    {{ $currency }}{{ number_format((float) $item->gross_revenue, 2) }}
                                </div>
                                <div class="text-[11px] tabular-nums text-emerald-600 dark:text-emerald-400">
                                    Profit {{ $currency }}{{ number_format((float) $item->gross_profit, 2) }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <!-- Bottom Row: Recent Invoices + Low Stock Alerts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Recent Invoices</h3>
                @can('sales.view')
                    <a href="{{ route('sales.index') }}" class="text-xs font-medium text-emerald-600 hover:text-emerald-500">View All</a>
                @endcan
            </div>

            @if($recentSales->isEmpty())
                <div class="py-8 text-center text-sm text-slate-500 dark:text-slate-400">No invoices recorded yet.</div>
            @else
                <div class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($recentSales as $sale)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('sales.show', $sale) }}" class="text-sm font-semibold text-slate-900 dark:text-white hover:text-emerald-600">
                                        {{ $sale->invoice_number }}
                                    </a>
                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                        {{ $sale->branch?->code }}
                                    </span>
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    {{ $sale->customer?->name ?? 'Walk-in' }} &middot; {{ $sale->sold_at?->setTimezone($timezone)->format('d M Y, h:i A') }}
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">
                                    {{ $currency }}{{ number_format((float) $sale->grand_total, 2) }}
                                </div>
                                <div class="text-[11px] uppercase text-emerald-600 dark:text-emerald-400 font-medium">
                                    {{ $sale->payments->pluck('method')->unique()->implode(' + ') }}
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 shadow-xs">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Inventory Alerts</h3>
                @can('inventory.view')
                    <a href="{{ route('inventory.index') }}" class="text-xs font-medium text-emerald-600 hover:text-emerald-500">Manage Stock</a>
                @endcan
            </div>

            @if($lowStockItems->isEmpty())
                <div class="py-8 text-center text-sm text-emerald-600 dark:text-emerald-400">All items are above reorder thresholds.</div>
            @else
                <div class="space-y-2.5">
                    @foreach($lowStockItems as $alert)
                        @php $isOut = (float) $alert->quantity <= 0; @endphp
                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border {{ $isOut ? 'bg-rose-50/70 border-rose-200 dark:bg-rose-950/30 dark:border-rose-900' : 'bg-amber-50/70 border-amber-200 dark:bg-amber-950/30 dark:border-amber-900' }}">
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-slate-900 dark:text-white truncate">
                                    {{ $alert->variant?->displayName() }}
                                </div>
                                <div class="text-xs {{ $isOut ? 'text-rose-700 dark:text-rose-300' : 'text-amber-700 dark:text-amber-300' }}">
                                    {{ $alert->branch?->name }} &middot; {{ $isOut ? 'Out of Stock' : 'Low Stock' }} ({{ number_format((float) $alert->quantity, 0) }} left / min {{ number_format((float) $alert->variant?->reorder_threshold, 0) }})
                                </div>
                            </div>
                            @can('inventory.view')
                                <a href="{{ route('inventory.index') }}"
                                   class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold {{ $isOut ? 'bg-rose-600 text-white' : 'bg-amber-500 text-slate-950' }}">
                                    Restock
                                </a>
                            @endcan
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
