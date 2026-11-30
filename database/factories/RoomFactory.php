<?php

namespace Database\Factories;

use App\Enums\RoomStatus;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Room> */
class RoomFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'room_number' => fake()->unique()->numerify('#####'),
            'room_type_id' => RoomType::factory(),
            'floor' => fake()->numberBetween(1, 12),
            'capacity' => fake()->numberBetween(2, 4),
            'price_per_night' => fake()->numberBetween(500000, 2500000),
            'description' => fake()->sentence(),
            'status' => RoomStatus::Available,
        ];
    }

    public function withStatus(RoomStatus $status): static
    {
        return $this->state(fn (array $attributes): array => ['status' => $status]);
    }
}
