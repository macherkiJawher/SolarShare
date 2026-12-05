<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function view(User $user, User $target): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->role === User::ROLE_ADMIN
            && $user->getKey() !== $target->getKey()
            && $target->is_active;
    }

    public function reactivate(User $user, User $target): bool
    {
        return $user->role === User::ROLE_ADMIN && ! $target->is_active;
    }
}
