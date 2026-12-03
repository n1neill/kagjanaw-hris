<?php

namespace Database\Factories;

use App\Enums\Permission;
use App\Models\AccessRule;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AccessRule>
 */
class AccessRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'permission' => fake()->randomElement(Permission::grantable()),
            'position_id' => Position::factory(),
            'department_id' => null,
        ];
    }
}
