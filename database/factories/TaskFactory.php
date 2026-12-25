<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    public const TITLES = [
        'Follow up on proposal', 'Schedule quarterly business review', 'Send revised pricing', 'Prepare renewal quote',
        'Call to confirm requirements', 'Update contact details', 'Book product demonstration', 'Review contract redlines',
        'Chase overdue invoice', 'Send onboarding pack', 'Confirm delivery schedule', 'Collect feedback survey',
        'Prepare case study draft', 'Arrange site visit', 'Verify billing address', 'Draft statement of work',
    ];

    public function definition(): array
    {
        $status = $this->faker->randomElement(['pending', 'pending', 'in_progress', 'completed', 'completed', 'cancelled']);

        return [
            'organization_id' => Organization::factory(),
            'assigned_to' => null,
            'created_by' => null,
            'title' => $this->faker->randomElement(self::TITLES),
            'description' => $this->faker->optional(0.7)->sentence(12),
            'priority' => $this->faker->randomElement(Task::PRIORITIES),
            'status' => $status,
            'due_date' => $this->faker->dateTimeBetween('-10 days', '+21 days'),
            'completed_at' => $status === 'completed' ? $this->faker->dateTimeBetween('-20 days', 'now') : null,
            'is_demo' => false,
        ];
    }
}
