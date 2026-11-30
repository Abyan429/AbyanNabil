<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CheckIn;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CheckInGuestAction
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $notes
     */
    public function handle(Reservation $reservation, ?User $actor = null, array $notes = []): CheckIn
    {
        if (! in_array($reservation->status, [
            ReservationStatus::Confirmed,
            ReservationStatus::Pending,
        ], true)) {
            throw new BusinessRuleException('Reservasi ini tidak dapat di-check-in.');
        }

        if ($reservation->checkIn()->exists()) {
            throw new BusinessRuleException('Reservasi ini sudah melakukan check-in.');
        }

        return DB::transaction(function () use ($reservation, $actor, $notes): CheckIn {
            $room = Room::whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();

            if ($room->status === RoomStatus::Occupied) {
                throw new BusinessRuleException('Kamar masih terisi tamu lain.');
            }

            $checkIn = CheckIn::create([
                'reservation_id' => $reservation->id,
                'hotel_guest_id' => $reservation->hotel_guest_id,
                'room_id' => $room->id,
                'checked_in_at' => now(),
                'actor_id' => $actor?->id,
                'notes' => $notes['notes'] ?? null,
            ]);

            $reservation->forceFill(['status' => ReservationStatus::CheckedIn])->save();
            $room->forceFill(['status' => RoomStatus::Occupied])->save();

            ActivityLogger::log(
                'reservation.checked_in',
                'Tamu '.$reservation->guest->full_name.' check-in ke kamar '.$room->room_number.'.',
                $actor,
                Reservation::class,
                $reservation->id,
            );

            $this->notifications->notify(
                'guest.checked_in',
                ['email', 'whatsapp'],
                'Bukti Check-in '.$reservation->reservation_number,
                'Check-in berhasil. Kamar Anda: '.$room->room_number.'.',
                $reservation->guest->email,
                $reservation->guest->phone,
                $reservation,
            );

            return $checkIn->load(['reservation', 'room', 'guest']);
        });
    }
}
