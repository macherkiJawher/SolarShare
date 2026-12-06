<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use App\Models\Equipment;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function viewAdmin(User $user, Reservation $reservation): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function cancelAdmin(User $user, Reservation $reservation): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function acceptAdmin(User $user, Reservation $reservation): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function rejectAdmin(User $user, Reservation $reservation): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function completeAdmin(User $user, Reservation $reservation): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function view(User $user, Reservation $reservation): bool
    {
        return $this->isRenter($user, $reservation)
            || $this->ownsEquipment($user, $reservation);
    }

    public function create(User $user, Equipment $equipment): bool
    {
        return ! $equipment->trashed()
            && $equipment->status === Equipment::STATUS_AVAILABLE
            && (string) $equipment->owner_id !== (string) $user->getKey();
    }

    public function accept(User $user, Reservation $reservation): bool
    {
        return ! $this->isRenter($user, $reservation)
            && $this->ownsEquipment($user, $reservation);
    }

    public function reject(User $user, Reservation $reservation): bool
    {
        return ! $this->isRenter($user, $reservation)
            && $this->ownsEquipment($user, $reservation);
    }

    public function cancel(User $user, Reservation $reservation): bool
    {
        return $this->isRenter($user, $reservation);
    }

    private function isRenter(User $user, Reservation $reservation): bool
    {
        return (string) $reservation->renter_id === (string) $user->getKey();
    }

    private function ownsEquipment(User $user, Reservation $reservation): bool
    {
        return (string) $reservation->equipment->owner_id === (string) $user->getKey();
    }
}
