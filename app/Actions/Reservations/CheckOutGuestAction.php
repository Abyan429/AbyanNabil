<?php

namespace App\Actions\Reservations;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\CheckOut;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class CheckOutGuestAction
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $notes
     */
    public function handle(Reservation $reservation, ?User $actor = null, array $notes = []): CheckOut
    {
        if ($reservation->status !== ReservationStatus::CheckedIn) {
            throw new BusinessRuleException('Hanya reservasi yang sudah check-in yang dapat di-check-out.');
        }

        if ($reservation->checkOut()->exists()) {
            throw new BusinessRuleException('Reservasi ini sudah melakukan check-out.');
        }

        return DB::transaction(function () use ($reservation, $actor, $notes): CheckOut {
            $room = Room::whereKey($reservation->room_id)->lockForUpdate()->firstOrFail();

            $checkOut = CheckOut::create([
                'reservation_id' => $reservation->id,
                'hotel_guest_id' => $reservation->hotel_guest_id,
                'room_id' => $room->id,
                'checked_out_at' => now(),
                'total_amount' => $reservation->total_amount,
                'actor_id' => $actor?->id,
                'notes' => $notes['notes'] ?? null,
            ]);

            $paidAmount = (float) $reservation->payments()->sum('amount');
            $paymentStatus = match (true) {
                $paidAmount >= (float) $reservation->total_amount => PaymentStatus::Paid,
                $paidAmount > 0 => PaymentStatus::Partial,
                default => PaymentStatus::Pending,
            };

            $reservation->forceFill([
                'status' => ReservationStatus::CheckedOut,
                'payment_status' => $paymentStatus,
            ])->save();
            $room->forceFill(['status' => RoomStatus::Cleaning])->save();

            ActivityLogger::log(
                'reservation.checked_out',
                'Tamu '.$reservation->guest->full_name.' check-out dari kamar '.$room->room_number.'.',
                $actor,
                Reservation::class,
                $reservation->id,
            );

            $this->notifications->notify(
                'guest.checked_out',
                ['email', 'whatsapp'],
                'Ringkasan Check-out '.$reservation->reservation_number,
                'Check-out berhasil. Total tagihan Rp '.number_format((float) $reservation->total_amount, 0, ',', '.').'.',
                $reservation->guest->email,
                $reservation->guest->phone,
                $reservation,
            );

            return $checkOut->load(['reservation', 'room', 'guest']);
        });
    }
}
