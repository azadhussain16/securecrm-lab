<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Team;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Team>
 */
class TeamFactory extends Factory
{
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'name' => $this->faker->unique()->randomElement(['Enterprise Sales', 'Mid-Market Sales', 'Customer Success', 'Partnerships', 'Inside Sales', 'Key Accounts']),
            'description' => $this->faker->sentence(6),
            'manager_id' => null,
            'is_demo' => false,
        ];
    }
}
