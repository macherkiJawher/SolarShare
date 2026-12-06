<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Reservation $reservation): RedirectResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($request, $reservation, $data): void {
                $lockedReservation = Reservation::query()
                    ->with('equipment')
                    ->whereKey($reservation->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::authorize('create', [Review::class, $lockedReservation]);

                $lockedReservation->review()->create([
                    'equipment_id' => $lockedReservation->equipment_id,
                    'reviewer_id' => $request->user()->getKey(),
                    'rating' => $data['rating'],
                    'comment' => $data['comment'] ?? null,
                    'status' => Review::STATUS_PENDING,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'rating' => 'Un avis existe déjà pour cette réservation.',
            ]);
        }

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Votre avis a été envoyé et sera publié après modération.');
    }
}
