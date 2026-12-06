<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function create(User $user, Reservation $reservation): bool
    {
        $equipment = $reservation->equipment;

        return $reservation->status === Reservation::STATUS_COMPLETED
            && (string) $reservation->renter_id === (string) $user->getKey()
            && $equipment !== null
            && (string) $equipment->owner_id !== (string) $user->getKey()
            && ! $reservation->review()->exists();
    }

    public function viewAny(User $user): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function view(User $user, Review $review): bool
    {
        return $user->role === User::ROLE_ADMIN;
    }

    public function publish(User $user, Review $review): bool
    {
        return $user->role === User::ROLE_ADMIN
            && in_array($review->status, [
                Review::STATUS_PENDING,
                Review::STATUS_HIDDEN,
                Review::STATUS_PUBLISHED,
            ], true);
    }

    public function hide(User $user, Review $review): bool
    {
        return $user->role === User::ROLE_ADMIN
            && in_array($review->status, [
                Review::STATUS_PUBLISHED,
                Review::STATUS_HIDDEN,
            ], true);
    }
}
