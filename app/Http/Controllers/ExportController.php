<?php

namespace App\Http\Controllers;

use App\Models\ProductVariant;
use App\Services\Reports\OperationalReportService;
use App\Services\Reports\SafeCsvExporter;
use App\Support\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(
        private BranchContext $branchContext,
        private SafeCsvExporter $csvExporter,
        private OperationalReportService $reportService,
    ) {}

    public function products(Request $request): StreamedResponse
    {
        Gate::authorize('reports.export');
        $user = $request->user();
        abort_if(! $user, 401);

        $variants = ProductVariant::query()
            ->with(['product.category', 'product.brand', 'product.unit', 'product.taxRate'])
            ->where('business_id', $user->business_id)
            ->orderBy('sku')
            ->limit(config('retailnexa.defaults.export_max_rows', 10000))
            ->get();

        $headers = ['SKU', 'Barcode', 'Product Name', 'Variant', 'Category', 'Unit (UQC)', 'HSN/SAC', 'Tax %', 'Cost Price', 'Retail Price', 'Wholesale Price', 'Reorder Threshold', 'Status'];

        $rows = $variants->map(fn (ProductVariant $v): array => [
            $v->sku,
            $v->barcode ?: '-',
            $v->product->name,
            $v->name,
            $v->product->category?->name ?? '-',
            ($v->product->unit?->short_name ?? 'PCS').' ('.($v->product->unit?->uqc_code ?? 'PCS').')',
            $v->product->hsn_sac_code ?? '-',
            $v->product->taxRate?->rate ?? '0.00',
            $v->cost_price,
            $v->retail_price,
            $v->wholesale_price ?? '-',
            $v->reorder_threshold,
            $v->is_active && $v->product->is_active ? 'Active' : 'Inactive',
        ]);

        return $this->csvExporter->stream('retailnexa-products-'.now()->format('Ymd-His').'.csv', $headers, $rows);
    }

    public function stockValuation(Request $request): StreamedResponse
    {
        Gate::authorize('reports.export');
        $user = $request->user();
        abort_if(! $user, 401);

        $branchIds = $this->branchContext->scopedBranchIds($user);
        $balances = $this->reportService->stockValuation((int) $user->business_id, $branchIds);

        $headers = ['Branch', 'SKU', 'Product', 'Category', 'Unit', 'Qty On Hand', 'Reorder Threshold', 'Weighted Avg Cost', 'Stock Cost Value', 'Retail Price', 'Stock Retail Value'];

        $rows = $balances->map(function ($b): array {
            $costVal = bcmul((string) $b->quantity, (string) $b->avg_cost, 2);
            $retailVal = bcmul((string) $b->quantity, (string) $b->variant->retail_price, 2);

            return [
                $b->branch->name,
                $b->variant->sku,
                $b->variant->displayName(),
                $b->variant->product->category?->name ?? '-',
                $b->variant->product->unit?->short_name ?? 'PCS',
                $b->quantity,
                $b->variant->reorder_threshold,
                $b->avg_cost,
                $costVal,
                $b->variant->retail_price,
                $retailVal,
            ];
        });

        return $this->csvExporter->stream('retailnexa-stock-valuation-'.now()->format('Ymd-His').'.csv', $headers, $rows);
    }

    public function salesSummary(Request $request): StreamedResponse
    {
        Gate::authorize('reports.export');
        $user = $request->user();
        abort_if(! $user, 401);

        $timezone = $user->business?->timezone ?? 'Asia/Kolkata';
        $fromInput = $request->string('from')->toString() ?: now($timezone)->subDays(29)->format('Y-m-d');
        $toInput = $request->string('to')->toString() ?: now($timezone)->format('Y-m-d');

        $startUtc = CarbonImmutable::parse($fromInput, $timezone)->startOfDay()->setTimezone('UTC');
        $endUtc = CarbonImmutable::parse($toInput, $timezone)->endOfDay()->setTimezone('UTC');
        $branchIds = $this->branchContext->scopedBranchIds($user);

        $rowsData = $this->reportService->productPerformance((int) $user->business_id, $branchIds, $startUtc, $endUtc, 5000);

        $headers = ['SKU', 'Product', 'Variant', 'Qty Sold', 'Net Revenue (Excl Tax)', 'Tax Amount', 'Gross Revenue', 'COGS (Historical)', 'Gross Profit'];

        $rows = $rowsData->map(fn ($r): array => [
            $r->sku_snapshot,
            $r->product_name_snapshot,
            $r->variant_name_snapshot,
            number_format((float) $r->total_qty, 2, '.', ''),
            number_format((float) $r->net_revenue, 2, '.', ''),
            number_format((float) $r->tax_amount, 2, '.', ''),
            number_format((float) $r->gross_revenue, 2, '.', ''),
            number_format((float) $r->cogs, 2, '.', ''),
            number_format((float) $r->gross_profit, 2, '.', ''),
        ]);

        return $this->csvExporter->stream("retailnexa-sales-performance-{$fromInput}-to-{$toInput}.csv", $headers, $rows);
    }
}
