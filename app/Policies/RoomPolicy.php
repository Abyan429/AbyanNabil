<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Room;
use App\Models\User;

class RoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(...array_map(
            fn (string $value): UserRole => UserRole::from($value),
            UserRole::staffValues(),
        ));
    }

    public function view(User $user, Room $room): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('rooms.manage');
    }

    public function update(User $user, Room $room): bool
    {
        return $user->hasPermissionTo('rooms.manage');
    }

    public function delete(User $user, Room $room): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::Admin);
    }
}
