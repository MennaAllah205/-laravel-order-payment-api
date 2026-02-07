<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = auth('api')->login($this->user);
    }

    public function test_create_order_calculates_total(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', [
                'customer_name' => 'John Doe',
                'customer_email' => 'john@example.com',
                'customer_phone' => '1234567890',
                'items' => [
                    ['product_name' => 'Product A', 'quantity' => 2, 'price' => 10.50],
                    ['product_name' => 'Product B', 'quantity' => 1, 'price' => 25.00],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('customer_name', 'John Doe')
            ->assertJsonPath('status', 'pending')
            ->assertJsonCount(2, 'items');
        $this->assertEquals(46, (float) $response->json('total'));

        $this->assertDatabaseHas('orders', ['customer_email' => 'john@example.com']);
    }

    public function test_create_order_requires_at_least_one_item(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/orders', [
                'customer_name' => 'John',
                'customer_email' => 'john@example.com',
                'items' => [],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['items']);
    }

    public function test_index_returns_paginated_orders(): void
    {
        Order::factory()->count(3)->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'current_page', 'per_page', 'total']);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_index_can_filter_by_status(): void
    {
        Order::factory()->create(['user_id' => $this->user->id, 'status' => 'pending']);
        Order::factory()->create(['user_id' => $this->user->id, 'status' => 'confirmed']);
        Order::factory()->create(['user_id' => $this->user->id, 'status' => 'confirmed']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders?status=confirmed');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_show_returns_order_with_items(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        OrderItem::factory()->count(2)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders/' . $order->id);

        $response->assertStatus(200)
            ->assertJsonPath('id', $order->id)
            ->assertJsonCount(2, 'items');
    }

    public function test_show_denies_access_to_other_user_order(): void
    {
        $otherUser = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/orders/' . $order->id);

        $response->assertStatus(403);
    }

    public function test_update_order_modifies_details(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id, 'status' => 'pending']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->putJson('/api/orders/' . $order->id, [
                'customer_name' => 'Updated Name',
                'status' => 'confirmed',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('customer_name', 'Updated Name')
            ->assertJsonPath('status', 'confirmed');
    }

    public function test_delete_order_succeeds_when_no_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/orders/' . $order->id);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_delete_order_fails_when_has_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->deleteJson('/api/orders/' . $order->id);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Cannot delete order that has associated payments.']);
    }
}
