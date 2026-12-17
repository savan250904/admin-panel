<?php

namespace App\Services\Reports;

use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Shift;
use App\Models\StockBalance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OperationalReportService
{
    /**
     * Aggregate dashboard KPIs for authorized branches and UTC date window.
     *
     * @param  array<int, int>  $branchIds
     * @return array<string, mixed>
     */
    public function dashboardSummary(int $businessId, array $branchIds, CarbonImmutable $startUtc, CarbonImmutable $endUtc): array
    {
        if (count($branchIds) === 0) {
            return [
                'gross_sales' => '0.00',
                'discounts' => '0.00',
                'net_sales_excl_tax' => '0.00',
                'tax_collected' => '0.00',
                'cogs' => '0.00',
                'gross_profit' => '0.00',
                'transactions_count' => 0,
                'avg_ticket' => '0.00',
                'low_stock_count' => 0,
                'out_of_stock_count' => 0,
            ];
        }

        $salesAgg = Sale::query()
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $branchIds)
            ->where('status', 'completed')
            ->whereBetween('sold_at', [$startUtc, $endUtc])
            ->selectRaw('
                COALESCE(SUM(grand_total), 0) as gross_sales,
                COALESCE(SUM(discount_total), 0) as discounts,
                COALESCE(SUM(taxable_total), 0) as net_sales_excl_tax,
                COALESCE(SUM(tax_total), 0) as tax_collected,
                COUNT(*) as transactions_count
            ')
            ->first();

        $cogsRow = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $businessId)
            ->whereIn('sales.branch_id', $branchIds)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sold_at', [$startUtc, $endUtc])
            ->selectRaw('COALESCE(SUM(sale_items.quantity * sale_items.unit_cost_snapshot), 0) as cogs')
            ->first();

        $netSales = number_format((float) ($salesAgg->net_sales_excl_tax ?? 0), 2, '.', '');
        $grossSales = number_format((float) ($salesAgg->gross_sales ?? 0), 2, '.', '');
        $discounts = number_format((float) ($salesAgg->discounts ?? 0), 2, '.', '');
        $taxCollected = number_format((float) ($salesAgg->tax_collected ?? 0), 2, '.', '');
        $cogs = number_format((float) ($cogsRow->cogs ?? 0), 2, '.', '');
        $grossProfit = bcsub($netSales, $cogs, 2);
        $txCount = (int) ($salesAgg->transactions_count ?? 0);
        $avgTicket = $txCount > 0 ? bcdiv($grossSales, (string) $txCount, 2) : '0.00';

        $stockAlerts = StockBalance::query()
            ->join('product_variants', 'product_variants.id', '=', 'stock_balances.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('stock_balances.business_id', $businessId)
            ->whereIn('stock_balances.branch_id', $branchIds)
            ->where('products.is_active', true)
            ->where('products.is_service', false)
            ->selectRaw('
                SUM(CASE WHEN stock_balances.quantity <= 0 THEN 1 ELSE 0 END) as out_of_stock_count,
                SUM(CASE WHEN stock_balances.quantity > 0 AND stock_balances.quantity <= product_variants.reorder_threshold THEN 1 ELSE 0 END) as low_stock_count
            ')
            ->first();

        return [
            'gross_sales' => $grossSales,
            'discounts' => $discounts,
            'net_sales_excl_tax' => $netSales,
            'tax_collected' => $taxCollected,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'transactions_count' => $txCount,
            'avg_ticket' => $avgTicket,
            'low_stock_count' => (int) ($stockAlerts->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($stockAlerts->out_of_stock_count ?? 0),
        ];
    }

    /**
     * Build daily revenue & profit trend series for Chart.js in business timezone.
     *
     * @param  array<int, int>  $branchIds
     * @return array{labels: array<int, string>, revenue: array<int, float>, profit: array<int, float>}
     */
    public function salesTrendSeries(
        int $businessId,
        array $branchIds,
        CarbonImmutable $startLocal,
        int $days,
        string $timezone,
    ): array {
        $labels = [];
        $buckets = [];

        for ($i = 0; $i < $days; $i++) {
            $day = $startLocal->addDays($i);
            $key = $day->format('Y-m-d');
            $labels[] = $day->format('d M');
            $buckets[$key] = ['revenue' => '0.00', 'profit' => '0.00'];
        }

        if (count($branchIds) > 0) {
            $startUtc = $startLocal->startOfDay()->setTimezone('UTC');
            $endUtc = $startLocal->addDays($days - 1)->endOfDay()->setTimezone('UTC');

            $sales = Sale::query()
                ->with('items')
                ->where('business_id', $businessId)
                ->whereIn('branch_id', $branchIds)
                ->where('status', 'completed')
                ->whereBetween('sold_at', [$startUtc, $endUtc])
                ->get();

            foreach ($sales as $sale) {
                $localKey = $sale->sold_at->setTimezone($timezone)->format('Y-m-d');
                if (! isset($buckets[$localKey])) {
                    continue;
                }

                $cogs = '0.00';
                foreach ($sale->items as $item) {
                    $cogs = bcadd($cogs, bcmul((string) $item->quantity, (string) $item->unit_cost_snapshot, 2), 2);
                }

                $buckets[$localKey]['revenue'] = bcadd($buckets[$localKey]['revenue'], (string) $sale->grand_total, 2);
                $lineProfit = bcsub((string) $sale->taxable_total, $cogs, 2);
                $buckets[$localKey]['profit'] = bcadd($buckets[$localKey]['profit'], $lineProfit, 2);
            }
        }

        return [
            'labels' => $labels,
            'revenue' => array_map(fn (array $b): float => (float) $b['revenue'], array_values($buckets)),
            'profit' => array_map(fn (array $b): float => (float) $b['profit'], array_values($buckets)),
        ];
    }

    /**
     * Product performance breakdown using historical cost snapshots.
     *
     * @param  array<int, int>  $branchIds
     */
    public function productPerformance(
        int $businessId,
        array $branchIds,
        CarbonImmutable $startUtc,
        CarbonImmutable $endUtc,
        int $limit = 50,
    ): Collection {
        if (count($branchIds) === 0) {
            return collect();
        }

        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $businessId)
            ->whereIn('sales.branch_id', $branchIds)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.sold_at', [$startUtc, $endUtc])
            ->groupBy('sale_items.product_variant_id', 'sale_items.product_name_snapshot', 'sale_items.variant_name_snapshot', 'sale_items.sku_snapshot')
            ->selectRaw('
                sale_items.product_variant_id,
                sale_items.product_name_snapshot,
                sale_items.variant_name_snapshot,
                sale_items.sku_snapshot,
                SUM(sale_items.quantity) as total_qty,
                SUM(sale_items.taxable_amount) as net_revenue,
                SUM(sale_items.tax_amount) as tax_amount,
                SUM(sale_items.line_total) as gross_revenue,
                SUM(sale_items.quantity * sale_items.unit_cost_snapshot) as cogs,
                SUM(sale_items.taxable_amount - (sale_items.quantity * sale_items.unit_cost_snapshot)) as gross_profit
            ')
            ->orderByDesc('gross_revenue')
            ->limit($limit)
            ->get();
    }

    /**
     * Current stock valuation per branch and variant.
     *
     * @param  array<int, int>  $branchIds
     */
    public function stockValuation(int $businessId, array $branchIds): Collection
    {
        if (count($branchIds) === 0) {
            return collect();
        }

        return StockBalance::query()
            ->with(['branch', 'variant.product.category', 'variant.product.unit'])
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $branchIds)
            ->whereHas('variant.product', fn ($q) => $q->where('is_active', true)->where('is_service', false))
            ->orderBy('branch_id')
            ->get();
    }

    /**
     * Shift history & cash reconciliation report.
     *
     * @param  array<int, int>  $branchIds
     */
    public function shiftReport(int $businessId, array $branchIds, int $limit = 30): Collection
    {
        if (count($branchIds) === 0) {
            return collect();
        }

        return Shift::query()
            ->with(['branch', 'register', 'user'])
            ->where('business_id', $businessId)
            ->whereIn('branch_id', $branchIds)
            ->latest('opened_at')
            ->limit($limit)
            ->get();
    }
}
