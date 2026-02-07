<?php

namespace Tests\Unit;

use App\Services\Payment\CreditCardGateway;
use App\Services\Payment\PaymentGatewayFactory;
use App\Services\Payment\PayPalGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PaymentGatewayFactoryTest extends TestCase
{
    use RefreshDatabase;

    private PaymentGatewayFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = app(PaymentGatewayFactory::class);
    }

    public function test_returns_credit_card_gateway(): void
    {
        $gateway = $this->factory->get('credit_card');
        $this->assertInstanceOf(CreditCardGateway::class, $gateway);
        $this->assertSame('credit_card', $gateway->getKey());
    }

    public function test_returns_paypal_gateway(): void
    {
        $gateway = $this->factory->get('paypal');
        $this->assertInstanceOf(PayPalGateway::class, $gateway);
        $this->assertSame('paypal', $gateway->getKey());
    }

    public function test_throws_for_unknown_gateway(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Payment gateway [stripe] is not registered');
        $this->factory->get('stripe');
    }

    public function test_has_returns_true_for_registered_gateway(): void
    {
        $this->assertTrue($this->factory->has('credit_card'));
        $this->assertTrue($this->factory->has('paypal'));
    }

    public function test_has_returns_false_for_unregistered_gateway(): void
    {
        $this->assertFalse($this->factory->has('stripe'));
    }

    public function test_get_registered_keys_returns_all_keys(): void
    {
        $keys = $this->factory->getRegisteredKeys();
        $this->assertContains('credit_card', $keys);
        $this->assertContains('paypal', $keys);
    }
}
