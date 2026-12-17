<?php

namespace App\Livewire\Dashboard;

use App\Models\Sale;
use App\Models\StockBalance;
use App\Services\Payments\ShiftService;
use App\Services\Reports\OperationalReportService;
use App\Support\BranchContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Executive Dashboard')]
class ExecutiveDashboard extends Component
{
    public string $period = '7d';

    public function mount(): void
    {
        Gate::authorize('dashboard.view');
    }

    public function setPeriod(string $period): void
    {
        if (! in_array($period, ['today', '7d', '30d'], true)) {
            return;
        }

        $this->period = $period;
        $this->dispatchChartUpdate();
    }

    private function dispatchChartUpdate(): void
    {
        $chartData = $this->buildChartData();
        $this->dispatch('dashboard-chart-updated', chart: $chartData);
    }

    /**
     * @return array{labels: array<int, string>, revenue: array<int, float>, profit: array<int, float>}
     */
    private function buildChartData(): array
    {
        $user = Auth::user();
        $branchContext = app(BranchContext::class);
        $reportService = app(OperationalReportService::class);

        $timezone = $user->business?->timezone ?? 'Asia/Kolkata';
        $branchIds = $branchContext->scopedBranchIds($user);

        $days = match ($this->period) {
            'today' => 1,
            '30d' => 30,
            default => 7,
        };

        $startLocal = CarbonImmutable::now($timezone)->subDays($days - 1)->startOfDay();

        return $reportService->salesTrendSeries(
            (int) $user->business_id,
            $branchIds,
            $startLocal,
            $days,
            $timezone
        );
    }

    public function render(): View
    {
        Gate::authorize('dashboard.view');

        $user = Auth::user();
        $branchContext = app(BranchContext::class);
        $reportService = app(OperationalReportService::class);
        $shiftService = app(ShiftService::class);

        $timezone = $user->business?->timezone ?? 'Asia/Kolkata';
        $branchIds = $branchContext->scopedBranchIds($user);

        $nowLocal = CarbonImmutable::now($timezone);
        $days = match ($this->period) {
            'today' => 1,
            '30d' => 30,
            default => 7,
        };

        $startUtc = $nowLocal->subDays($days - 1)->startOfDay()->setTimezone('UTC');
        $endUtc = $nowLocal->endOfDay()->setTimezone('UTC');

        $summary = $reportService->dashboardSummary((int) $user->business_id, $branchIds, $startUtc, $endUtc);
        $chartData = $this->buildChartData();
        $topProducts = $reportService->productPerformance((int) $user->business_id, $branchIds, $startUtc, $endUtc, 5);

        $recentSales = count($branchIds) > 0
            ? Sale::query()
                ->with(['branch', 'customer', 'payments'])
                ->where('business_id', $user->business_id)
                ->whereIn('branch_id', $branchIds)
                ->where('status', 'completed')
                ->latest('sold_at')
                ->limit(6)
                ->get()
            : collect();

        $lowStockItems = count($branchIds) > 0
            ? StockBalance::query()
                ->with(['branch', 'variant.product'])
                ->join('product_variants', 'product_variants.id', '=', 'stock_balances.product_variant_id')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->where('stock_balances.business_id', $user->business_id)
                ->whereIn('stock_balances.branch_id', $branchIds)
                ->where('products.is_active', true)
                ->where('products.is_service', false)
                ->whereColumn('stock_balances.quantity', '<=', 'product_variants.reorder_threshold')
                ->select('stock_balances.*')
                ->orderBy('stock_balances.quantity')
                ->limit(6)
                ->get()
            : collect();

        $activeBranch = $branchContext->activeBranch($user);
        $activeShift = $activeBranch ? $shiftService->activeShiftForBranch($activeBranch->id) : null;
        $expectedCash = $activeShift ? $shiftService->expectedCashForShift($activeShift) : '0.00';

        return view('livewire.dashboard.executive-dashboard', [
            'business' => $user->business,
            'timezone' => $timezone,
            'summary' => $summary,
            'chartData' => $chartData,
            'topProducts' => $topProducts,
            'recentSales' => $recentSales,
            'lowStockItems' => $lowStockItems,
            'activeBranch' => $activeBranch,
            'activeShift' => $activeShift,
            'expectedCash' => $expectedCash,
        ]);
    }
}
