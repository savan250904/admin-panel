<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BranchSwitchController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SaleController;
use App\Livewire\Dashboard\ExecutiveDashboard;
use App\Livewire\Inventory\InventoryManager;
use App\Livewire\Pos\PosTerminal;
use App\Livewire\Products\ProductCatalog;
use App\Livewire\Reports\ReportsHub;
use App\Livewire\Sales\SaleDetail;
use App\Livewire\Sales\SalesHistory;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::middleware(['auth', 'branch.scope'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/branch/switch', [BranchSwitchController::class, 'switch'])->name('branch.switch');

    Route::get('/dashboard', ExecutiveDashboard::class)
        ->middleware('can:dashboard.view')
        ->name('dashboard');

    Route::get('/pos', PosTerminal::class)
        ->middleware('can:pos.sell')
        ->name('pos.terminal');

    Route::get('/products', ProductCatalog::class)
        ->middleware('can:products.view')
        ->name('products.index');

    Route::get('/inventory', InventoryManager::class)
        ->middleware('can:inventory.view')
        ->name('inventory.index');

    Route::get('/sales', SalesHistory::class)
        ->middleware('can:sales.view')
        ->name('sales.index');

    Route::get('/sales/{sale}', SaleDetail::class)
        ->name('sales.show');

    Route::get('/sales/{sale}/print/{format?}', [SaleController::class, 'print'])
        ->whereIn('format', ['80mm', 'a4'])
        ->name('sales.print');

    Route::get('/sales/{sale}/pdf', [SaleController::class, 'pdf'])
        ->name('sales.pdf');

    Route::get('/reports', ReportsHub::class)
        ->middleware('can:reports.view')
        ->name('reports.index');

    Route::prefix('/exports')->name('exports.')->middleware('can:reports.export')->group(function (): void {
        Route::get('/products', [ExportController::class, 'products'])->name('products');
        Route::get('/stock-valuation', [ExportController::class, 'stockValuation'])->name('stock-valuation');
        Route::get('/sales-summary', [ExportController::class, 'salesSummary'])->name('sales-summary');
    });
});
