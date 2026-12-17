<?php

namespace App\Livewire\Sales;

use App\Models\Sale;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Invoice Detail')]
class SaleDetail extends Component
{
    public Sale $sale;

    public function mount(Sale $sale): void
    {
        Gate::authorize('view', $sale);
        $this->sale = $sale->load(['items', 'payments', 'customer', 'branch.business', 'cashier']);
    }

    public function render(): View
    {
        Gate::authorize('view', $this->sale);

        return view('livewire.sales.sale-detail', [
            'business' => Auth::user()->business,
            'timezone' => Auth::user()->business?->timezone ?? 'Asia/Kolkata',
        ]);
    }
}
