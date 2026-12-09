<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function invoiceData(array $extra = []): array
    {
        return array_merge([
            'seller_name' => 'Seller Co',
            'vat_number' => '300000000000003',
            'items' => [['description' => 'Item', 'qty' => 1, 'price' => 100]],
        ], $extra);
    }

    public function test_guest_cannot_see_customers(): void
    {
        $this->get('/customers')->assertRedirect('/login');
    }

    public function test_user_can_create_a_customer(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Al Noor Trading',
            'vat_number' => '300000000000003',
        ])->assertRedirect(route('customers.index'));

        $this->assertSame($user->id, $user->customers()->firstOrFail()->user_id);
    }

    public function test_customer_vat_must_be_15_digits(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('customers.store'), [
            'name' => 'Bad VAT',
            'vat_number' => '123',
        ])->assertSessionHasErrors('vat_number');
    }

    public function test_user_cannot_edit_or_delete_another_users_customer(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $customer = $owner->customers()->create(['name' => 'Private Customer']);

        $this->actingAs($intruder)->get(route('customers.edit', $customer))->assertNotFound();
        $this->actingAs($intruder)->put(route('customers.update', $customer), ['name' => 'Hacked'])->assertNotFound();
        $this->actingAs($intruder)->delete(route('customers.destroy', $customer))->assertNotFound();

        $this->assertSame('Private Customer', $customer->fresh()->name);
    }

    public function test_list_only_shows_own_customers(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $me->customers()->create(['name' => 'MyCustomerName']);
        $other->customers()->create(['name' => 'OtherCustomerName']);

        $this->actingAs($me)->get('/customers')
            ->assertSee('MyCustomerName')
            ->assertDontSee('OtherCustomerName');
    }

    public function test_invoice_keeps_a_snapshot_of_the_customer(): void
    {
        $user = User::factory()->create();
        $customer = $user->customers()->create(['name' => 'Old Name', 'vat_number' => '300000000000003']);

        $this->actingAs($user)->post(route('invoices.store'), $this->invoiceData(['customer_id' => $customer->id]))
            ->assertRedirect();

        $customer->update(['name' => 'New Name']);
        $invoice = Invoice::firstOrFail();

        $this->assertSame('Old Name', $invoice->buyer_name);
        $this->assertSame('300000000000003', $invoice->buyer_vat);

        $customer->delete();

        $this->assertNull($invoice->fresh()->customer_id);
        $this->assertSame('Old Name', $invoice->fresh()->buyer_name);
    }

    public function test_cannot_use_another_users_customer_on_an_invoice(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $theirs = $other->customers()->create(['name' => 'Not Mine']);

        $this->actingAs($me)->post(route('invoices.store'), $this->invoiceData(['customer_id' => $theirs->id]))
            ->assertSessionHasErrors('customer_id');

        $this->assertDatabaseCount('invoices', 0);
    }
}