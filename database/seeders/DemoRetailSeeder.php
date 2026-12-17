<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Business;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Models\Register;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\TaxRate;
use App\Models\Unit;
use App\Models\User;
use App\Services\Inventory\StockLedgerService;
use App\Services\Payments\ShiftService;
use App\Services\Sales\FinalizeSaleService;
use App\Services\Tax\TaxCalculatorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoRetailSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        if (Business::query()->exists()) {
            return;
        }

        $business = Business::query()->create([
            'name' => 'Shree Ganesh Retail Mart',
            'legal_name' => 'Shree Ganesh Retail Mart Pvt. Ltd.',
            'gstin' => '24AABCS1429B1Z5',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'currency_code' => 'INR',
            'currency_symbol' => '₹',
            'timezone' => 'Asia/Kolkata',
            'tax_mode' => 'exclusive',
            'allow_negative_stock' => false,
        ]);

        $amdBranch = Branch::query()->create([
            'business_id' => $business->id,
            'code' => 'AMD-01',
            'name' => 'Ahmedabad Main Store',
            'phone' => '+91 79 2658 4410',
            'email' => 'ahmedabad@retailnexa.demo',
            'address' => '14 Navrangpura Trade Square, CG Road',
            'city' => 'Ahmedabad',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'gstin' => '24AABCS1429B1Z5',
            'invoice_prefix' => 'RNX-AMD-',
            'is_active' => true,
        ]);

        $mumBranch = Branch::query()->create([
            'business_id' => $business->id,
            'code' => 'MUM-02',
            'name' => 'Mumbai Satellite Store',
            'phone' => '+91 22 4012 8890',
            'email' => 'mumbai@retailnexa.demo',
            'address' => 'Unit 8, Andheri Link Plaza, Andheri West',
            'city' => 'Mumbai',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
            'gstin' => '27AABCS1429B1Z9',
            'invoice_prefix' => 'RNX-MUM-',
            'is_active' => true,
        ]);

        $amdRegister = Register::query()->create([
            'business_id' => $business->id,
            'branch_id' => $amdBranch->id,
            'name' => 'Counter 1 (Main)',
            'code' => 'AMD-R1',
            'is_active' => true,
        ]);

        $mumRegister = Register::query()->create([
            'business_id' => $business->id,
            'branch_id' => $mumBranch->id,
            'name' => 'Counter 1 (Mumbai)',
            'code' => 'MUM-R1',
            'is_active' => true,
        ]);

        $demoPassword = Hash::make('RetailNexa@2026');
        $roleModels = Role::query()->get()->keyBy('slug');

        $owner = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Aarav Patel',
            'email' => 'owner@retailnexa.demo',
            'phone' => '9825011101',
            'password' => $demoPassword,
            'is_active' => true,
        ]);
        $owner->roles()->sync([$roleModels['owner']->id]);
        $owner->branches()->sync([
            $amdBranch->id => ['is_default' => true],
            $mumBranch->id => ['is_default' => false],
        ]);

        $manager = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Neha Desai',
            'email' => 'manager@retailnexa.demo',
            'phone' => '9825011102',
            'password' => $demoPassword,
            'is_active' => true,
        ]);
        $manager->roles()->sync([$roleModels['manager']->id]);
        $manager->branches()->sync([$amdBranch->id => ['is_default' => true]]);

        $cashier = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Rohan Shah',
            'email' => 'cashier@retailnexa.demo',
            'phone' => '9825011103',
            'password' => $demoPassword,
            'is_active' => true,
        ]);
        $cashier->roles()->sync([$roleModels['cashier']->id]);
        $cashier->branches()->sync([$amdBranch->id => ['is_default' => true]]);

        $clerk = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Kiran Joshi',
            'email' => 'clerk@retailnexa.demo',
            'phone' => '9825011104',
            'password' => $demoPassword,
            'is_active' => true,
        ]);
        $clerk->roles()->sync([$roleModels['stock_clerk']->id]);
        $clerk->branches()->sync([$amdBranch->id => ['is_default' => true]]);

        $accountant = User::query()->create([
            'business_id' => $business->id,
            'name' => 'Meera Iyer',
            'email' => 'accountant@retailnexa.demo',
            'phone' => '9825011105',
            'password' => $demoPassword,
            'is_active' => true,
        ]);
        $accountant->roles()->sync([$roleModels['accountant']->id]);
        $accountant->branches()->sync([
            $amdBranch->id => ['is_default' => true],
            $mumBranch->id => ['is_default' => false],
        ]);

        // Units (India GST UQC aligned)
        $units = [
            'PCS' => Unit::query()->create(['business_id' => $business->id, 'name' => 'Pieces', 'short_name' => 'PCS', 'uqc_code' => 'PCS', 'allow_decimal' => false]),
            'BOX' => Unit::query()->create(['business_id' => $business->id, 'name' => 'Box', 'short_name' => 'BOX', 'uqc_code' => 'BOX', 'allow_decimal' => false]),
            'KGS' => Unit::query()->create(['business_id' => $business->id, 'name' => 'Kilograms', 'short_name' => 'KG', 'uqc_code' => 'KGS', 'allow_decimal' => true]),
            'LTR' => Unit::query()->create(['business_id' => $business->id, 'name' => 'Litres', 'short_name' => 'LTR', 'uqc_code' => 'LTR', 'allow_decimal' => true]),
            'PAC' => Unit::query()->create(['business_id' => $business->id, 'name' => 'Packs', 'short_name' => 'PAC', 'uqc_code' => 'PAC', 'allow_decimal' => false]),
        ];

        // GST Tax Rates
        $taxRates = [
            '0' => TaxRate::query()->create(['business_id' => $business->id, 'name' => 'GST 0% (Exempt)', 'rate' => '0.0000', 'is_exempt' => true]),
            '5' => TaxRate::query()->create(['business_id' => $business->id, 'name' => 'GST 5%', 'rate' => '5.0000']),
            '12' => TaxRate::query()->create(['business_id' => $business->id, 'name' => 'GST 12%', 'rate' => '12.0000']),
            '18' => TaxRate::query()->create(['business_id' => $business->id, 'name' => 'GST 18%', 'rate' => '18.0000']),
            '28' => TaxRate::query()->create(['business_id' => $business->id, 'name' => 'GST 28%', 'rate' => '28.0000']),
        ];

        // Categories
        $categories = [
            'beverages' => Category::query()->create(['business_id' => $business->id, 'name' => 'Beverages & Grocery', 'slug' => 'beverages-grocery', 'color' => 'emerald']),
            'electronics' => Category::query()->create(['business_id' => $business->id, 'name' => 'Electronics & Gadgets', 'slug' => 'electronics-gadgets', 'color' => 'indigo']),
            'apparel' => Category::query()->create(['business_id' => $business->id, 'name' => 'Apparel & Bags', 'slug' => 'apparel-bags', 'color' => 'amber']),
            'stationery' => Category::query()->create(['business_id' => $business->id, 'name' => 'Office & Stationery', 'slug' => 'office-stationery', 'color' => 'sky']),
            'care' => Category::query()->create(['business_id' => $business->id, 'name' => 'Personal Care', 'slug' => 'personal-care', 'color' => 'rose']),
        ];

        // Brands
        $brands = [
            'aroma' => Brand::query()->create(['business_id' => $business->id, 'name' => 'AromaCraft']),
            'volt' => Brand::query()->create(['business_id' => $business->id, 'name' => 'VoltEdge']),
            'urban' => Brand::query()->create(['business_id' => $business->id, 'name' => 'UrbanThread']),
            'office' => Brand::query()->create(['business_id' => $business->id, 'name' => 'OfficePrime']),
            'pure' => Brand::query()->create(['business_id' => $business->id, 'name' => 'PureLeaf']),
        ];

        // Customers
        $walkIn = Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Walk-in Customer',
            'phone' => null,
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'is_walk_in' => true,
        ]);

        $b2bGj = Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Patel Tech Distributors',
            'phone' => '9898012345',
            'email' => 'accounts@pateltech.example',
            'gstin' => '24AAACF8123D1Z2',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'address' => 'Ashram Road, Ahmedabad',
        ]);

        $b2bMh = Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Mehta Wholesale Traders',
            'phone' => '9820054321',
            'email' => 'billing@mehtatraders.example',
            'gstin' => '27AABCM9944Q1Z8',
            'state_code' => '27',
            'state_name' => 'Maharashtra',
            'address' => 'Lamington Road, Mumbai',
        ]);

        Customer::query()->create([
            'business_id' => $business->id,
            'name' => 'Ananya Verma',
            'phone' => '9712345678',
            'email' => 'ananya.v@example.test',
            'state_code' => '24',
            'state_name' => 'Gujarat',
            'address' => 'Satellite, Ahmedabad',
        ]);

        // Catalog + Branch Opening Stock
        $catalog = [
            ['name' => 'Filter Coffee Beans 500g', 'sku' => 'BEV-001', 'barcode' => '8901001000011', 'cat' => 'beverages', 'brand' => 'aroma', 'unit' => 'PAC', 'tax' => '5', 'hsn' => '09012110', 'cost' => '260.00', 'price' => '390.00', 'wholesale' => '350.00', 'threshold' => '8', 'amd' => '45', 'mum' => '30'],
            ['name' => 'Assam Masala Chai Tin 250g', 'sku' => 'BEV-002', 'barcode' => '8901001000028', 'cat' => 'beverages', 'brand' => 'pure', 'unit' => 'PAC', 'tax' => '5', 'hsn' => '09024020', 'cost' => '145.00', 'price' => '220.00', 'wholesale' => '195.00', 'threshold' => '10', 'amd' => '62', 'mum' => '24'],
            ['name' => 'Cold-Pressed Almond Milk 1L', 'sku' => 'BEV-003', 'barcode' => '8901001000035', 'cat' => 'beverages', 'brand' => 'pure', 'unit' => 'LTR', 'tax' => '12', 'hsn' => '22029990', 'cost' => '155.00', 'price' => '240.00', 'wholesale' => '215.00', 'threshold' => '10', 'amd' => '6', 'mum' => '18'],
            ['name' => 'Organic Basmati Rice 5kg', 'sku' => 'BEV-004', 'barcode' => '8901001000042', 'cat' => 'beverages', 'brand' => 'pure', 'unit' => 'PAC', 'tax' => '0', 'hsn' => '10063020', 'cost' => '420.00', 'price' => '580.00', 'wholesale' => '540.00', 'threshold' => '8', 'amd' => '28', 'mum' => '15'],
            ['name' => 'Roasted Makhana Sea Salt', 'sku' => 'BEV-005', 'barcode' => '8901001000059', 'cat' => 'beverages', 'brand' => 'aroma', 'unit' => 'PAC', 'tax' => '12', 'hsn' => '20081990', 'cost' => '75.00', 'price' => '120.00', 'wholesale' => '105.00', 'threshold' => '12', 'amd' => '74', 'mum' => '40'],
            ['name' => 'USB-C Fast Charger 33W', 'sku' => 'ELC-001', 'barcode' => '8901001000066', 'cat' => 'electronics', 'brand' => 'volt', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '85044090', 'cost' => '540.00', 'price' => '899.00', 'wholesale' => '780.00', 'threshold' => '6', 'amd' => '34', 'mum' => '22'],
            ['name' => 'Wireless Optical Mouse', 'sku' => 'ELC-002', 'barcode' => '8901001000073', 'cat' => 'electronics', 'brand' => 'volt', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '84716060', 'cost' => '380.00', 'price' => '649.00', 'wholesale' => '560.00', 'threshold' => '8', 'amd' => '27', 'mum' => '19'],
            ['name' => 'TWS Bluetooth Earbuds Pro', 'sku' => 'ELC-003', 'barcode' => '8901001000080', 'cat' => 'electronics', 'brand' => 'volt', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '85183000', 'cost' => '1050.00', 'price' => '1699.00', 'wholesale' => '1499.00', 'threshold' => '5', 'amd' => '18', 'mum' => '12'],
            ['name' => '10000mAh Slim Power Bank', 'sku' => 'ELC-004', 'barcode' => '8901001000097', 'cat' => 'electronics', 'brand' => 'volt', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '85076000', 'cost' => '760.00', 'price' => '1299.00', 'wholesale' => '1120.00', 'threshold' => '6', 'amd' => '4', 'mum' => '14'],
            ['name' => 'Braided USB-C Cable 1.5m', 'sku' => 'ELC-005', 'barcode' => '8901001000103', 'cat' => 'electronics', 'brand' => 'volt', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '85444290', 'cost' => '110.00', 'price' => '249.00', 'wholesale' => '199.00', 'threshold' => '15', 'amd' => '85', 'mum' => '50'],
            ['name' => 'Canvas Laptop Backpack 15"', 'sku' => 'APP-001', 'barcode' => '8901001000110', 'cat' => 'apparel', 'brand' => 'urban', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '42029200', 'cost' => '790.00', 'price' => '1399.00', 'wholesale' => '1190.00', 'threshold' => '5', 'amd' => '16', 'mum' => '10'],
            ['name' => 'Cotton Polo T-Shirt Navy', 'sku' => 'APP-002', 'barcode' => '8901001000127', 'cat' => 'apparel', 'brand' => 'urban', 'unit' => 'PCS', 'tax' => '12', 'hsn' => '61051020', 'cost' => '340.00', 'price' => '599.00', 'wholesale' => '499.00', 'threshold' => '10', 'amd' => '38', 'mum' => '25'],
            ['name' => 'Leather Bi-Fold Wallet', 'sku' => 'APP-003', 'barcode' => '8901001000134', 'cat' => 'apparel', 'brand' => 'urban', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '42023120', 'cost' => '410.00', 'price' => '799.00', 'wholesale' => '650.00', 'threshold' => '6', 'amd' => '0', 'mum' => '8'],
            ['name' => 'A4 Copier Paper 500 Sheets', 'sku' => 'STN-001', 'barcode' => '8901001000141', 'cat' => 'stationery', 'brand' => 'office', 'unit' => 'PAC', 'tax' => '12', 'hsn' => '48025690', 'cost' => '215.00', 'price' => '310.00', 'wholesale' => '285.00', 'threshold' => '15', 'amd' => '95', 'mum' => '60'],
            ['name' => 'Thermal Roll 80mm (Pack of 10)', 'sku' => 'STN-002', 'barcode' => '8901001000158', 'cat' => 'stationery', 'brand' => 'office', 'unit' => 'BOX', 'tax' => '18', 'hsn' => '48119099', 'cost' => '380.00', 'price' => '550.00', 'wholesale' => '490.00', 'threshold' => '8', 'amd' => '5', 'mum' => '12'],
            ['name' => 'Hardcover Ruled Notebook A5', 'sku' => 'STN-003', 'barcode' => '8901001000165', 'cat' => 'stationery', 'brand' => 'office', 'unit' => 'PCS', 'tax' => '12', 'hsn' => '48201090', 'cost' => '90.00', 'price' => '160.00', 'wholesale' => '135.00', 'threshold' => '12', 'amd' => '54', 'mum' => '30'],
            ['name' => 'Herbal Face Wash 150ml', 'sku' => 'PCR-001', 'barcode' => '8901001000172', 'cat' => 'care', 'brand' => 'pure', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '33049990', 'cost' => '125.00', 'price' => '215.00', 'wholesale' => '185.00', 'threshold' => '10', 'amd' => '41', 'mum' => '28'],
            ['name' => 'Neem & Aloe Hand Sanitizer 500ml', 'sku' => 'PCR-002', 'barcode' => '8901001000189', 'cat' => 'care', 'brand' => 'pure', 'unit' => 'PCS', 'tax' => '18', 'hsn' => '38089400', 'cost' => '110.00', 'price' => '195.00', 'wholesale' => '165.00', 'threshold' => '10', 'amd' => '33', 'mum' => '20'],
        ];

        $ledger = app(StockLedgerService::class);
        $variantMap = [];

        foreach ($catalog as $row) {
            $product = Product::query()->create([
                'business_id' => $business->id,
                'category_id' => $categories[$row['cat']]->id,
                'brand_id' => $brands[$row['brand']]->id,
                'unit_id' => $units[$row['unit']]->id,
                'tax_rate_id' => $taxRates[$row['tax']]->id,
                'name' => $row['name'],
                'sku' => $row['sku'],
                'hsn_sac_code' => $row['hsn'],
                'is_service' => false,
                'is_active' => true,
            ]);

            $variant = ProductVariant::query()->create([
                'business_id' => $business->id,
                'product_id' => $product->id,
                'name' => 'Standard',
                'sku' => $row['sku'],
                'barcode' => $row['barcode'],
                'cost_price' => $row['cost'],
                'retail_price' => $row['price'],
                'wholesale_price' => $row['wholesale'],
                'reorder_threshold' => $row['threshold'],
                'is_active' => true,
            ]);

            ProductBarcode::query()->create([
                'business_id' => $business->id,
                'product_variant_id' => $variant->id,
                'barcode' => $row['barcode'],
                'symbology' => 'EAN13',
                'is_primary' => true,
            ]);

            if (bccomp($row['amd'], '0', 4) > 0) {
                $ledger->adjustStock($amdBranch, $variant, $row['amd'], 'opening', $owner, $row['cost'], notes: 'Opening balance');
            } else {
                // Ensure zero-stock row exists so out-of-stock alert shows immediately
                $ledger->adjustStock($amdBranch, $variant, '0.0000', 'opening', $owner, $row['cost'], notes: 'Zero initial stock');
            }

            if (bccomp($row['mum'], '0', 4) > 0) {
                $ledger->adjustStock($mumBranch, $variant, $row['mum'], 'opening', $owner, $row['cost'], notes: 'Opening balance');
            }

            $variantMap[$row['sku']] = $variant;
        }

        // Seed past 6 days of realistic shifts & sales + an open shift today on Ahmedabad
        $shiftService = app(ShiftService::class);
        $saleService = app(FinalizeSaleService::class);
        $taxCalc = app(TaxCalculatorService::class);

        $estimateTotal = function (Branch $branch, Customer $customer, array $items) use ($variantMap, $taxCalc): string {
            $isInterstate = ($customer->state_code ?: $branch->state_code) !== $branch->state_code;
            $sum = '0.00';
            foreach ($items as $item) {
                $variant = $variantMap[$item['sku']];
                $rate = $variant->product->taxRate && ! $variant->product->taxRate->is_exempt
                    ? (string) $variant->product->taxRate->rate
                    : '0.0000';
                $calc = $taxCalc->calculateLine((string) $item['qty'], (string) $variant->retail_price, 'fixed', '0.00', $rate, 'exclusive', $isInterstate);
                $sum = bcadd($sum, $calc['line_total'], 2);
            }

            return $sum;
        };

        $historicalSales = [
            ['days_ago' => 6, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $cashier, 'customer' => $walkIn, 'method' => 'cash', 'items' => [['sku' => 'BEV-001', 'qty' => 2], ['sku' => 'BEV-005', 'qty' => 3]]],
            ['days_ago' => 5, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $cashier, 'customer' => $b2bGj, 'method' => 'upi', 'items' => [['sku' => 'ELC-001', 'qty' => 3], ['sku' => 'ELC-005', 'qty' => 4]]],
            ['days_ago' => 4, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $manager, 'customer' => $b2bMh, 'method' => 'bank_transfer', 'items' => [['sku' => 'STN-001', 'qty' => 10], ['sku' => 'ELC-002', 'qty' => 2]]],
            ['days_ago' => 3, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $cashier, 'customer' => $walkIn, 'method' => 'card', 'items' => [['sku' => 'APP-001', 'qty' => 1], ['sku' => 'APP-002', 'qty' => 2]]],
            ['days_ago' => 2, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $cashier, 'customer' => $walkIn, 'method' => 'upi', 'items' => [['sku' => 'ELC-003', 'qty' => 2], ['sku' => 'PCR-001', 'qty' => 2]]],
            ['days_ago' => 1, 'branch' => $amdBranch, 'register' => $amdRegister, 'user' => $cashier, 'customer' => $b2bGj, 'method' => 'cash', 'items' => [['sku' => 'BEV-002', 'qty' => 4], ['sku' => 'STN-003', 'qty' => 5]]],
            ['days_ago' => 4, 'branch' => $mumBranch, 'register' => $mumRegister, 'user' => $owner, 'customer' => $b2bMh, 'method' => 'card', 'items' => [['sku' => 'ELC-003', 'qty' => 2], ['sku' => 'ELC-004', 'qty' => 1]]],
            ['days_ago' => 1, 'branch' => $mumBranch, 'register' => $mumRegister, 'user' => $owner, 'customer' => $walkIn, 'method' => 'upi', 'items' => [['sku' => 'APP-002', 'qty' => 3], ['sku' => 'BEV-001', 'qty' => 2]]],
        ];

        // Create and close a historical shift per branch for past sales
        foreach ([$amdBranch, $mumBranch] as $b) {
            $reg = $b->id === $amdBranch->id ? $amdRegister : $mumRegister;
            $actor = $b->id === $amdBranch->id ? $cashier : $owner;
            $histShift = $shiftService->openShift($b, $reg, $actor, '2000.00', 'Previous day register');

            foreach ($historicalSales as $entry) {
                if ($entry['branch']->id !== $b->id) {
                    continue;
                }

                $lineItems = array_map(fn (array $i): array => [
                    'product_variant_id' => $variantMap[$i['sku']]->id,
                    'quantity' => $i['qty'],
                    'discount_type' => 'fixed',
                    'discount_value' => 0,
                ], $entry['items']);

                $exactTotal = $estimateTotal($b, $entry['customer'], $entry['items']);

                $tempSale = $saleService->finalize($b, $entry['user'], [
                    'idempotency_key' => (string) Str::uuid(),
                    'customer_id' => $entry['customer']->id,
                    'tax_mode' => 'exclusive',
                    'items' => $lineItems,
                    'payments' => [
                        ['method' => $entry['method'], 'amount' => $exactTotal, 'reference_code' => $entry['method'] === 'cash' ? null : 'REF-'.strtoupper(Str::random(6))],
                    ],
                ]);

                $backdated = now('UTC')->subDays($entry['days_ago'])->setHour(11);
                $tempSale->update(['sold_at' => $backdated]);
                $tempSale->payments()->update(['paid_at' => $backdated]);
            }

            $expected = $shiftService->expectedCashForShift($histShift);
            $shiftService->closeShift($histShift, $actor, $expected, 'Reconciled demo shift');
            Shift::query()->whereKey($histShift->id)->update([
                'opened_at' => now('UTC')->subDays(6),
                'closed_at' => now('UTC')->subDay(),
            ]);
        }

        // Open an active shift today for Ahmedabad Main Store & record 2 today sales + 1 held cart
        $shiftService->openShift($amdBranch, $amdRegister, $cashier, '2500.00', 'Morning counter float');

        $todayItems1 = [['sku' => 'BEV-001', 'qty' => 1], ['sku' => 'ELC-005', 'qty' => 2]];
        $todaySale1 = $saleService->finalize($amdBranch, $cashier, [
            'idempotency_key' => (string) Str::uuid(),
            'customer_id' => $walkIn->id,
            'tax_mode' => 'exclusive',
            'items' => array_map(fn (array $i): array => ['product_variant_id' => $variantMap[$i['sku']]->id, 'quantity' => $i['qty']], $todayItems1),
            'payments' => [
                ['method' => 'cash', 'amount' => '1000.00'],
            ],
        ]);
        $todaySale1->update(['sold_at' => now('UTC')->subHours(2)]);

        $todayItems2 = [['sku' => 'ELC-002', 'qty' => 2], ['sku' => 'STN-001', 'qty' => 3]];
        $todayTotal2 = $estimateTotal($amdBranch, $b2bGj, $todayItems2);
        $todaySale2 = $saleService->finalize($amdBranch, $cashier, [
            'idempotency_key' => (string) Str::uuid(),
            'customer_id' => $b2bGj->id,
            'tax_mode' => 'exclusive',
            'items' => array_map(fn (array $i): array => ['product_variant_id' => $variantMap[$i['sku']]->id, 'quantity' => $i['qty']], $todayItems2),
            'payments' => [
                ['method' => 'upi', 'amount' => $todayTotal2, 'reference_code' => 'UPI-40928172'],
            ],
        ]);
        $todaySale2->update(['sold_at' => now('UTC')->subHour()]);

        // One held cart on Ahmedabad store so evaluators can test Resume Held Cart immediately
        $saleService->holdCart($amdBranch, $cashier, [
            'customer_id' => $b2bMh->id,
            'tax_mode' => 'exclusive',
            'notes' => 'Customer stepping out for GSTIN confirmation',
            'items' => [
                ['product_variant_id' => $variantMap['ELC-003']->id, 'quantity' => 1],
                ['product_variant_id' => $variantMap['APP-001']->id, 'quantity' => 1],
            ],
        ]);

        Setting::query()->create([
            'business_id' => $business->id,
            'scope_key' => 'business',
            'key' => 'receipt_footer',
            'value' => ['text' => 'Thank you for shopping with Shree Ganesh Retail Mart! Goods once sold will be exchanged per store policy within 7 days with original invoice.'],
        ]);
    }
}
