<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $first = $this->faker->firstName();
        $last = $this->faker->lastName();

        return [
            'organization_id' => null,
            'name' => "{$first} {$last}",
            'email' => Str::lower($first.'.'.$last).$this->faker->unique()->numberBetween(1, 99999).'@example.test',
            'phone' => $this->faker->numerify('04## ### ###'),
            'job_title' => $this->faker->randomElement(['Account Executive', 'Sales Consultant', 'Support Specialist', 'Operations Analyst']),
            'is_active' => true,
            'is_demo' => false,
            'email_verified_at' => now(),
            'password_changed_at' => now(),
            'password' => static::$password ??= Hash::make(config('securecrm.demo_password', 'Demo@12345')),
            'remember_token' => Str::random(10),
        ];
    }

    public function forOrganization(Organization $organization): static
    {
        return $this->state(fn () => ['organization_id' => $organization->id]);
    }

    public function demo(): static
    {
        return $this->state(fn () => ['is_demo' => true]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
