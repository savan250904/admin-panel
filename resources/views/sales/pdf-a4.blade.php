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
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #0f172a; }
        .header-table { width: 100%; border-bottom: 2px solid #0f172a; padding-bottom: 10px; margin-bottom: 14px; }
        .header-table td { border: none; padding: 0; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #cbd5e1; padding: 5px 7px; }
        table.items th { background: #f1f5f9; font-size: 10px; text-transform: uppercase; }
        table.totals { width: 45%; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        table.totals th, table.totals td { border: 1px solid #cbd5e1; padding: 5px 8px; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div style="font-size:16px; font-weight:bold;">{{ $business?->legal_name ?: $business?->name }}</div>
                <div>Branch: {{ $sale->branch?->name }}</div>
                <div>{{ $sale->branch?->address }}, {{ $sale->branch?->city }}</div>
                @if($sale->branch?->effectiveGstin())<div><strong>GSTIN:</strong> {{ $sale->branch->effectiveGstin() }}</div>@endif
            </td>
            <td class="right">
                <div style="font-size:15px; font-weight:bold;">TAX INVOICE</div>
                <div><strong>No:</strong> {{ $sale->invoice_number }}</div>
                <div><strong>Date:</strong> {{ ($sale->sold_at ?? $sale->created_at)->setTimezone($tz)->format('d M Y, h:i A') }}</div>
                <div><strong>PoS State:</strong> {{ $sale->place_of_supply_state_code }} ({{ $sale->is_interstate ? 'IGST' : 'CGST+SGST' }})</div>
            </td>
        </tr>
    </table>

    <div style="margin-bottom:10px;">
        <strong>Billed To:</strong> {{ $sale->customer?->name ?? 'Walk-in Customer' }}
        @if($sale->customer?->gstin) | <strong>GSTIN:</strong> {{ $sale->customer->gstin }} @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th style="text-align:left;">#</th>
                <th style="text-align:left;">Item / SKU</th>
                <th style="text-align:left;">HSN</th>
                <th class="right">Qty</th>
                <th class="right">Rate</th>
                <th class="right">Taxable</th>
                <th class="right">GST</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($sale->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->product_name_snapshot }} ({{ $item->sku_snapshot }})</td>
                    <td>{{ $item->hsn_sac_snapshot ?: '-' }}</td>
                    <td class="right">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->taxable_amount, 2) }}</td>
                    <td class="right">{{ $currency }}{{ number_format((float) $item->tax_amount, 2) }}</td>
                    <td class="right"><strong>{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</strong></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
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
</body>
</html>
