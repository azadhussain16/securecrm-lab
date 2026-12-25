<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\SupportTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupportTicket>
 */
class SupportTicketFactory extends Factory
{
    public const SUBJECTS = [
        'billing' => ['Invoice amount does not match quote', 'Request for updated tax invoice', 'Duplicate charge on last statement'],
        'technical' => ['Unable to export monthly report', 'Integration sync failing overnight', 'Dashboard loading slowly'],
        'account' => ['Add new user to account', 'Change primary account contact', 'Reset access for departing staff'],
        'onboarding' => ['Schedule onboarding workshop', 'Data import assistance required', 'Training materials request'],
        'feature_request' => ['Request: bulk edit for records', 'Request: custom fields on contacts', 'Request: calendar integration'],
        'other' => ['General enquiry about contract terms', 'Feedback on recent service visit'],
    ];

    public function definition(): array
    {
        $category = $this->faker->randomElement(array_keys(self::SUBJECTS));

        return [
            'client_id' => Client::factory(),
            'organization_id' => fn (array $attrs) => Client::acrossTenants()->find($attrs['client_id'])?->organization_id,
            'reference' => 'TCK-'.strtoupper($this->faker->unique()->bothify('??####')),
            'subject' => $this->faker->randomElement(self::SUBJECTS[$category]),
            'description' => $this->faker->paragraph(3),
            'priority' => $this->faker->randomElement(SupportTicket::PRIORITIES),
            'status' => $this->faker->randomElement(['open', 'open', 'in_progress', 'waiting', 'resolved', 'closed']),
            'category' => $category,
            'is_demo' => false,
        ];
    }
}
