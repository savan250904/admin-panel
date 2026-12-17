<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function print(Sale $sale, string $format = '80mm'): View
    {
        Gate::authorize('view', $sale);

        $sale->load(['items', 'payments', 'customer', 'branch.business', 'cashier']);

        $template = $format === 'a4' ? 'sales.print-a4' : 'sales.print-80mm';

        return view($template, [
            'sale' => $sale,
            'business' => $sale->branch?->business ?? $sale->business,
        ]);
    }

    public function pdf(Sale $sale): Response
    {
        Gate::authorize('view', $sale);

        $sale->load(['items', 'payments', 'customer', 'branch.business', 'cashier']);

        $pdf = Pdf::loadView('sales.pdf-a4', [
            'sale' => $sale,
            'business' => $sale->branch?->business ?? $sale->business,
        ])->setPaper('a4', 'portrait');

        $safeInvoice = preg_replace('/[^a-zA-Z0-9._-]/', '_', $sale->invoice_number ?: 'invoice') ?: 'invoice';

        return $pdf->download("Invoice-{$safeInvoice}.pdf");
    }
}
