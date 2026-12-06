<?php

namespace Database\Factories;

use App\Enums\DtrRequestStatus;
use App\Models\DtrRequest;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A pending request to fill in a missed afternoon departure. For the full
 * workflow (DTR correction, notifications) use DtrRequestService instead.
 *
 * @extends Factory<DtrRequest>
 */
class DtrRequestFactory extends Factory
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
            'work_date' => CarbonImmutable::yesterday()->toDateString(),
            'am_in' => '07:55',
            'am_out' => '12:01',
            'pm_in' => '12:55',
            'pm_out' => '17:00',
            'reason' => 'Delivered documents to the provincial office and could not punch out.',
            'status' => DtrRequestStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DtrRequestStatus::Approved,
            'decided_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DtrRequestStatus::Rejected,
            'decided_at' => now(),
            'decision_remarks' => 'No proof of the errand was given.',
        ]);
    }
}
