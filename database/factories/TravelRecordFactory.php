<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\TravelRecord;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TravelRecord>
 */
class TravelRecordFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $departure = CarbonImmutable::instance(fake()->dateTimeBetween('-2 months', '+2 months'))->startOfDay();

        return [
            'employee_id' => Employee::factory(),
            'travel_order_number' => fake()->unique()->numerify('2026-###'),
            'position' => fake()->jobTitle(),
            'destination' => fake()->city(),
            'purpose' => fake()->sentence(),
            'departure_date' => $departure->toDateString(),
            'return_date' => $departure->addDays(fake()->numberBetween(0, 4))->toDateString(),
            'is_cancelled' => false,
            'remarks' => null,
            'liquidation_submitted' => false,
            'liquidation_submitted_on' => null,
        ];
    }

    /**
     * A travel running from $departure to $return (inclusive).
     */
    public function between(string $departure, string $return): static
    {
        return $this->state(['departure_date' => $departure, 'return_date' => $return]);
    }

    public function cancelled(): static
    {
        return $this->state(['is_cancelled' => true]);
    }
}
