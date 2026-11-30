<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Reservation;
use App\Models\User;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(...array_map(
            fn (string $value): UserRole => UserRole::from($value),
            UserRole::staffValues(),
        ));
    }

    public function view(User $user, Reservation $reservation): bool
    {
        if ($this->viewAny($user)) {
            return true;
        }

        return $user->hasRole(UserRole::Guest) && $reservation->guest?->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('reservations.manage');
    }

    public function update(User $user, Reservation $reservation): bool
    {
        return $user->hasPermissionTo('reservations.manage');
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $user->hasPermissionTo('reservations.manage');
    }

    public function checkIn(User $user, Reservation $reservation): bool
    {
        return $user->hasPermissionTo('reservations.check_in')
            || ($user->hasRole(UserRole::Guest) && $reservation->guest?->user_id === $user->id);
    }

    public function checkOut(User $user, Reservation $reservation): bool
    {
        return $user->hasPermissionTo('reservations.check_out')
            || ($user->hasRole(UserRole::Guest) && $reservation->guest?->user_id === $user->id);
    }
}
