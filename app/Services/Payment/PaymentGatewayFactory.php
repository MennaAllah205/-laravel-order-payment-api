<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\PaymentGatewayConfig;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    private array $gateways = [];

    public function __construct()
    {
        $this->registerDefaultGateways();
    }

    private function registerDefaultGateways(): void
    {
        $this->register('credit_card', new CreditCardGateway());
        $this->register('paypal', new PayPalGateway());
    }

    public function register(string $key, PaymentGatewayInterface $gateway): void
    {
        $this->gateways[$key] = $gateway;
    }

    public function get(string $key): PaymentGatewayInterface
    {
        if (!isset($this->gateways[$key])) {
            throw new InvalidArgumentException("Payment gateway [{$key}] is not registered.");
        }

        $gateway = $this->gateways[$key];
        $config = PaymentGatewayConfig::where('gateway_key', $key)->first();
        if ($config && $config->config) {
            $gateway->setConfig($config->config);
        } else {
            $gateway->setConfig([]);
        }

        return $gateway;
    }

    public function getRegisteredKeys(): array
    {
        return array_keys($this->gateways);
    }

    public function has(string $key): bool
    {
        return isset($this->gateways[$key]);
    }
}
