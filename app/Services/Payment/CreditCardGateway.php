<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Order;

class CreditCardGateway implements PaymentGatewayInterface
{
    private array $config = [];

    public function getName(): string
    {
        return 'Credit Card';
    }

    public function getKey(): string
    {
        return 'credit_card';
    }

    public function process(Order $order, array $payload): array
    {
        $simulatedSuccess = $this->config['simulate_success'] ?? true;
        $status = $simulatedSuccess ? 'successful' : 'failed';
        return [
            'status' => $status,
            'transaction_id' => 'cc_' . uniqid(),
            'gateway' => $this->getKey(),
        ];
    }

    public function setConfig(array $config): void
    {
        $this->config = array_merge(
            ['api_key' => config('services.credit_card.api_key')],
            $config
        );
    }
}
