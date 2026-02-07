<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->unique()->safeEmail(),
            'customer_phone' => fake()->optional()->phoneNumber(),
            'shipping_address' => fake()->optional()->address(),
            'total' => fake()->randomFloat(2, 10, 500),
            'status' => Order::STATUS_PENDING,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Order::STATUS_CONFIRMED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => Order::STATUS_CANCELLED]);
    }
}
