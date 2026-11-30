<?php

namespace Database\Factories;

use App\Enums\ReservationStatus;
use App\Models\HotelGuest;
use App\Models\Reservation;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Reservation> */
class ReservationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $checkIn = fake()->dateTimeBetween('-10 days', '+10 days');
        $checkOut = (clone $checkIn)->modify('+'.fake()->numberBetween(1, 5).' days');

        return [
            'reservation_number' => 'RES-'.fake()->unique()->numerify('##########'),
            'hotel_guest_id' => HotelGuest::factory(),
            'room_id' => Room::factory(),
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'nights' => 1,
            'guest_count' => fake()->numberBetween(1, 3),
            'total_amount' => fake()->numberBetween(500000, 5000000),
            'payment_status' => 'pending',
            'status' => ReservationStatus::Confirmed,
        ];
    }
}
