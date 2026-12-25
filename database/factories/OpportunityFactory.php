<?php

namespace Database\Factories;

use App\Models\Opportunity;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    public function definition(): array
    {
        $stage = $this->faker->randomElement(Opportunity::STAGES);

        return [
            'organization_id' => Organization::factory(),
            'client_id' => null,
            'lead_id' => null,
            'owner_id' => null,
            'name' => $this->faker->randomElement(['Annual Licence Renewal', 'Platform Expansion', 'Managed Services Agreement', 'Fleet Upgrade', 'Consulting Engagement', 'Hardware Refresh', 'Multi-site Rollout', 'Support Contract']),
            'amount' => $this->faker->numberBetween(5, 400) * 1000,
            'currency' => 'AUD',
            'probability' => Opportunity::STAGE_PROBABILITY[$stage],
            'stage' => $stage,
            'expected_close_date' => $this->faker->dateTimeBetween('-1 month', '+4 months')->format('Y-m-d'),
            'discount_percent' => $this->faker->randomElement([0, 0, 0, 5, 10]),
            'approval_status' => 'not_required',
            'description' => $this->faker->sentence(14),
            'is_demo' => false,
        ];
    }
}
