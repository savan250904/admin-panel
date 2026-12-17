<?php

namespace App\Livewire\Sales;

use App\Models\Sale;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts::app')]
#[Title('Sales & Invoices')]
class SalesHistory extends Component
{
    use WithPagination;

    public string $search = '';

    public string $statusFilter = 'completed';

    public string $methodFilter = '';

    public function mount(): void
    {
        Gate::authorize('sales.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatingMethodFilter(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        Gate::authorize('sales.view');

        $user = Auth::user();
        $branchIds = app(BranchContext::class)->scopedBranchIds($user);

        $sales = Sale::query()
            ->with(['branch', 'customer', 'cashier', 'payments'])
            ->where('business_id', $user->business_id)
            ->whereIn('branch_id', count($branchIds) ? $branchIds : [0])
            ->when($this->statusFilter !== 'all', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->methodFilter !== '', fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('method', $this->methodFilter)))
            ->when(trim($this->search) !== '', function ($q): void {
                $term = trim($this->search);
                $q->where(function ($inner) use ($term): void {
                    $inner->where('invoice_number', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
                });
            })
            ->latest('sold_at')
            ->latest('id')
            ->paginate(12);

        return view('livewire.sales.sales-history', [
            'business' => $user->business,
            'timezone' => $user->business?->timezone ?? 'Asia/Kolkata',
            'sales' => $sales,
        ]);
    }
}
