@php
    $currency = $business?->currency_symbol ?? '₹';
    $tz = $business?->timezone ?? 'Asia/Kolkata';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $sale->invoice_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 4mm; }
        body { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 11px; color: #000; margin: 0 auto; width: 72mm; padding: 6px; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: bold; }
        .line { border-top: 1px dashed #333; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td, th { padding: 2px 0; vertical-align: top; }
        .no-print { text-align: center; margin-bottom: 10px; padding: 8px; background: #f1f5f9; border-radius: 6px; font-family: sans-serif; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:6px 12px; cursor:pointer; font-weight:bold;">Print 80mm Receipt</button>
        <span style="display:block; font-size:10px; color:#475569; margin-top:4px;">Browser print mode (requires OS thermal printer selection)</span>
    </div>

    <div class="center">
        <div class="bold" style="font-size:14px;">{{ $business?->name }}</div>
        <div>{{ $sale->branch?->name }}</div>
        @if($sale->branch?->address)<div>{{ $sale->branch->address }}</div>@endif
        @if($sale->branch?->effectiveGstin())<div>GSTIN: {{ $sale->branch->effectiveGstin() }}</div>@endif
    </div>

    <div class="line"></div>
    <div>Invoice: <span class="bold">{{ $sale->invoice_number }}</span></div>
    <div>Date: {{ ($sale->sold_at ?? $sale->created_at)->setTimezone($tz)->format('d/m/Y h:i A') }}</div>
    <div>Cashier: {{ $sale->cashier?->name }}</div>
    <div>Customer: {{ $sale->customer?->name ?? 'Walk-in' }}</div>
    @if($sale->customer?->gstin)<div>Cust GSTIN: {{ $sale->customer->gstin }}</div>@endif
    <div class="line"></div>

    <table>
        <thead>
            <tr>
                <th style="text-align:left;">Item</th>
                <th class="right">Qty</th>
                <th class="right">Amt</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name_snapshot }}
                        <div style="font-size:9px; color:#444;">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }} | GST {{ number_format((float) $item->tax_rate_snapshot, 0) }}%</div>
                    </td>
                    <td class="right">{{ number_format((float) $item->quantity, 0) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">{{ $currency }}{{ number_format((float) $sale->subtotal, 2) }}</td></tr>
        @if((float) $sale->discount_total > 0)
            <tr><td>Discount</td><td class="right">-{{ $currency }}{{ number_format((float) $sale->discount_total, 2) }}</td></tr>
        @endif
        <tr><td>Taxable</td><td class="right">{{ $currency }}{{ number_format((float) $sale->taxable_total, 2) }}</td></tr>
        @if($sale->is_interstate)
            <tr><td>IGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->igst_total, 2) }}</td></tr>
        @else
            <tr><td>CGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->cgst_total, 2) }}</td></tr>
            <tr><td>SGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->sgst_total, 2) }}</td></tr>
        @endif
        <tr class="bold" style="font-size:13px;"><td>GRAND TOTAL</td><td class="right">{{ $currency }}{{ number_format((float) $sale->grand_total, 2) }}</td></tr>
    </table>

    <div class="line"></div>
    @foreach($sale->payments as $pay)
        <div>Paid ({{ strtoupper($pay->method) }}): {{ $currency }}{{ number_format((float) $pay->tendered_amount, 2) }}</div>
    @endforeach
    @if((float) $sale->change_due > 0)
        <div>Change Returned: {{ $currency }}{{ number_format((float) $sale->change_due, 2) }}</div>
    @endif

    <div class="line"></div>
    <div class="center" style="font-size:10px;">Thank you for your business!</div>
</body>
</html>
