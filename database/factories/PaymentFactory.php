<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'payment_id' => 'pay_' . fake()->unique()->uuid(),
            'payment_method' => fake()->randomElement(['credit_card', 'paypal']),
            'status' => Payment::STATUS_SUCCESSFUL,
            'amount' => fake()->randomFloat(2, 10, 500),
            'gateway_response' => null,
        ];
    }
}
