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
        public function test_user_cannot_delete_another_users_invoice(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = $this->makeInvoice($owner);

        $this->actingAs($intruder)->delete(route('invoices.destroy', $invoice))->assertNotFound();
        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_owner_can_delete_own_invoice(): void
    {
        $user = User::factory()->create();
        $invoice = $this->makeInvoice($user);

        $this->actingAs($user)->delete(route('invoices.destroy', $invoice))
            ->assertRedirect(route('invoices.index'));
        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_store_accepts_many_items(): void
    {
        $user = User::factory()->create();
        $items = [];
        for ($i = 0; $i < 5; $i++) {
            $items[] = ['description' => "Item $i", 'qty' => 1, 'price' => 10];
        }

        $this->actingAs($user)->post(route('invoices.store'), [
            'seller_name' => 'Seller Co',
            'vat_number' => '300000000000003',
            'items' => $items,
        ])->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertCount(5, $invoice->items);
        $this->assertEquals(57.50, (float) $invoice->total);
    }
        public function test_new_invoice_is_unpaid_and_owner_can_mark_it_paid(): void
    {
        $user = User::factory()->create();
        $invoice = $this->makeInvoice($user);

        $this->assertSame('unpaid', $invoice->fresh()->status);

        $this->actingAs($user)->post(route('invoices.paid', $invoice))->assertRedirect();

        $this->assertSame('paid', $invoice->fresh()->status);
        $this->assertNotNull($invoice->fresh()->paid_at);
    }

    public function test_user_cannot_mark_another_users_invoice_paid(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $invoice = $this->makeInvoice($owner);

        $this->actingAs($intruder)->post(route('invoices.paid', $invoice))->assertNotFound();

        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_status_filter_only_shows_matching_invoices(): void
    {
        $user = User::factory()->create();
        $this->makeInvoice($user, 'UnpaidBuyer');
        $paid = $this->makeInvoice($user, 'PaidBuyer');
        $paid->update(['status' => 'paid', 'paid_at' => now()]);

        $this->actingAs($user)->get('/invoices?status=paid')
            ->assertSee('PaidBuyer')
            ->assertDontSee('UnpaidBuyer');
    }

    public function test_csv_export_contains_only_own_invoices_and_needs_login(): void
    {
        $this->get(route('invoices.export'))->assertRedirect('/login');

        $me = User::factory()->create();
        $other = User::factory()->create();
        $mine = $this->makeInvoice($me, 'MyBuyer');
        $this->makeInvoice($other, 'OtherBuyer');

        $response = $this->actingAs($me)->get(route('invoices.export'));
        $response->assertOk()->assertDownload();

        $csv = $response->streamedContent();
        $this->assertStringContainsString('MyBuyer', $csv);
        $this->assertStringNotContainsString('OtherBuyer', $csv);
    }

    public function test_csv_export_neutralises_formula_injection(): void
    {
        $user = User::factory()->create();
        $this->makeInvoice($user, '=HYPERLINK("http://evil.example")');

        $csv = $this->actingAs($user)->get(route('invoices.export'))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}