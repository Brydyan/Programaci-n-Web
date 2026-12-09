<?php

namespace Database\Factories;

use App\Models\Reservation;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'customer_name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('+51 9## ### ###'),
            'date' => now()->addDays(fake()->numberBetween(1, 30))->toDateString(),
            'time' => fake()->randomElement(['09:00', '10:00', '11:00', '14:00', '15:00', '16:00']),
            'duration' => 60,
            'quantity' => fake()->numberBetween(1, 5),
            'status' => Reservation::STATUS_DRAFT,
            'notes' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => ['status' => Reservation::STATUS_DRAFT]);
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => Reservation::STATUS_CONFIRMED]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => Reservation::STATUS_COMPLETED]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => ['status' => Reservation::STATUS_CANCELLED]);
    }
}
