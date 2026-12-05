<?php

namespace App\Policies;

use App\Models\Equipment;
use App\Models\User;

class EquipmentPolicy
{
    public function view(?User $user, Equipment $equipment): bool
    {
        return $equipment->status === Equipment::STATUS_AVAILABLE
            || ($user !== null && $user->getKey() === $equipment->owner_id);
    }

    public function update(User $user, Equipment $equipment): bool
    {
        return $user->getKey() === $equipment->owner_id;
    }

    public function delete(User $user, Equipment $equipment): bool
    {
        return $user->getKey() === $equipment->owner_id;
    }

    public function moderate(User $user, Equipment $equipment): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function resubmit(User $user, Equipment $equipment): bool
    {
        return $user->getKey() === $equipment->owner_id
            && $equipment->status === Equipment::STATUS_DRAFT
            && $equipment->moderation_note !== null;
    }
}
