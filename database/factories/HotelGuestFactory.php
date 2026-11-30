<?php

namespace Database\Factories;

use App\Models\HotelGuest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<HotelGuest> */
class HotelGuestFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'identity_type' => 'KTP',
            'identity_number' => fake()->numerify('################'),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->unique()->safeEmail(),
            'address' => fake()->address(),
            'nationality' => 'Indonesia',
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->phoneNumber(),
            'guest_count' => fake()->numberBetween(1, 3),
            'notes' => null,
        ];
    }
}
