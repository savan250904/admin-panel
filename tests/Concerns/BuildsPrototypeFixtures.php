<?php

namespace Tests\Concerns;

use App\Models\Branch;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Role;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\Hash;

trait BuildsPrototypeFixtures
{
    /**
     * @return array<string, mixed>
     */
    protected function bootstrapStore(): array
    {
        $this->seed(RbacSeeder::class);

        $business = Business::query()->create([
            'name' => 'Test Mart',
            'legal_name' => 'Test Mart Pvt Ltd',
            'gstin' => '24AABCT1234F1Z5',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'timezone' => 'Asia/Kolkata',
            'tax_mode' => 'exclusive',
            'allow_negative_stock' => false,
        ]);

        $branch1 = Branch::query()->create([
            'business_id' => $business->id,
            'code' => 'BR-01',
            'name' => 'Branch One GJ',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'invoice_prefix' => 'RNX-B1-',
            'is_active' => true,
        ]);

        $branch2 = Branch::query()->create([
            'business_id' => $business->id,
            'code' => 'BR-02',
            'name' => 'Branch Two MH',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
            'invoice_prefix' => 'RNX-B2-',
            'is_active' => true,
        ]);

        $register1 = Register::query()->create([
            'business_id' => $business->id,
            'branch_id' => $branch1->id,
            'name' => 'Counter 1',
            'code' => 'R1',
            'is_active' => true,
        ]);

        $roles = Role::query()->get()->keyBy('slug');

        $owner = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Owner User',
            'email' => 'owner@test.local',
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $owner->roles()->sync([$roles['owner']->id]);
        $owner->branches()->sync([$branch1->id => ['is_default' => true], $branch2->id => ['is_default' => false]]);

        $manager = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Manager B1',
            'email' => 'manager@test.local',
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $manager->roles()->sync([$roles['manager']->id]);
        $manager->branches()->sync([$branch1->id => ['is_default' => true]]);

        $cashier = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Cashier B1',
            'email' => 'cashier@test.local',
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $cashier->roles()->sync([$roles['cashier']->id]);
        $cashier->branches()->sync([$branch1->id => ['is_default' => true]]);

        $accountant = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Accountant User',
            'email' => 'accountant@test.local',
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $accountant->roles()->sync([$roles['accountant']->id]);
        $accountant->branches()->sync([$branch1->id => ['is_default' => true], $branch2->id => ['is_default' => false]]);

        $unit = Unit::query()->create([
            'business_id' => $business->id,
            'name' => 'Pieces',
            'short_name' => 'PCS',
            'uqc_code' => 'PCS',
            'allow_decimal' => false,
        ]);

        $tax18 = TaxRate::query()->create([
            'business_id' => $business->id,
            'name' => 'GST 18%',
            'rate' => '18.0000',
        ]);

        $category = Category::query()->create([
            'business_id' => $business->id,
            'name' => 'General',
            'slug' => 'general',
        ]);

        $product = Product::query()->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'tax_rate_id' => $tax18->id,
            'name' => 'Widget Pro',
            'sku' => 'WGT-001',
            'hsn_sac_code' => '85044090',
            'is_active' => true,
        ]);

        $variant = ProductVariant::query()->create([
            'business_id' => $business->id,
            'product_id' => $product->id,
            'name' => 'Standard',
            'sku' => 'WGT-001',
            'barcode' => '8909990000011',
            'cost_price' => '100.00',
            'retail_price' => '200.00',
            'reorder_threshold' => '5.0000',
            'is_active' => true,
        ]);

        $walkIn = Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'is_walk_in' => true,
        ]);

        $interstateCustomer = Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Mumbai Buyer',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
            'gstin' => '27AABCM1234F1Z2',
            'is_walk_in' => false,
        ]);

        return compact(
            'business',
            'branch1',
            'branch2',
            'register1',
            'owner',
            'manager',
            'cashier',
            'accountant',
            'unit',
            'tax18',
            'category',
            'product',
            'variant',
            'walkIn',
            'interstateCustomer'
        );
    }
}
