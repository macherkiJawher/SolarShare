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
}
