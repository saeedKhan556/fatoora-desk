<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeInvoice(User $user, string $buyer = 'Buyer Co'): Invoice
    {
        return $user->invoices()->create([
            'seller_name' => 'Seller Co',
            'vat_number' => '300000000000003',
            'buyer_name' => $buyer,
            'items' => [['description' => 'Item', 'qty' => 1, 'price' => 100]],
            'subtotal' => 100,
            'vat_amount' => 15,
            'total' => 115,
            'issued_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/invoices')->assertRedirect('/login');
    }

    public function test_owner_can_view_own_invoice(): void
    {
        $user = User::factory()->create();
        $invoice = $this->makeInvoice($user);

        $this->actingAs($user)->get(route('invoices.show', $invoice))->assertOk();
    }

    public function test_user_cannot_view_another_users_invoice(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = $this->makeInvoice($owner);

        $this->actingAs($intruder)->get(route('invoices.show', $invoice))->assertNotFound();
    }

    public function test_list_only_shows_own_invoices(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->makeInvoice($me, 'MyBuyerName');
        $this->makeInvoice($other, 'OtherBuyerName');

        $this->actingAs($me)->get('/invoices')
            ->assertOk()
            ->assertSee('MyBuyerName')
            ->assertDontSee('OtherBuyerName');
    }

    public function test_store_calculates_15_percent_vat_and_sets_owner(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('invoices.store'), [
            'seller_name' => 'Seller Co',
            'vat_number' => '300000000000003',
            'buyer_name' => 'Buyer Co',
            'items' => [['description' => 'Printer', 'qty' => 1, 'price' => 100]],
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();

        $this->assertSame($user->id, $invoice->user_id);
        $this->assertEquals(100.00, (float) $invoice->subtotal);
        $this->assertEquals(15.00, (float) $invoice->vat_amount);
        $this->assertEquals(115.00, (float) $invoice->total);
    }

    public function test_store_rejects_bad_vat_number(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('invoices.store'), [
            'seller_name' => 'Seller Co',
            'vat_number' => '123',
            'items' => [['description' => 'Printer', 'qty' => 1, 'price' => 100]],
        ])->assertSessionHasErrors('vat_number');

        $this->assertDatabaseCount('invoices', 0);
    }
}