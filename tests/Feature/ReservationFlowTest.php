<?php

use App\Actions\Reservations\CancelReservationAction;
use App\Actions\Reservations\CheckInGuestAction;
use App\Actions\Reservations\CheckOutGuestAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\HotelGuest;
use App\Models\Room;
use App\Models\RoomType;

function reservationData(int $guestId, int $roomId): array
{
    return [
        'hotel_guest_id' => $guestId,
        'room_id' => $roomId,
        'check_in_date' => today()->addDay()->toDateString(),
        'check_out_date' => today()->addDays(3)->toDateString(),
        'guest_count' => 2,
        'notes' => 'Reservasi uji.',
    ];
}

test('reservasi dapat dibuat dicek in lalu dicek out', function (): void {
    $roomType = RoomType::factory()->create();
    $room = Room::factory()->create(['room_type_id' => $roomType->id]);
    $guest = HotelGuest::factory()->create();

    $reservation = app(CreateReservationAction::class)->handle(reservationData($guest->id, $room->id));

    expect($reservation->status)->toBe(ReservationStatus::Confirmed)
        ->and($reservation->nights)->toBe(2)
        ->and($room->refresh()->status)->toBe(RoomStatus::Reserved);

    $checkIn = app(CheckInGuestAction::class)->handle($reservation);

    expect($reservation->refresh()->status)->toBe(ReservationStatus::CheckedIn)
        ->and($room->refresh()->status)->toBe(RoomStatus::Occupied)
        ->and($checkIn->reservation_id)->toBe($reservation->id);

    $checkOut = app(CheckOutGuestAction::class)->handle($reservation);

    expect($reservation->refresh()->status)->toBe(ReservationStatus::CheckedOut)
        ->and($room->refresh()->status)->toBe(RoomStatus::Cleaning)
        ->and($checkOut->reservation_id)->toBe($reservation->id);
});

test('reservasi bentrok dengan kamar yang sudah dipesan ditolak', function (): void {
    $room = Room::factory()->create();
    $firstGuest = HotelGuest::factory()->create();
    $secondGuest = HotelGuest::factory()->create();
    $data = reservationData($firstGuest->id, $room->id);

    app(CreateReservationAction::class)->handle($data);

    expect(fn (): mixed => app(CreateReservationAction::class)->handle([
        ...$data,
        'hotel_guest_id' => $secondGuest->id,
    ]))->toThrow(BusinessRuleException::class);
});

test('reservasi yang dibatalkan mengosongkan kamar', function (): void {
    $room = Room::factory()->create();
    $guest = HotelGuest::factory()->create();
    $reservation = app(CreateReservationAction::class)->handle(reservationData($guest->id, $room->id));

    app(CancelReservationAction::class)->handle($reservation);

    expect($reservation->refresh()->status)->toBe(ReservationStatus::Cancelled)
        ->and($room->refresh()->status)->toBe(RoomStatus::Available);
});
