<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            ['slug' => 'dashboard.view', 'name' => 'View Dashboard', 'group_name' => 'dashboard'],
            ['slug' => 'pos.sell', 'name' => 'Use POS Billing Terminal', 'group_name' => 'pos'],
            ['slug' => 'pos.shift', 'name' => 'Open & Close Cash Shifts', 'group_name' => 'pos'],
            ['slug' => 'products.view', 'name' => 'View Products & Variants', 'group_name' => 'catalog'],
            ['slug' => 'products.manage', 'name' => 'Create & Edit Products', 'group_name' => 'catalog'],
            ['slug' => 'inventory.view', 'name' => 'View Stock Balances & Ledger', 'group_name' => 'inventory'],
            ['slug' => 'inventory.adjust', 'name' => 'Adjust Branch Stock', 'group_name' => 'inventory'],
            ['slug' => 'sales.view', 'name' => 'View Sales & Invoices', 'group_name' => 'sales'],
            ['slug' => 'reports.view', 'name' => 'View Operational Reports', 'group_name' => 'reports'],
            ['slug' => 'reports.export', 'name' => 'Export CSV Reports', 'group_name' => 'reports'],
            ['slug' => 'customers.manage', 'name' => 'Create & Edit Customers', 'group_name' => 'customers'],
            ['slug' => 'branches.switch_any', 'name' => 'Switch Any Branch / All Branches', 'group_name' => 'branches'],
        ];

        $permissionMap = [];
        foreach ($permissions as $item) {
            $perm = Permission::query()->updateOrCreate(
                ['slug' => $item['slug']],
                ['name' => $item['name'], 'group_name' => $item['group_name']]
            );
            $permissionMap[$item['slug']] = $perm->id;
        }

        $roles = [
            'owner' => [
                'name' => 'Owner / Admin',
                'description' => 'Full access across all branches, settings, reports, and catalog.',
                'permissions' => array_keys($permissionMap),
            ],
            'manager' => [
                'name' => 'Branch Manager',
                'description' => 'Manages assigned branch operations, inventory, POS, and reports.',
                'permissions' => [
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
                ],
            ],
            'cashier' => [
                'name' => 'POS Cashier',
                'description' => 'Operates POS checkout terminal, cash shifts, and branch sales history.',
                'permissions' => [
                    'dashboard.view',
                    'pos.sell',
                    'pos.shift',
                    'products.view',
                    'sales.view',
                    'customers.manage',
                ],
            ],
            'stock_clerk' => [
                'name' => 'Stock Clerk',
                'description' => 'Maintains catalog, stock levels, and branch inventory adjustments.',
                'permissions' => [
                    'dashboard.view',
                    'products.view',
                    'products.manage',
                    'inventory.view',
                    'inventory.adjust',
                ],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'description' => 'Read-only access to multi-branch sales, valuation, shift, and tax reports.',
                'permissions' => [
                    'dashboard.view',
                    'sales.view',
                    'reports.view',
                    'reports.export',
                    'branches.switch_any',
                ],
            ],
        ];

        foreach ($roles as $slug => $config) {
            $role = Role::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $config['name'], 'description' => $config['description']]
            );

            $ids = array_map(fn (string $p): int => $permissionMap[$p], $config['permissions']);
            $role->permissions()->sync($ids);
        }
    }
}
