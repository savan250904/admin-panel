@php
    $currency = $business?->currency_symbol ?? '₹';
    $tz = $business?->timezone ?? 'Asia/Kolkata';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Tax Invoice {{ $sale->invoice_number }}</title>
    <style>
        @page { size: A4; margin: 14mm; }
        body { font-family: system-ui, -apple-system, sans-serif; font-size: 12px; color: #0f172a; margin: 0 auto; max-width: 780px; padding: 20px; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        th { background: #f8fafc; font-size: 11px; text-transform: uppercase; }
        .right { text-align: right; }
        .no-print { margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center; background: #f1f5f9; padding: 10px 14px; border-radius: 8px; }
        @media print { .no-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <div class="no-print">
        <span style="font-size:12px;">A4 Tax Invoice Preview &middot; {{ $sale->invoice_number }}</span>
        <button onclick="window.print()" style="padding:7px 14px; background:#0f172a; color:#fff; border:none; border-radius:6px; cursor:pointer; font-weight:600;">Print A4 Invoice</button>
    </div>

    <div class="header">
        <div>
            <div style="font-size:18px; font-weight:800;">{{ $business?->legal_name ?: $business?->name }}</div>
            <div>Branch: {{ $sale->branch?->name }}</div>
            <div>{{ $sale->branch?->address }}, {{ $sale->branch?->city }} - {{ $sale->branch?->state_name }} ({{ $sale->branch?->state_code }})</div>
            @if($sale->branch?->effectiveGstin())<div><strong>GSTIN:</strong> {{ $sale->branch->effectiveGstin() }}</div>@endif
        </div>
        <div class="right">
            <div style="font-size:16px; font-weight:700;">TAX INVOICE</div>
            <div><strong>No:</strong> {{ $sale->invoice_number }}</div>
            <div><strong>Date:</strong> {{ ($sale->sold_at ?? $sale->created_at)->setTimezone($tz)->format('d M Y, h:i A') }}</div>
            <div><strong>Place of Supply:</strong> State {{ $sale->place_of_supply_state_code }} ({{ $sale->is_interstate ? 'IGST' : 'CGST+SGST' }})</div>
        </div>
    </div>

    <div style="margin-bottom:14px;">
        <strong>Billed To:</strong> {{ $sale->customer?->name ?? 'Walk-in Customer' }}
        @if($sale->customer?->phone) &middot; {{ $sale->customer->phone }} @endif
        @if($sale->customer?->gstin) <br><strong>Customer GSTIN:</strong> {{ $sale->customer->gstin }} @endif
        @if($sale->customer?->address) <br>{{ $sale->customer->address }} @endif
    </div>

    <table>
        <thead>
            <tr>
                <th style="text-align:left;">#</th>
                <th style="text-align:left;">Description / SKU</th>
                <th style="text-align:left;">HSN/SAC</th>
                <th class="right">Qty</th>
                <th class="right">Rate</th>
                <th class="right">Disc</th>
                <th class="right">Taxable</th>
                <th class="right">GST</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->product_name_snapshot }} <br><small style="color:#64748b;">{{ $item->sku_snapshot }}</small></td>
                    <td>{{ $item->hsn_sac_snapshot ?: '-' }}</td>
                    <td class="right">{{ number_format((float) $item->quantity, 2) }} {{ $item->unit_short_snapshot }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->discount_amount, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->taxable_amount, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->tax_amount, 2) }} ({{ number_format((float) $item->tax_rate_snapshot, 0) }}%)</td>
                    <td class="right"><strong>{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="width:45%; margin-left:auto; margin-top:16px;">
        <tr><td>Subtotal</td><td class="right">{{ $currency }}{{ number_format((float) $sale->subtotal, 2) }}</td></tr>
        <tr><td>Discounts</td><td class="right">-{{ $currency }}{{ number_format((float) $sale->discount_total, 2) }}</td></tr>
        <tr><td>Taxable Value</td><td class="right">{{ $currency }}{{ number_format((float) $sale->taxable_total, 2) }}</td></tr>
        @if($sale->is_interstate)
            <tr><td>IGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->igst_total, 2) }}</td></tr>
        @else
            <tr><td>CGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->cgst_total, 2) }}</td></tr>
            <tr><td>SGST</td><td class="right">{{ $currency }}{{ number_format((float) $sale->sgst_total, 2) }}</td></tr>
        @endif
        <tr><th>Grand Total</th><th class="right">{{ $currency }}{{ number_format((float) $sale->grand_total, 2) }}</th></tr>
    </table>

    <p style="margin-top:24px; font-size:10px; color:#64748b;">
        Note: Prototype invoice generated by {{ config('retailnexa.brand.name') }}. Validate statutory GST invoice particulars with your Chartered Accountant before live tax filing.
    </p>
</body>
</html>
