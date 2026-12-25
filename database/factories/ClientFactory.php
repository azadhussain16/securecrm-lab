<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Client>
 */
class ClientFactory extends Factory
{
    public const INDUSTRIES = [
        'Technology', 'Manufacturing', 'Healthcare', 'Retail', 'Construction', 'Education',
        'Financial Services', 'Logistics', 'Hospitality', 'Agriculture', 'Professional Services', 'Energy',
    ];

    public function definition(): array
    {
        $company = $this->faker->company().' '.$this->faker->randomElement(['Pty Ltd', 'Group', 'Holdings', 'Partners', 'Solutions', 'Services']);
        $slug = Str::slug(Str::before($company, ' '));

        return [
            'organization_id' => Organization::factory(),
            'account_manager_id' => null,
            'client_code' => 'CL-'.str_pad((string) $this->faker->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'company_name' => $company,
            'industry' => $this->faker->randomElement(self::INDUSTRIES),
            'website' => "https://www.{$slug}.test",
            'email' => "accounts@{$slug}.test",
            'phone' => $this->faker->numerify('(0#) #### ####'),
            'address' => $this->faker->streetAddress(),
            'city' => $this->faker->city(),
            'state' => $this->faker->randomElement(['NSW', 'VIC', 'QLD', 'WA', 'SA', 'TAS', 'ACT']),
            'country' => 'Australia',
            'postcode' => $this->faker->numerify('2###'),
            'annual_revenue' => $this->faker->numberBetween(250, 95000) * 1000,
            'employee_count' => $this->faker->numberBetween(5, 2500),
            'status' => $this->faker->randomElement(['active', 'active', 'active', 'prospect', 'prospect', 'inactive', 'churned']),
            'tier' => $this->faker->randomElement(['bronze', 'bronze', 'silver', 'silver', 'gold', 'platinum']),
            'source' => $this->faker->randomElement(['Website', 'Referral', 'Trade Show', 'Partner', 'Outbound', 'LinkedIn']),
            'tax_id' => $this->faker->numerify('## ### ### ###'),
            'credit_limit' => $this->faker->randomElement([5000, 10000, 25000, 50000, 100000]),
            'internal_notes' => $this->faker->optional(0.6)->sentence(14),
            'is_demo' => false,
        ];
    }
}
