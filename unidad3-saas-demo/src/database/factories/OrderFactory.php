<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_name' => fake()->name(),
            'quantity' => fake()->numberBetween(1, 20),
            'total' => fake()->randomFloat(2, 10, 1000),
            'status' => Order::STATUS_PENDING,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => Order::STATUS_PENDING]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => Order::STATUS_CONFIRMED]);
    }

    public function shipped(): static
    {
        return $this->state(fn () => ['status' => Order::STATUS_SHIPPED]);
    }

    public function delivered(): static
    {
        return $this->state(fn () => ['status' => Order::STATUS_DELIVERED]);
    }
}
