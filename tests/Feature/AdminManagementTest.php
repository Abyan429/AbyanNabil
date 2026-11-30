<?php

use App\Enums\UserRole;
use App\Models\HotelGuest;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Storage;

function adminPages(): array
{
    return [
        'admin.visitors.index',
        'admin.guests.index',
        'admin.rooms.index',
        'admin.room-types.index',
        'admin.facilities.index',
        'admin.reservations.index',
        'admin.check-ins.index',
        'admin.check-outs.index',
        'admin.reports.visitors',
        'admin.reports.guests',
        'admin.notifications.index',
        'admin.users.index',
        'admin.purposes.index',
        'admin.activity-logs.index',
        'admin.settings.index',
        'admin.monitoring',
        'admin.security.index',
    ];
}

test('admin dapat mengelola data hotel dan reservasi', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    $this->actingAs($admin)->post(route('admin.room-types.store'), [
        'name' => 'Deluxe Uji',
        'base_price' => 1250000,
        'max_capacity' => 3,
        'is_active' => true,
    ])->assertRedirect();

    $roomType = RoomType::query()->where('name', 'Deluxe Uji')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.rooms.store'), [
        'room_number' => '90001',
        'room_type_id' => $roomType->id,
        'floor' => 9,
        'capacity' => 3,
        'price_per_night' => 1250000,
        'status' => 'available',
    ])->assertRedirect();

    $room = Room::query()->where('room_number', '90001')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.guests.store'), [
        'full_name' => 'Tamu Uji',
        'identity_type' => 'KTP',
        'identity_number' => '1234567890123456',
        'phone' => '081234567890',
        'email' => 'tamu.uji@test.local',
        'address' => 'Jalan Uji Nomor 1',
        'nationality' => 'Indonesia',
        'emergency_contact_name' => 'Kontak Uji',
        'emergency_contact_phone' => '081234567891',
        'guest_count' => 2,
    ])->assertRedirect();

    $guest = HotelGuest::query()->where('full_name', 'Tamu Uji')->firstOrFail();

    $this->actingAs($admin)->post(route('admin.reservations.store'), [
        'hotel_guest_id' => $guest->id,
        'room_id' => $room->id,
        'check_in_date' => today()->addDay()->toDateString(),
        'check_out_date' => today()->addDays(2)->toDateString(),
        'guest_count' => 2,
    ])->assertRedirect();

    $reservation = Reservation::query()->where('room_id', $room->id)->firstOrFail();

    expect($reservation->status->value)->toBe('confirmed')
        ->and($reservation->nights)->toBe(1);
});

test('seluruh halaman admin dapat diakses oleh super admin', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();

    foreach (adminPages() as $route) {
        $this->actingAs($admin)->get(route($route))->assertOk();
    }
});

test('halaman detail pengunjung dapat dirender', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();
    $visitor = Visitor::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.visitors.show', $visitor))
        ->assertOk()
        ->assertSee($visitor->visit_number);
});

test('tamu tidak dapat mengakses halaman admin', function (): void {
    $guest = User::factory()->withRole(UserRole::Guest)->create();

    foreach (adminPages() as $route) {
        $this->actingAs($guest)->get(route($route))->assertForbidden();
    }
});

test('staf dapat mengunduh berkas privat dan traversal ditolak', function (): void {
    $admin = User::factory()->withRole(UserRole::SuperAdmin)->create();
    Storage::disk('local')->put('private/visitors/photos/uji.txt', 'data rahasia');

    $this->actingAs($admin)
        ->get(route('admin.files.download', ['path' => 'private/visitors/photos/uji.txt']))
        ->assertOk();

    $this->actingAs($admin)
        ->get(route('admin.files.download', ['path' => '../.env']))
        ->assertNotFound();
});
