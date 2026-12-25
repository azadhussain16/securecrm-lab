<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->unique()->company();
        $slug = Str::slug($name);

        return [
            'name' => $name,
            'slug' => $slug,
            'domain' => $slug.'.test',
            'industry' => $this->faker->randomElement(['Technology', 'Manufacturing', 'Healthcare', 'Retail', 'Logistics', 'Financial Services']),
            'email' => 'hello@'.$slug.'.test',
            'phone' => $this->faker->numerify('(02) #### ####'),
            'website' => 'https://www.'.$slug.'.test',
            'address' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'country' => 'Australia',
            'plan' => $this->faker->randomElement(['starter', 'professional', 'enterprise']),
            'status' => 'active',
            'max_users' => 25,
            'api_key' => Str::random(40),
            'is_demo' => false,
        ];
    }
}
