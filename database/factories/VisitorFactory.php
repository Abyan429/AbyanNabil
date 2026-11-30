<?php

namespace Database\Factories;

use App\Enums\VisitorStatus;
use App\Models\Visitor;
use App\Models\VisitorPurpose;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Visitor> */
class VisitorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'visit_number' => 'VIS-'.fake()->unique()->numerify('##########'),
            'full_name' => fake()->name(),
            'company' => fake()->company(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'purpose_id' => VisitorPurpose::factory(),
            'host_name' => fake()->name(),
            'scheduled_at' => fake()->dateTimeBetween('-6 days', 'now'),
            'status' => VisitorStatus::Pending,
        ];
    }

    public function checkedIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitorStatus::CheckedIn,
            'checked_in_at' => now()->subHours(2),
        ]);
    }

    public function checkedOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitorStatus::CheckedOut,
            'checked_in_at' => now()->subHours(3),
            'checked_out_at' => now()->subHour(),
        ]);
    }
}
