<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isOperational() || $user->hasRole(UserRole::Security);
    }

    public function view(User $user, User $target): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('users.manage');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermissionTo('users.manage');
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasRole(UserRole::SuperAdmin) && $user->id !== $target->id;
    }
}
