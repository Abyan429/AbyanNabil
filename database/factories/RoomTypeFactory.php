<?php

namespace Database\Factories;

use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<RoomType> */
class RoomTypeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Deluxe', 'Superior', 'Suite', 'Standard', 'Executive Suite']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'description' => fake()->sentence(),
            'base_price' => fake()->numberBetween(500000, 2500000),
            'max_capacity' => fake()->numberBetween(2, 6),
            'is_active' => true,
        ];
    }
}
