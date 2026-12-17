<?php

namespace Tests\Feature;

use App\Services\Inventory\StockLedgerService;
use App\Services\Payments\ShiftService;
use App\Services\Sales\FinalizeSaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsPrototypeFixtures;
use Tests\TestCase;

class SecurityAndBranchIsolationTest extends TestCase
{
    use BuildsPrototypeFixtures;
    use RefreshDatabase;

    public function test_guests_are_redirected_from_protected_routes(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/pos')->assertRedirect('/login');
        $this->get('/products')->assertRedirect('/login');
        $this->get('/inventory')->assertRedirect('/login');
        $this->get('/sales')->assertRedirect('/login');
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/exports/products')->assertRedirect('/login');
    }

    public function test_rbac_denies_unauthorized_roles(): void
    {
        $fx = $this->bootstrapStore();

        // Cashier cannot view reports, inventory, or export CSV
        $this->actingAs($fx['cashier'])
            ->get('/reports')
            ->assertForbidden();

        $this->actingAs($fx['cashier'])
            ->get('/inventory')
            ->assertForbidden();

        $this->actingAs($fx['cashier'])
            ->get('/exports/products')
            ->assertForbidden();

        // Accountant cannot use POS terminal
        $this->actingAs($fx['accountant'])
            ->get('/pos')
            ->assertForbidden();
    }

    public function test_cross_branch_idor_and_branch_switching_are_blocked(): void
    {
        $fx = $this->bootstrapStore();

        // Create a sale in Branch 2 as Owner
        $reg2 = $fx['branch2']->registers()->create([
            'business_id' => $fx['business']->id,
            'name' => 'Counter B2',
            'code' => 'R2',
            'is_active' => true,
        ]);
        app(StockLedgerService::class)->adjustStock($fx['branch2'], $fx['variant'], '10.0000', 'opening', $fx['owner'], '100.00');
        app(ShiftService::class)->openShift($fx['branch2'], $reg2, $fx['owner'], '500.00');

        $branch2Sale = app(FinalizeSaleService::class)->finalize($fx['branch2'], $fx['owner'], [
            'idempotency_key' => 'b2-sale-1',
            'items' => [['product_variant_id' => $fx['variant']->id, 'quantity' => 1]],
            'payments' => [['method' => 'cash', 'amount' => '236.00']],
        ]);

        // Manager assigned ONLY to Branch 1 must receive 403 trying to switch to Branch 2 or "all"
        $this->actingAs($fx['manager'])
            ->post('/branch/switch', ['branch_scope' => (string) $fx['branch2']->id])
            ->assertForbidden();

        $this->actingAs($fx['manager'])
            ->post('/branch/switch', ['branch_scope' => 'all'])
            ->assertForbidden();

        // Manager must receive 403 trying to view/print/PDF Branch 2's sale
        $this->actingAs($fx['manager'])
            ->get("/sales/{$branch2Sale->id}")
            ->assertForbidden();

        $this->actingAs($fx['manager'])
            ->get("/sales/{$branch2Sale->id}/print/80mm")
            ->assertForbidden();

        $this->actingAs($fx['manager'])
            ->get("/sales/{$branch2Sale->id}/pdf")
            ->assertForbidden();

        // Owner CAN switch to Branch 2 and view the invoice
        $this->actingAs($fx['owner'])
            ->post('/branch/switch', ['branch_scope' => (string) $fx['branch2']->id])
            ->assertRedirect();

        $this->actingAs($fx['owner'])
            ->get("/sales/{$branch2Sale->id}")
            ->assertOk();
    }

    public function test_csv_export_escapes_formula_payloads(): void
    {
        $fx = $this->bootstrapStore();
        $fx['product']->update(['name' => '=HYPERLINK("http://evil.example","Click")']);

        $response = $this->actingAs($fx['owner'])->get('/exports/products');
        $response->assertOk();

        $content = $response->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $content);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $fx = $this->bootstrapStore();
        $fx['cashier']->update(['is_active' => false]);

        $this->post('/login', [
            'email' => $fx['cashier']->email,
            'password' => 'Secret@123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
