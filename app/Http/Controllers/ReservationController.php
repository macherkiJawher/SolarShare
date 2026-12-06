<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReservationIndexRequest;
use App\Http\Requests\StoreReservationRequest;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\Review;
use App\Services\SolarShareNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use LogicException;
use Carbon\CarbonImmutable;

class ReservationController extends Controller
{
    private const MAX_TOTAL_CENTS = 9_999_999_999;

    public function index(ReservationIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = $request->user()
            ->reservations()
            ->with(['equipment.owner']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $reservations = $query->latest()->paginate(12)->withQueryString();

        return view('reservations.index', compact('reservations', 'filters'));
    }

    public function received(ReservationIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Reservation::query()
            ->whereHas('equipment', fn (Builder $equipmentQuery) => $equipmentQuery
                ->where('owner_id', $request->user()->getAuthIdentifier()))
            ->with([
                'equipment.owner',
                'renter' => fn (Relation $renterQuery) => $this->addRenterStatistics($renterQuery),
            ]);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $reservations = $query->latest()->paginate(12)->withQueryString();

        return view('reservations.received', compact('reservations', 'filters'));
    }

    public function create(Equipment $equipment): View
    {
        $this->authorize('create', [Reservation::class, $equipment]);
        $equipment->load('owner');

        return view('reservations.create', compact('equipment'));
    }

    public function store(
        StoreReservationRequest $request,
        Equipment $equipment,
        SolarShareNotificationService $notifications,
    ): RedirectResponse
    {
        $data = $request->validated();

        $reservation = DB::transaction(function () use ($request, $equipment, $data): Reservation {
            $lockedEquipment = Equipment::query()
                ->whereKey($equipment->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('create', [Reservation::class, $lockedEquipment]);

            $days = (int) CarbonImmutable::parse($data['start_date'])
                ->diffInDays(CarbonImmutable::parse($data['end_date']));
            $dailyPriceCents = $this->decimalToCents($lockedEquipment->daily_price);
            $totalPriceCents = $dailyPriceCents * $days;

            if ($days < 1 || $totalPriceCents > self::MAX_TOTAL_CENTS) {
                throw ValidationException::withMessages([
                    'end_date' => 'La durée demandée dépasse le montant maximal autorisé pour une réservation.',
                ]);
            }

            $reservation = $request->user()->reservations()->make([
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'daily_price' => $lockedEquipment->daily_price,
                'total_price' => $this->centsToDecimal($totalPriceCents),
                'status' => Reservation::STATUS_PENDING,
                'message' => $data['message'] ?? null,
            ]);
            $reservation->equipment()->associate($lockedEquipment);
            $reservation->save();

            return $reservation;
        });

        $notifications->reservationRequested($reservation);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Votre demande de réservation a été envoyée au propriétaire.');
    }

    public function show(Reservation $reservation): View
    {
        $this->authorize('view', $reservation);
        $reservation->load([
            'equipment.owner',
            'renter' => fn (Relation $renterQuery) => $this->addRenterStatistics($renterQuery),
            'review',
        ]);

        return view('reservations.show', compact('reservation'));
    }

    public function accept(Reservation $reservation, SolarShareNotificationService $notifications): RedirectResponse
    {
        $result = DB::transaction(function () use ($reservation): string {
            $lockedReservation = $this->lockReservationWithEquipment($reservation);
            Gate::authorize('accept', $lockedReservation);

            if ($lockedReservation->status !== Reservation::STATUS_PENDING) {
                return 'not_pending';
            }

            $equipment = $lockedReservation->equipment;
            if ($equipment->trashed() || $equipment->status !== Equipment::STATUS_AVAILABLE) {
                return 'unavailable';
            }

            $hasOverlap = Reservation::query()
                ->where('equipment_id', $equipment->getKey())
                ->where('status', Reservation::STATUS_ACCEPTED)
                ->whereDate('start_date', '<', $lockedReservation->end_date->toDateString())
                ->whereDate('end_date', '>', $lockedReservation->start_date->toDateString())
                ->whereKeyNot($lockedReservation->getKey())
                ->exists();

            if ($hasOverlap) {
                return 'overlap';
            }

            $lockedReservation->status = Reservation::STATUS_ACCEPTED;
            $lockedReservation->save();

            return 'accepted';
        });

        if ($result !== 'accepted') {
            $message = match ($result) {
                'not_pending' => 'Cette demande n’est plus en attente et ne peut pas être traitée.',
                'unavailable' => 'Cet équipement n’est plus disponible; la demande ne peut pas être acceptée.',
                'overlap' => 'Une autre réservation acceptée chevauche déjà cette période.',
                default => throw new LogicException('Unexpected reservation acceptance result.'),
            };

            return redirect()->route('reservations.show', $reservation)->with('error', $message);
        }

        $notifications->reservationAccepted($reservation);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'La demande de réservation a été acceptée.');
    }

    public function reject(Reservation $reservation, SolarShareNotificationService $notifications): RedirectResponse
    {
        $result = DB::transaction(function () use ($reservation): string {
            $lockedReservation = $this->lockReservationWithEquipment($reservation);
            Gate::authorize('reject', $lockedReservation);

            if ($lockedReservation->status !== Reservation::STATUS_PENDING) {
                return 'not_pending';
            }

            $lockedReservation->status = Reservation::STATUS_REJECTED;
            $lockedReservation->save();

            return 'rejected';
        });

        if ($result === 'not_pending') {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', 'Seule une demande en attente peut être refusée.');
        }

        $notifications->reservationRejected($reservation);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'La demande de réservation a été refusée.');
    }

    public function cancel(Reservation $reservation, SolarShareNotificationService $notifications): RedirectResponse
    {
        $result = DB::transaction(function () use ($reservation): string {
            $lockedReservation = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('cancel', $lockedReservation);

            if ($lockedReservation->status === Reservation::STATUS_PENDING) {
                $lockedReservation->status = Reservation::STATUS_CANCELLED;
                $lockedReservation->save();

                return 'cancelled';
            }

            if (
                $lockedReservation->status === Reservation::STATUS_ACCEPTED
                && $lockedReservation->start_date->toDateString() > today()->toDateString()
            ) {
                $lockedReservation->status = Reservation::STATUS_CANCELLED;
                $lockedReservation->save();

                return 'cancelled';
            }

            return 'not_cancellable';
        });

        if ($result === 'not_cancellable') {
            return redirect()
                ->route('reservations.show', $reservation)
                ->with('error', 'Cette réservation ne peut plus être annulée selon son statut ou sa date de début.');
        }

        $notifications->reservationCancelledByRenter($reservation);

        return redirect()
            ->route('reservations.show', $reservation)
            ->with('success', 'Votre réservation a été annulée.');
    }

    private function lockReservationWithEquipment(Reservation $reservation): Reservation
    {
        $lockedReservation = Reservation::query()
            ->whereKey($reservation->getKey())
            ->lockForUpdate()
            ->firstOrFail();
        $equipment = Equipment::withTrashed()
            ->whereKey($lockedReservation->equipment_id)
            ->lockForUpdate()
            ->firstOrFail();

        $lockedReservation->setRelation('equipment', $equipment);

        return $lockedReservation;
    }

    private function addRenterStatistics(Relation $query): void
    {
        $query->withCount([
            'reservations',
            'reservations as completed_reservations_count' => fn (Builder $reservations) => $reservations
                ->where('status', Reservation::STATUS_COMPLETED),
            'reservations as cancelled_reservations_count' => fn (Builder $reservations) => $reservations
                ->where('status', Reservation::STATUS_CANCELLED),
            'reviews as published_reviews_count' => fn (Builder $reviews) => $reviews
                ->where('status', Review::STATUS_PUBLISHED),
        ]);
    }

    private function decimalToCents(string $amount): int
    {
        [$units, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $units * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
