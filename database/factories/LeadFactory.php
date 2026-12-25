<?php

namespace Database\Factories;

use App\Models\Lead;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    public function definition(): array
    {
        $first = $this->faker->firstName();
        $last = $this->faker->lastName();
        $company = $this->faker->company();

        return [
            'organization_id' => Organization::factory(),
            'assigned_to' => null,
            'first_name' => $first,
            'last_name' => $last,
            'company_name' => $company,
            'email' => Str::lower("{$first}.{$last}").'@'.Str::slug(Str::before($company, ' ')).'.test',
            'phone' => $this->faker->numerify('04## ### ###'),
            'job_title' => $this->faker->randomElement(['Director', 'Operations Manager', 'Purchasing Officer', 'CFO', 'IT Director', 'Founder']),
            'source' => $this->faker->randomElement(Lead::SOURCES),
            'status' => $this->faker->randomElement(['new', 'new', 'contacted', 'contacted', 'qualified', 'unqualified', 'lost']),
            'rating' => $this->faker->randomElement(Lead::RATINGS),
            'estimated_value' => $this->faker->numberBetween(2, 250) * 1000,
            'description' => $this->faker->sentence(16),
            'is_demo' => false,
        ];
    }
}
