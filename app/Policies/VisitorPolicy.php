<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Visitor;

class VisitorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::Admin, UserRole::Receptionist, UserRole::Security);
    }

    public function view(User $user, Visitor $visitor): bool
    {
        return $this->viewAny($user) || ($user->hasRole(UserRole::Visitor) && $visitor->host_user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('visitors.manage');
    }

    public function update(User $user, Visitor $visitor): bool
    {
        return $user->hasPermissionTo('visitors.manage');
    }

    public function checkIn(User $user, Visitor $visitor): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::Admin, UserRole::Receptionist, UserRole::Security);
    }

    public function checkOut(User $user, Visitor $visitor): bool
    {
        return $this->checkIn($user, $visitor);
    }

    public function delete(User $user, Visitor $visitor): bool
    {
        return $user->hasRole(UserRole::SuperAdmin, UserRole::Admin);
    }
}
