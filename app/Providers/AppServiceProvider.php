<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Policies\ProductPolicy;
use App\Policies\SalePolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Sale::class, SalePolicy::class);

        $permissions = [
            'dashboard.view',
            'pos.sell',
            'pos.shift',
            'products.view',
            'products.manage',
            'inventory.view',
            'inventory.adjust',
            'sales.view',
            'reports.view',
            'reports.export',
            'customers.manage',
            'branches.switch_any',
        ];

        foreach ($permissions as $permission) {
            Gate::define($permission, fn (User $user): bool => $user->hasPermission($permission));
        }
    }
}
