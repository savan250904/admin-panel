@php
    $currency = $business?->currency_symbol ?? '₹';
@endphp

<div class="max-w-4xl mx-auto space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-emerald-600 hover:underline">&larr; Back to Sales</a>
            <h2 class="text-xl font-bold text-slate-900 dark:text-white mt-1">
                Invoice {{ $sale->invoice_number ?: 'HELD-#'.$sale->id }}
            </h2>
        </div>

        @if($sale->status === 'completed')
            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => '80mm']) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl bg-slate-900 text-white">Print 80mm Receipt</a>
                <a href="{{ route('sales.print', ['sale' => $sale, 'format' => 'a4']) }}" target="_blank"
                   class="px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900">Print A4 Tax Invoice</a>
                <a href="{{ route('sales.pdf', $sale) }}"
                   class="px-3.5 py-2 rounded-xl bg-emerald-500 text-slate-950">Download PDF</a>
            </div>
        @endif
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <div class="text-xs uppercase font-semibold text-slate-400">Supplier Branch</div>
                <div class="font-bold text-slate-900 dark:text-white">{{ $sale->branch?->name }}</div>
                <div class="text-xs text-slate-500">{{ $sale->branch?->address }}, {{ $sale->branch?->city }}</div>
                <div class="text-xs text-slate-500">GSTIN: {{ $sale->branch?->effectiveGstin() ?? '—' }} &middot; State: {{ $sale->branch?->state_code }}</div>
            </div>
            <div class="sm:text-right">
                <div class="text-xs uppercase font-semibold text-slate-400">Customer / Place of Supply</div>
                <div class="font-bold text-slate-900 dark:text-white">{{ $sale->customer?->name ?? 'Walk-in Customer' }}</div>
                <div class="text-xs text-slate-500">PoS State Code: {{ $sale->place_of_supply_state_code }} ({{ $sale->is_interstate ? 'IGST Inter-State' : 'CGST+SGST Intra-State' }})</div>
                @if($sale->customer?->gstin)
                    <div class="text-xs font-mono text-slate-500">GSTIN: {{ $sale->customer->gstin }}</div>
                @endif
                <div class="text-xs text-slate-400 mt-1">{{ ($sale->sold_at ?? $sale->updated_at)->setTimezone($timezone)->format('d M Y, h:i A') }}</div>
            </div>
        </div>

        <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-xl">
            <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/70 uppercase text-slate-500">
                    <tr>
                        <th class="px-3 py-2.5 text-left">Item / HSN</th>
                        <th class="px-3 py-2.5 text-right">Qty</th>
                        <th class="px-3 py-2.5 text-right">Rate</th>
                        <th class="px-3 py-2.5 text-right">Disc</th>
                        <th class="px-3 py-2.5 text-right">Taxable</th>
                        <th class="px-3 py-2.5 text-right">GST</th>
                        <th class="px-3 py-2.5 text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @foreach($sale->items as $item)
                        <tr>
                            <td class="px-3 py-2.5">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $item->product_name_snapshot }}</div>
                                <div class="text-slate-400 font-mono">{{ $item->sku_snapshot }} &middot; HSN {{ $item->hsn_sac_snapshot ?: '—' }}</div>
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit_short_snapshot }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ $currency }}{{ number_format((float) $item->discount_amount, 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">{{ $currency }}{{ number_format((float) $item->taxable_amount, 2) }}</td>
                            <td class="px-3 py-2.5 text-right tabular-nums">
                                {{ $currency }}{{ number_format((float) $item->tax_amount, 2) }}
                                <span class="text-slate-400">({{ number_format((float) $item->tax_rate_snapshot, 0) }}%)</span>
                            </td>
                            <td class="px-3 py-2.5 text-right tabular-nums font-bold">{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
            <div>
                <h4 class="text-xs font-semibold uppercase text-slate-400 mb-2">Recorded Payments</h4>
                <div class="space-y-1.5">
                    @foreach($sale->payments as $pay)
                        <div class="flex justify-between text-xs p-2 rounded-lg bg-slate-50 dark:bg-slate-800">
                            <span class="uppercase font-semibold">{{ $pay->method }} {{ $pay->reference_code ? '('.$pay->reference_code.')' : '' }}</span>
                            <span class="tabular-nums font-semibold">{{ $currency }}{{ number_format((float) $pay->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="space-y-1.5 text-xs">
                <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->subtotal, 2) }}</span></div>
                <div class="flex justify-between"><span>Discounts</span><span class="tabular-nums text-rose-600">-{{ $currency }}{{ number_format((float) $sale->discount_total, 2) }}</span></div>
                <div class="flex justify-between"><span>Taxable Value</span><span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->taxable_total, 2) }}</span></div>
                @if($sale->is_interstate)
                    <div class="flex justify-between"><span>IGST</span><span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->igst_total, 2) }}</span></div>
                @else
                    <div class="flex justify-between"><span>CGST</span><span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->cgst_total, 2) }}</span></div>
                    <div class="flex justify-between"><span>SGST</span><span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->sgst_total, 2) }}</span></div>
                @endif
                <div class="flex justify-between text-base font-bold pt-2 border-t border-slate-200 dark:border-slate-800">
                    <span>Grand Total</span>
                    <span class="tabular-nums">{{ $currency }}{{ number_format((float) $sale->grand_total, 2) }}</span>
                </div>
            </div>
        </div>
    </div>
</div>
