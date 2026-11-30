<?php

namespace Database\Seeders;

use App\Enums\ReservationStatus;
use App\Enums\RoomStatus;
use App\Enums\UserRole;
use App\Enums\VisitorStatus;
use App\Models\ActivityLog;
use App\Models\CheckIn;
use App\Models\HotelGuest;
use App\Models\Permission;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomFacility;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Visitor;
use App\Models\VisitorLog;
use App\Models\VisitorPass;
use App\Models\VisitorPurpose;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /** @var array<int, string> */
    private array $permissions = [
        'visitors.view',
        'visitors.manage',
        'visitors.check_in_out',
        'guests.manage',
        'rooms.manage',
        'reservations.manage',
        'reservations.check_in',
        'reservations.check_out',
        'reports.view',
        'users.manage',
        'settings.manage',
        'activity.view',
    ];

    public function run(): void
    {
        $this->seedPermissions();
        $admin = $this->users();
        $purposes = $this->purposes();
        $rooms = $this->rooms();
        $this->guestsAndReservations($rooms, $admin);
        $this->visitors($purposes, $admin);
    }

    private function seedPermissions(): void
    {
        foreach ($this->permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission], [
                'description' => Str::headline(str_replace('.', ' ', $permission)),
                'group' => Str::before($permission, '.'),
            ]);
        }

        $mapping = [
            UserRole::SuperAdmin->value => $this->permissions,
            UserRole::Admin->value => array_diff($this->permissions, ['settings.manage']),
            UserRole::Receptionist->value => [
                'visitors.view', 'visitors.manage', 'visitors.check_in_out', 'guests.manage',
                'rooms.manage', 'reservations.manage', 'reservations.check_in', 'reservations.check_out',
            ],
            UserRole::Security->value => ['visitors.view', 'visitors.check_in_out', 'activity.view'],
            UserRole::Guest->value => ['reservations.check_in', 'reservations.check_out'],
            UserRole::Visitor->value => [],
        ];

        foreach ($mapping as $role => $names) {
            $permissionIds = Permission::whereIn('name', $names)->pluck('id');

            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('role_permissions')
                    ->where('role', $role)
                    ->where('permission_id', $permissionId)
                    ->exists();

                if (! $exists) {
                    DB::table('role_permissions')->insert([
                        'role' => $role,
                        'permission_id' => $permissionId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $accounts = [
            'super_admin' => ['Super Admin', 'superadmin@hotel.test', UserRole::SuperAdmin],
            'admin' => ['Admin Hotel', 'admin@hotel.test', UserRole::Admin],
            'receptionist' => ['Resepsionis Satu', 'resepsionis@hotel.test', UserRole::Receptionist],
            'security' => ['Security Satu', 'security@hotel.test', UserRole::Security],
        ];

        $users = [];

        foreach ($accounts as $key => [$name, $email, $role]) {
            $users[$key] = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => Hash::make('password'),
                'role' => $role,
                'phone' => '0812'.random_int(10000000, 99999999),
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
        }

        $users['guest'] = User::firstOrCreate(['email' => 'tamu@hotel.test'], [
            'name' => 'Tamu Demo',
            'password' => Hash::make('password'),
            'role' => UserRole::Guest,
            'phone' => '081311112222',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        return $users;
    }

    /** @return Collection<int, VisitorPurpose> */
    private function purposes(): Collection
    {
        $purposes = [
            'Pertemuan Bisnis',
            'Keperluan Administrasi',
            'Kunjungan Keluarga atau Teman',
            'Keperluan Kerja Sama',
            'Keperluan Lainnya',
        ];

        foreach ($purposes as $name) {
            VisitorPurpose::firstOrCreate(['name' => $name], [
                'slug' => Str::slug($name),
                'description' => 'Kategori kunjungan '.$name,
                'is_active' => true,
            ]);
        }

        return VisitorPurpose::all();
    }

    /** @return Collection<int, Room> */
    private function rooms(): Collection
    {
        $facilityNames = ['Wi-Fi', 'AC', 'TV', 'Mini Bar', 'Kamar Mandi Pribadi'];
        foreach ($facilityNames as $name) {
            RoomFacility::firstOrCreate(['name' => $name], ['description' => 'Fasilitas kamar '.$name]);
        }

        $types = [
            ['Standard', 550000, 2],
            ['Superior', 850000, 3],
            ['Deluxe', 1250000, 4],
            ['Suite', 2250000, 6],
        ];

        $roomTypes = [];
        foreach ($types as [$name, $price, $capacity]) {
            $roomTypes[$name] = RoomType::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name,
                'description' => 'Tipe kamar '.$name,
                'base_price' => $price,
                'max_capacity' => $capacity,
                'is_active' => true,
            ]);
        }

        $counter = 1;
        foreach ($roomTypes as $type) {
            for ($index = 1; $index <= 3; $index++) {
                $roomNumber = (string) (100 + $counter);
                $room = Room::firstOrCreate(['room_number' => $roomNumber], [
                    'room_type_id' => $type->id,
                    'floor' => intdiv($counter - 1, 3) + 1,
                    'capacity' => $type->max_capacity,
                    'price_per_night' => $type->base_price,
                    'description' => 'Kamar '.$type->name.' yang nyaman dan bersih.',
                    'status' => RoomStatus::Available,
                ]);

                $room->facilities()->sync(RoomFacility::query()->pluck('id')->all());
                $counter++;
            }
        }

        return Room::all();
    }

    /**
     * @param  Collection<int, Room>  $rooms
     * @param  array<string, User>  $users
     */
    private function guestsAndReservations($rooms, array $users): void
    {
        if (Reservation::exists()) {
            return;
        }

        for ($index = 1; $index <= 6; $index++) {
            $guest = HotelGuest::factory()->create([
                'full_name' => 'Tamu Menginap '.$index,
                'user_id' => $index === 1 ? $users['guest']->id : null,
                'created_by' => $users['admin']->id,
            ]);

            $room = $rooms->get($index - 1);
            $checkIn = today()->subDays($index % 3)->addDay();
            $checkOut = (clone $checkIn)->addDays(2);

            $reservation = Reservation::create([
                'reservation_number' => 'RES-DEMO-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'hotel_guest_id' => $guest->id,
                'room_id' => $room->id,
                'check_in_date' => $checkIn,
                'check_out_date' => $checkOut,
                'nights' => 2,
                'guest_count' => $guest->guest_count,
                'total_amount' => 2 * (float) $room->price_per_night,
                'payment_status' => $index % 2 === 0 ? 'paid' : 'pending',
                'status' => $index <= 2 ? ReservationStatus::CheckedIn : ReservationStatus::Confirmed,
                'notes' => null,
                'created_by' => $users['admin']->id,
            ]);

            if ($index <= 2) {
                CheckIn::create([
                    'reservation_id' => $reservation->id,
                    'hotel_guest_id' => $guest->id,
                    'room_id' => $room->id,
                    'checked_in_at' => $checkIn->copy()->setTime(14, 0),
                    'actor_id' => $users['receptionist']->id,
                ]);
                $room->update(['status' => RoomStatus::Occupied]);
            } else {
                $room->update(['status' => RoomStatus::Reserved]);
            }
        }
    }

    /**
     * @param  Collection<int, VisitorPurpose>  $purposes
     * @param  array<string, User>  $users
     */
    private function visitors($purposes, array $users): void
    {
        if (Visitor::exists()) {
            return;
        }

        foreach ([1, 2, 3, 4, 5] as $index) {
            $status = match ($index) {
                1, 2 => VisitorStatus::CheckedIn,
                3 => VisitorStatus::CheckedOut,
                default => VisitorStatus::Pending,
            };

            $visitor = Visitor::factory()->create([
                'visit_number' => 'VIS-DEMO-'.str_pad((string) $index, 3, '0', STR_PAD_LEFT),
                'full_name' => 'Pengunjung Demo '.$index,
                'purpose_id' => $purposes->get($index - 1)->id,
                'scheduled_at' => today()->subHours($index * 2),
                'status' => $status,
                'checked_in_at' => $status !== VisitorStatus::Pending ? today()->subHours($index) : null,
                'checked_out_at' => $status === VisitorStatus::CheckedOut ? today()->subHours($index - 1) : null,
                'host_name' => $users['admin']->name,
                'host_user_id' => $users['admin']->id,
                'created_by' => $users['receptionist']->id,
            ]);

            $token = Str::random(64);
            VisitorPass::create([
                'visitor_id' => $visitor->id,
                'token' => $token,
                'token_hash' => hash('sha256', $token),
                'issued_at' => $visitor->scheduled_at,
                'expires_at' => $visitor->scheduled_at->copy()->addHours(12),
            ]);

            VisitorLog::create([
                'visitor_id' => $visitor->id,
                'event' => 'registered',
                'actor_id' => $users['receptionist']->id,
                'created_at' => $visitor->scheduled_at,
            ]);

            if ($status !== VisitorStatus::Pending) {
                VisitorLog::create([
                    'visitor_id' => $visitor->id,
                    'event' => 'checked_in',
                    'actor_id' => $users['security']->id,
                    'created_at' => $visitor->checked_in_at,
                ]);
            }
        }

        ActivityLog::create([
            'actor_id' => $users['admin']->id,
            'action' => 'system.seeded',
            'description' => 'Data demo awal berhasil dibuat.',
            'created_at' => now(),
        ]);
    }
}
