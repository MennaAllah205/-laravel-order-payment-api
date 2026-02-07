<?php

namespace App\Contracts;

use App\Models\Order;

interface PaymentGatewayInterface
{
    public function getName(): string;

    public function getKey(): string;

    public function process(Order $order, array $payload): array;

    public function setConfig(array $config): void;
}
