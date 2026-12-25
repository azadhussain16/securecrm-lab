<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    public function definition(): array
    {
        $first = $this->faker->firstName();
        $last = $this->faker->lastName();

        return [
            'client_id' => Client::factory(),
            'organization_id' => fn (array $attrs) => Client::acrossTenants()->find($attrs['client_id'])?->organization_id,
            'first_name' => $first,
            'last_name' => $last,
            'email' => Str::lower("{$first}.{$last}").'@'.$this->faker->domainWord().'.test',
            'phone' => $this->faker->numerify('(0#) #### ####'),
            'mobile' => $this->faker->numerify('04## ### ###'),
            'job_title' => $this->faker->randomElement(['Chief Executive Officer', 'Operations Manager', 'Finance Director', 'Procurement Lead', 'IT Manager', 'Office Manager', 'Head of Sales', 'General Counsel']),
            'is_primary' => false,
            'date_of_birth' => $this->faker->dateTimeBetween('-60 years', '-25 years')->format('Y-m-d'),
            'notes' => $this->faker->optional(0.3)->sentence(),
            'is_demo' => false,
        ];
    }
}
