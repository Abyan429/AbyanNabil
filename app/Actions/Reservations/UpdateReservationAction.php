<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomAvailabilityService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateReservationAction
{
    public function __construct(private RoomAvailabilityService $availability) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(Reservation $reservation, array $data, ?User $actor = null): Reservation
    {
        if (in_array($reservation->status, [
            ReservationStatus::CheckedIn,
            ReservationStatus::CheckedOut,
            ReservationStatus::Cancelled,
        ], true)) {
            throw new BusinessRuleException('Reservasi yang sudah diproses tidak dapat diubah.');
        }

        if ($data['check_out_date'] <= $data['check_in_date']) {
            throw new BusinessRuleException('Tanggal check-out harus setelah tanggal check-in.');
        }

        return DB::transaction(function () use ($reservation, $data, $actor): Reservation {
            $oldRoomId = $reservation->room_id;
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $checkIn = now()->parse($data['check_in_date'])->startOfDay();
            $checkOut = now()->parse($data['check_out_date'])->startOfDay();

            $this->availability->assertAvailable($room, $checkIn, $checkOut, $reservation->id);

            $nights = (int) $checkIn->diffInDays($checkOut);
            $reservation->forceFill([
                'hotel_guest_id' => $data['hotel_guest_id'],
                'room_id' => $room->id,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'nights' => $nights,
                'guest_count' => $data['guest_count'],
                'total_amount' => $nights * (float) $room->price_per_night,
                'status' => $data['status'] ?? ReservationStatus::Confirmed->value,
                'notes' => $data['notes'] ?? null,
            ])->save();

            $reservation->additionalGuests()->where('is_primary', true)->delete();
            $reservation->additionalGuests()->create([
                'hotel_guest_id' => $data['hotel_guest_id'],
                'is_primary' => true,
            ]);

            if ($oldRoomId !== $room->id) {
                Room::whereKey($oldRoomId)->where('status', RoomStatus::Reserved->value)
                    ->update(['status' => RoomStatus::Available->value]);
            }

            if ($room->status === RoomStatus::Available) {
                $room->forceFill(['status' => RoomStatus::Reserved])->save();
            }

            ActivityLogger::log(
                'reservation.updated',
                'Reservasi '.$reservation->reservation_number.' diperbarui.',
                $actor,
                Reservation::class,
                $reservation->id,
            );

            return $reservation->refresh()->load(['guest', 'room']);
        });
    }
}
