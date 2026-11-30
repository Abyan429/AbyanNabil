<?php

namespace App\Services;

use App\Enums\ReservationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Reservation;
use App\Models\Room;
use Carbon\CarbonInterface;

class RoomAvailabilityService
{
    public function assertAvailable(
        Room $room,
        CarbonInterface $checkIn,
        CarbonInterface $checkOut,
        ?int $excludeReservationId = null,
    ): void {
        $overlap = Reservation::query()
            ->where('room_id', $room->id)
            ->whereNotIn('status', [
                ReservationStatus::Cancelled->value,
                ReservationStatus::CheckedOut->value,
            ])
            ->where('check_in_date', '<', $checkOut->toDateString())
            ->where('check_out_date', '>', $checkIn->toDateString())
            ->when($excludeReservationId !== null, fn ($query) => $query->whereKeyNot($excludeReservationId))
            ->exists();

        if ($overlap) {
            throw new BusinessRuleException('Kamar '.$room->room_number.' tidak tersedia pada tanggal yang dipilih.');
        }
    }
}
