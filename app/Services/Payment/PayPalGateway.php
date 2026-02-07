<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;

class PayPalGateway implements PaymentGatewayInterface
{
    private array $config = [];

    public function getName(): string
    {
        return 'PayPal';
    }

    public function getKey(): string
    {
        return 'paypal';
    }

    public function process(Order $order, array $payload): array
    {
        $simulatedSuccess = $this->config['simulate_success'] ?? true;
        $status = $simulatedSuccess ? 'successful' : 'failed';
        return [
            'status' => $status,
            'transaction_id' => 'paypal_' . uniqid(),
            'gateway' => $this->getKey(),
        ];
    }

    public function setConfig(array $config): void
    {
        $this->config = array_merge(
            [
                'client_id' => config('services.paypal.client_id'),
                'secret' => config('services.paypal.secret'),
            ],
            $config
        );
    }
}
