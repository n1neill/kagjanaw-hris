<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\LoyaltyAward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyAward>
 */
class LoyaltyAwardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'award_year' => (int) now()->year,
            'milestone_years' => 10,
            'position' => fake()->jobTitle(),
            'amount' => '10000.00',
            'awarded_on' => null,
            'remarks' => null,
        ];
    }

    /**
     * An award for the given milestone, with the CSC amount for it.
     */
    public function milestone(int $years): static
    {
        return $this->state([
            'milestone_years' => $years,
            'amount' => $years === 10 ? '10000.00' : '5000.00',
        ]);
    }
}
