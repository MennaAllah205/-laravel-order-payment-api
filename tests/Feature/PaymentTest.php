<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentTest extends TestCase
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

    public function test_process_payment_for_confirmed_order_succeeds(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_CONFIRMED,
            'total' => 100,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_id' => 'pay_' . uniqid(),
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('order_id', $order->id)
            ->assertJsonPath('payment_method', 'credit_card')
            ->assertJsonStructure(['gateway_response' => ['status', 'transaction_id', 'gateway']]);
        $this->assertEquals(100, (float) $response->json('amount'));

        $this->assertDatabaseHas('payments', ['order_id' => $order->id]);
    }

    public function test_process_payment_fails_for_pending_order(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_PENDING,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_id' => 'pay_' . uniqid(),
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(422)
            ->assertJson(['message' => 'Payments can only be processed for orders in confirmed status.']);
    }

    public function test_process_payment_fails_for_invalid_payment_method(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_id' => 'pay_' . uniqid(),
                'payment_method' => 'unknown_gateway',
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Invalid payment method.'])
            ->assertJsonStructure(['available_methods']);
    }

    public function test_process_payment_validates_unique_payment_id(): void
    {
        $order = Order::factory()->create([
            'user_id' => $this->user->id,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        $existingPaymentId = 'pay_existing_123';
        Payment::factory()->create(['order_id' => $order->id, 'payment_id' => $existingPaymentId]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/payments', [
                'order_id' => $order->id,
                'payment_id' => $existingPaymentId,
                'payment_method' => 'credit_card',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['payment_id']);
    }

    public function test_index_returns_paginated_payments(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->count(2)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/payments');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'current_page']);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_by_order_returns_payments_for_order(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        Payment::factory()->count(2)->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/payments/order/' . $order->id);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_show_returns_payment_details(): void
    {
        $order = Order::factory()->create(['user_id' => $this->user->id]);
        $payment = Payment::factory()->create(['order_id' => $order->id]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/payments/' . $payment->id);

        $response->assertStatus(200)
            ->assertJsonPath('id', $payment->id)
            ->assertJsonPath('order_id', $order->id);
    }
}
