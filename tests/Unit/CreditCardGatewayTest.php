<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\Payment\CreditCardGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreditCardGatewayTest extends TestCase
{
    use RefreshDatabase;

    private CreditCardGateway $gateway;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = new CreditCardGateway();
    }

    public function test_get_name_returns_credit_card(): void
    {
        $this->assertSame('Credit Card', $this->gateway->getName());
    }

    public function test_get_key_returns_credit_card(): void
    {
        $this->assertSame('credit_card', $this->gateway->getKey());
    }

    public function test_process_returns_successful_by_default(): void
    {
        $order = $this->createOrder();
        $this->gateway->setConfig([]);
        $result = $this->gateway->process($order, []);
        $this->assertSame('successful', $result['status']);
        $this->assertArrayHasKey('transaction_id', $result);
        $this->assertStringStartsWith('cc_', $result['transaction_id']);
        $this->assertSame('credit_card', $result['gateway']);
    }

    public function test_process_returns_failed_when_simulate_success_false(): void
    {
        $order = $this->createOrder();
        $this->gateway->setConfig(['simulate_success' => false]);
        $result = $this->gateway->process($order, []);
        $this->assertSame('failed', $result['status']);
    }

    private function createOrder(): Order
    {
        $user = User::factory()->create();
        $order = Order::create([
            'user_id' => $user->id,
            'customer_name' => 'Test Customer',
            'customer_email' => 'test@example.com',
            'total' => 100.00,
            'status' => Order::STATUS_CONFIRMED,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Product',
            'quantity' => 1,
            'price' => 100,
            'subtotal' => 100,
        ]);
        return $order;
    }
}
