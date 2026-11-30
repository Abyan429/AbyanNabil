<?php

namespace App\Actions\Reservations;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CancelReservationAction
{
    public function __construct(private NotificationService $notifications) {}

    public function handle(Reservation $reservation, ?User $actor = null): Reservation
    {
        if (in_array($reservation->status, [
            ReservationStatus::CheckedIn,
            ReservationStatus::CheckedOut,
            ReservationStatus::Cancelled,
        ], true)) {
            throw new BusinessRuleException('Reservasi ini tidak dapat dibatalkan.');
        }

        DB::transaction(function () use ($reservation, $actor): void {
            $reservation->forceFill(['status' => ReservationStatus::Cancelled])->save();

            Room::whereKey($reservation->room_id)
                ->where('status', RoomStatus::Reserved->value)
                ->update(['status' => RoomStatus::Available->value]);

            ActivityLogger::log(
                'reservation.cancelled',
                'Reservasi '.$reservation->reservation_number.' dibatalkan.',
                $actor,
                Reservation::class,
                $reservation->id,
            );
        });

        $this->notifications->notify(
            'reservation.cancelled',
            ['email', 'whatsapp'],
            'Pembatalan Reservasi '.$reservation->reservation_number,
            'Reservasi Anda telah dibatalkan.',
            $reservation->guest->email,
            $reservation->guest->phone,
            $reservation,
        );

        return $reservation->refresh();
    }
}
