<?php

namespace App\Actions\Reservations;

use App\Enums\PaymentStatus;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\HotelGuest;
use App\Models\Reservation;
use App\Models\ReservationGuest;
use App\Models\Room;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\RoomAvailabilityService;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateReservationAction
{
    public function __construct(
        private RoomAvailabilityService $availability,
        private NotificationService $notifications,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?User $actor = null): Reservation
    {
        if ($data['check_out_date'] <= $data['check_in_date']) {
            throw new BusinessRuleException('Tanggal check-out harus setelah tanggal check-in.');
        }

        return DB::transaction(function () use ($data, $actor): Reservation {
            $room = Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            $checkIn = now()->parse($data['check_in_date'])->startOfDay();
            $checkOut = now()->parse($data['check_out_date'])->startOfDay();

            $this->availability->assertAvailable($room, $checkIn, $checkOut);

            $nights = (int) $checkIn->diffInDays($checkOut);
            $total = $nights * (float) $room->price_per_night;

            $reservation = Reservation::create([
                'reservation_number' => $this->generateNumber(),
                'hotel_guest_id' => $data['hotel_guest_id'],
                'room_id' => $room->id,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'nights' => $nights,
                'guest_count' => $data['guest_count'],
                'total_amount' => $total,
                'payment_status' => PaymentStatus::Pending,
                'status' => ReservationStatus::Confirmed,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor?->id,
            ]);

            ReservationGuest::create([
                'reservation_id' => $reservation->id,
                'hotel_guest_id' => $data['hotel_guest_id'],
                'is_primary' => true,
            ]);

            $room->forceFill(['status' => RoomStatus::Reserved])->save();

            ActivityLogger::log(
                'reservation.created',
                'Reservasi '.$reservation->reservation_number.' dibuat untuk kamar '.$room->room_number.'.',
                $actor,
                Reservation::class,
                $reservation->id,
            );

            $guest = HotelGuest::find($data['hotel_guest_id']);

            $this->notifications->notify(
                'reservation.confirmed',
                ['email', 'whatsapp'],
                'Konfirmasi Reservasi '.$reservation->reservation_number,
                'Reservasi Anda dikonfirmasi untuk kamar '.$room->room_number
                    .' pada '.$checkIn->format('d M Y').' sampai '.$checkOut->format('d M Y').'.',
                $guest?->email,
                $guest?->phone,
                $reservation,
            );

            return $reservation->load(['guest', 'room']);
        });
    }

    private function generateNumber(): string
    {
        do {
            $number = 'RES-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (Reservation::withTrashed()->where('reservation_number', $number)->exists());

        return $number;
    }
}
