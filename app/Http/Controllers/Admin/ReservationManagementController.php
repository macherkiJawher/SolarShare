<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReservationActionRequest;
use App\Http\Requests\AdminCancelReservationRequest;
use App\Http\Requests\AdminReservationIndexRequest;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\ReservationAdminAction;
use App\Services\SolarShareNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationManagementController extends Controller
{
    public function accept(
        AdminReservationActionRequest $request,
        Reservation $reservation,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $reason = $request->validated('reason');
        $result = DB::transaction(function () use ($request, $reservation, $reason): string {
            $locked = $this->lockReservationWithEquipment($reservation);
            Gate::authorize('acceptAdmin', $locked);

            if ($locked->status !== Reservation::STATUS_PENDING) {
                return 'invalid';
            }

            $equipment = $locked->equipment;
            if ($equipment->trashed() || $equipment->status !== Equipment::STATUS_AVAILABLE) {
                return 'unavailable';
            }

            $hasOverlap = Reservation::query()
                ->where('equipment_id', $equipment->getKey())
                ->where('status', Reservation::STATUS_ACCEPTED)
                ->whereDate('start_date', '<', $locked->end_date->toDateString())
                ->whereDate('end_date', '>', $locked->start_date->toDateString())
                ->whereKeyNot($locked->getKey())
                ->exists();

            if ($hasOverlap) {
                return 'overlap';
            }

            $locked->status = Reservation::STATUS_ACCEPTED;
            $locked->save();
            $this->recordAdminAction($locked, $request, ReservationAdminAction::ACTION_ACCEPTED, $reason);

            return 'accepted';
        });

        if ($result === 'accepted') {
            $notifications->reservationAcceptedByAdmin($reservation, $request->user());
        }

        return $this->reservationActionRedirect($reservation, $result, [
            'accepted' => ['success', 'La réservation a été acceptée.'],
            'invalid' => ['error', 'Seule une réservation en attente peut être acceptée.'],
            'unavailable' => ['error', 'L’équipement n’est pas disponible; la réservation ne peut pas être acceptée.'],
            'overlap' => ['error', 'Une réservation acceptée chevauche déjà cette période.'],
        ]);
    }

    public function reject(
        AdminReservationActionRequest $request,
        Reservation $reservation,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $reason = $request->validated('reason');
        $result = DB::transaction(function () use ($request, $reservation, $reason): string {
            $locked = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('rejectAdmin', $locked);

            if ($locked->status !== Reservation::STATUS_PENDING) {
                return 'invalid';
            }

            $locked->status = Reservation::STATUS_REJECTED;
            $locked->save();
            $this->recordAdminAction($locked, $request, ReservationAdminAction::ACTION_REJECTED, $reason);

            return 'rejected';
        });

        if ($result === 'rejected') {
            $notifications->reservationRejectedByAdmin($reservation, $request->user());
        }

        return $this->reservationActionRedirect($reservation, $result, [
            'rejected' => ['success', 'La réservation a été refusée.'],
            'invalid' => ['error', 'Seule une réservation en attente peut être refusée.'],
        ]);
    }

    public function complete(
        AdminReservationActionRequest $request,
        Reservation $reservation,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $reason = $request->validated('reason');
        $result = DB::transaction(function () use ($request, $reservation, $reason): string {
            $locked = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('completeAdmin', $locked);

            if (
                $locked->status !== Reservation::STATUS_ACCEPTED
                || $locked->end_date->toDateString() > today()->toDateString()
            ) {
                return 'invalid';
            }

            $locked->status = Reservation::STATUS_COMPLETED;
            $locked->save();
            $this->recordAdminAction($locked, $request, ReservationAdminAction::ACTION_COMPLETED, $reason);

            return 'completed';
        });

        if ($result === 'completed') {
            $notifications->reservationCompletedByAdmin($reservation, $request->user());
        }

        return $this->reservationActionRedirect($reservation, $result, [
            'completed' => ['success', 'La réservation a été marquée comme terminée.'],
            'invalid' => ['error', 'Seule une réservation acceptée dont la période est terminée peut être clôturée.'],
        ]);
    }

    public function index(AdminReservationIndexRequest $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $filters = $request->validated();
        $query = Reservation::query()
            ->with(['equipment.owner', 'renter']);

        if (isset($filters['q'])) {
            $search = $filters['q'];
            $query->where(function (Builder $reservationQuery) use ($search): void {
                $reservationQuery
                    ->whereHas('renter', fn (Builder $renterQuery) => $renterQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'))
                    ->orWhereHas('equipment', fn (Builder $equipmentQuery) => $equipmentQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%'));
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['start_date'])) {
            $query->whereDate('start_date', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->whereDate('end_date', '<=', $filters['end_date']);
        }

        if (($filters['sort'] ?? 'newest') === 'oldest') {
            $query->orderBy('created_at')->orderBy('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $reservations = $query->paginate(12)->withQueryString();
        $counts = Reservation::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $counts = [
            'total' => Reservation::count(),
            'PENDING' => (int) ($counts['PENDING'] ?? 0),
            'ACCEPTED' => (int) ($counts['ACCEPTED'] ?? 0),
            'REJECTED' => (int) ($counts['REJECTED'] ?? 0),
            'CANCELLED' => (int) ($counts['CANCELLED'] ?? 0),
            'COMPLETED' => (int) ($counts['COMPLETED'] ?? 0),
        ];

        return view('admin.reservations.index', compact('reservations', 'filters', 'counts'));
    }

    public function show(Reservation $reservation): View
    {
        Gate::authorize('viewAdmin', $reservation);
        $reservation->load([
            'equipment.owner',
            'renter' => fn (Relation $renterQuery) => $this->addRenterStatistics($renterQuery),
            'adminActions.admin',
        ]);

        return view('admin.reservations.show', compact('reservation'));
    }

    public function cancel(
        AdminCancelReservationRequest $request,
        Reservation $reservation,
        SolarShareNotificationService $notifications,
    ): RedirectResponse
    {
        Gate::authorize('cancelAdmin', $reservation);

        $result = DB::transaction(function () use ($request, $reservation): string {
            $locked = Reservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::authorize('cancelAdmin', $locked);

            $cancellable = $locked->status === Reservation::STATUS_PENDING
                || (
                    $locked->status === Reservation::STATUS_ACCEPTED
                    && $locked->start_date->toDateString() > today()->toDateString()
                );

            if (! $cancellable) {
                return 'invalid';
            }

            $locked->status = Reservation::STATUS_CANCELLED;
            $locked->save();

            $locked->adminActions()->create([
                'admin_id' => $request->user()->getKey(),
                'action' => ReservationAdminAction::ACTION_CANCELLED,
                'reason' => $request->validated()['reason'],
            ]);

            return 'cancelled';
        });

        if ($result === 'cancelled') {
            $notifications->reservationCancelledByAdmin($reservation, $request->user());
        }

        $message = $result === 'cancelled'
            ? ['success', 'La réservation a été annulée et l’intervention a été enregistrée.']
            : ['error', 'Cette réservation ne peut plus être annulée depuis son statut actuel.'];

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with($message[0], $message[1]);
    }

    private function lockReservationWithEquipment(Reservation $reservation): Reservation
    {
        $locked = Reservation::query()
            ->whereKey($reservation->getKey())
            ->lockForUpdate()
            ->firstOrFail();
        $equipment = Equipment::withTrashed()
            ->whereKey($locked->equipment_id)
            ->lockForUpdate()
            ->firstOrFail();
        $locked->setRelation('equipment', $equipment);

        return $locked;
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
                ->where('status', \App\Models\Review::STATUS_PUBLISHED),
        ]);
    }

    private function recordAdminAction(
        Reservation $reservation,
        \Illuminate\Http\Request $request,
        string $action,
        string $reason,
    ): void {
        $reservation->adminActions()->create([
            'admin_id' => $request->user()->getKey(),
            'action' => $action,
            'reason' => $reason,
        ]);
    }

    private function reservationActionRedirect(Reservation $reservation, string $result, array $messages): RedirectResponse
    {
        [$type, $message] = $messages[$result];

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with($type, $message);
    }
}
