<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreviousOrderCopyTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $name): int
    {
        return DB::table('customers')->insertGetId([
            'code' => 'CUS-' . strtoupper(substr(md5($name), 0, 8)), 'name' => $name,
            'active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function order(int $customerId, string $number, string $status = 'Pending'): int
    {
        $id = DB::table('orders')->insertGetId([
            'number' => $number, 'customer_id' => $customerId, 'ordered_at' => now(),
            'status' => $status, 'delivery_status' => 'Pending', 'total' => '250.00',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('order_items')->insert([
            'order_id' => $id, 'product_type' => 'Custom carton', 'paper_grade' => 'Kraft',
            'paper_type' => 'Corrugated', 'length' => 12, 'width' => 10, 'height' => 8,
            'unit' => 'cm', 'quantity' => 5, 'unit_price' => '50.00', 'line_total' => '250.00',
            'notes' => 'Fragile', 'created_at' => now(), 'updated_at' => now(),
        ]);
        return $id;
    }

    public function test_previous_order_copy_is_customer_scoped_excludes_cancelled_and_returns_unpriced_item_details(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Manager']));
        $customer = $this->customer('Copy Customer');
        $otherCustomer = $this->customer('Other Customer');
        $source = $this->order($customer, 'ORD-SOURCE');
        $cancelled = $this->order($customer, 'ORD-CANCELLED', 'Cancelled');
        $other = $this->order($otherCustomer, 'ORD-OTHER');

        $this->getJson('/orders/previous?customer_id=' . $customer)
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.number', 'ORD-SOURCE');
        $this->getJson('/orders/previous?customer_id=' . $otherCustomer)
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.number', 'ORD-OTHER');

        $this->getJson('/orders/' . $source . '/previous-items?customer_id=' . $otherCustomer)->assertNotFound();
        $this->getJson('/orders/' . $cancelled . '/previous-items?customer_id=' . $customer)->assertNotFound();

        $this->getJson('/orders/' . $source . '/previous-items?customer_id=' . $customer)
            ->assertOk()->assertJsonCount(1)->assertJsonPath('0.product_type', 'Custom carton')
            ->assertJsonPath('0.paper_grade', 'Kraft')->assertJsonPath('0.paper_type', 'Corrugated')
            ->assertJsonPath('0.quantity', 5)->assertJsonMissingPath('0.unit_price');

        $this->assertDatabaseHas('orders', ['id' => $source, 'number' => 'ORD-SOURCE', 'total' => '250.00']);
        $this->assertDatabaseHas('order_items', ['order_id' => $source, 'quantity' => 5, 'unit_price' => '50.00']);
    }

    public function test_copy_endpoints_require_an_order_creation_role_and_empty_customer_has_no_previous_orders(): void
    {
        $customer = $this->customer('No History');
        $this->actingAs(User::factory()->create(['role' => 'Operational Staff']))
            ->getJson('/orders/previous?customer_id=' . $customer)->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'Manager']))
            ->getJson('/orders/previous?customer_id=' . $customer)->assertOk()->assertExactJson([]);
    }

    public function test_copy_payload_can_be_saved_as_a_fresh_order_without_changing_source_transactions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Administrator / Owner']));
        $customer = $this->customer('New Order Customer');
        $source = $this->order($customer, 'ORD-ORIGINAL');
        $sourceStatusHistoryCount = DB::table('order_status_histories')->where('order_id', $source)->count();

        $this->post('/orders', [
            'customer_id' => $customer,
            'items' => [[
                'product_type' => 'Custom carton', 'paper_grade' => 'Kraft', 'paper_type' => 'Corrugated',
                'length' => 12, 'width' => 10, 'height' => 8, 'unit' => 'cm', 'quantity' => 3,
                'unit_price' => '60.00', 'notes' => 'Fragile',
            ]],
        ])->assertRedirect('/?page_name=order&id=2');

        $newOrder = DB::table('orders')->where('id', 2)->firstOrFail();
        $this->assertSame($customer, (int) $newOrder->customer_id);
        $this->assertSame(0, bccomp('180.00', (string) $newOrder->total, 2));
        $this->assertNotSame('ORD-ORIGINAL', $newOrder->number);
        $this->assertDatabaseHas('order_items', ['order_id' => 2, 'quantity' => 3, 'unit_price' => '60.00', 'paper_grade' => 'Kraft', 'paper_type' => 'Corrugated']);
        $this->assertDatabaseHas('orders', ['id' => $source, 'number' => 'ORD-ORIGINAL', 'total' => '250.00']);
        $this->assertDatabaseHas('order_items', ['order_id' => $source, 'quantity' => 5, 'unit_price' => '50.00']);
        $this->assertSame($sourceStatusHistoryCount, DB::table('order_status_histories')->where('order_id', $source)->count());
        $this->assertSame(0, DB::table('customer_payments')->count());
    }
}
