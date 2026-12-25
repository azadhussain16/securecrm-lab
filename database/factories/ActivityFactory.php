<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    public const DESCRIPTIONS = [
        'call' => ['Discussed upcoming renewal and budget timing.', 'Left voicemail regarding outstanding quote.', 'Introductory call; interested in a demo next week.'],
        'email' => ['Sent product brochure and pricing sheet.', 'Shared meeting summary and next steps.', 'Followed up on signed agreement.'],
        'meeting' => ['On-site meeting with operations team.', 'Quarterly business review completed.', 'Workshop to map current processes.'],
        'note' => ['Client prefers communication by email.', 'Decision expected after board meeting.', 'Procurement requires three quotes.'],
        'comment' => ['Updated the task with latest information.', 'Waiting on client confirmation.'],
        'status_change' => ['Status updated after qualification call.', 'Moved to the next stage following proposal review.'],
        'system' => ['Record imported from legacy CRM.'],
    ];

    public function definition(): array
    {
        $type = $this->faker->randomElement(['call', 'call', 'email', 'email', 'meeting', 'note', 'status_change']);

        return [
            'organization_id' => Organization::factory(),
            'user_id' => null,
            'type' => $type,
            'description' => $this->faker->randomElement(self::DESCRIPTIONS[$type]),
            'is_internal' => $type === 'note' && $this->faker->boolean(50),
            'is_demo' => false,
        ];
    }
}
