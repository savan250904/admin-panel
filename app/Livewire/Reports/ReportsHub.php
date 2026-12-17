<?php

namespace App\Livewire\Reports;

use App\Models\Payment;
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
#[Title('Operational Reports & Exports')]
class ReportsHub extends Component
{
    public string $tab = 'sales';

    public string $fromDate = '';

    public string $toDate = '';

    public function mount(): void
    {
        Gate::authorize('reports.view');

        $timezone = Auth::user()->business?->timezone ?? 'Asia/Kolkata';
        $this->fromDate = CarbonImmutable::now($timezone)->subDays(29)->format('Y-m-d');
        $this->toDate = CarbonImmutable::now($timezone)->format('Y-m-d');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['sales', 'products', 'valuation', 'shifts'], true)) {
            $this->tab = $tab;
        }
    }

    public function render(): View
    {
        Gate::authorize('reports.view');

        $user = Auth::user();
        $timezone = $user->business?->timezone ?? 'Asia/Kolkata';
        $branchIds = app(BranchContext::class)->scopedBranchIds($user);
        $reportService = app(OperationalReportService::class);

        $from = $this->fromDate ?: CarbonImmutable::now($timezone)->subDays(29)->format('Y-m-d');
        $to = $this->toDate ?: CarbonImmutable::now($timezone)->format('Y-m-d');

        $startUtc = CarbonImmutable::parse($from, $timezone)->startOfDay()->setTimezone('UTC');
        $endUtc = CarbonImmutable::parse($to, $timezone)->endOfDay()->setTimezone('UTC');

        $summary = $reportService->dashboardSummary((int) $user->business_id, $branchIds, $startUtc, $endUtc);
        $productRows = $reportService->productPerformance((int) $user->business_id, $branchIds, $startUtc, $endUtc, 100);
        $valuationRows = $reportService->stockValuation((int) $user->business_id, $branchIds);
        $shiftRows = $reportService->shiftReport((int) $user->business_id, $branchIds, 50);

        $paymentBreakdown = count($branchIds) > 0
            ? Payment::query()
                ->join('sales', 'sales.id', '=', 'payments.sale_id')
                ->where('payments.business_id', $user->business_id)
                ->whereIn('payments.branch_id', $branchIds)
                ->where('sales.status', 'completed')
                ->whereBetween('payments.paid_at', [$startUtc, $endUtc])
                ->groupBy('payments.method')
                ->selectRaw('payments.method, COUNT(*) as tx_count, COALESCE(SUM(payments.amount), 0) as total_amount')
                ->get()
            : collect();

        $totalCostValuation = '0.00';
        $totalRetailValuation = '0.00';
        foreach ($valuationRows as $bal) {
            $totalCostValuation = bcadd($totalCostValuation, bcmul((string) $bal->quantity, (string) $bal->avg_cost, 2), 2);
            $totalRetailValuation = bcadd($totalRetailValuation, bcmul((string) $bal->quantity, (string) $bal->variant->retail_price, 2), 2);
        }

        return view('livewire.reports.reports-hub', [
            'business' => $user->business,
            'timezone' => $timezone,
            'summary' => $summary,
            'paymentBreakdown' => $paymentBreakdown,
            'productRows' => $productRows,
            'valuationRows' => $valuationRows,
            'totalCostValuation' => $totalCostValuation,
            'totalRetailValuation' => $totalRetailValuation,
            'shiftRows' => $shiftRows,
        ]);
    }
}
