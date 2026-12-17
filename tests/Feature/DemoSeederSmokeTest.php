<?php

namespace Tests\Feature;

use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\User;
use Database\Seeders\DemoRetailSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_populates_realistic_multi_branch_data_and_all_screens_render(): void
    {
        $this->seed(DemoRetailSeeder::class);

        $owner = User::query()->where('email', 'owner@retailnexa.demo')->firstOrFail();

        $this->assertGreaterThanOrEqual(18, ProductVariant::query()->count());
        $this->assertGreaterThanOrEqual(10, Sale::query()->where('status', 'completed')->count());
        $this->assertGreaterThanOrEqual(1, Sale::query()->where('status', 'held')->count());

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Store Performance Overview');
        $this->actingAs($owner)->get('/pos')->assertOk()->assertSee('Complete Sale');
        $this->actingAs($owner)->get('/products')->assertOk()->assertSee('Neem & Aloe Hand Sanitizer 500ml');
        $this->actingAs($owner)->get('/products?page=2')->assertOk()->assertSee('Filter Coffee Beans 500g');
        $this->actingAs($owner)->get('/inventory')->assertOk()->assertSee('Inventory & Auditable Stock Ledger');
        $this->actingAs($owner)->get('/sales')->assertOk()->assertSee('RNX-AMD-');
        $this->actingAs($owner)->get('/reports')->assertOk()->assertSee('Operational Reports & Exports');
    }
}
