<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminCancelReservationRequest;
use App\Http\Requests\AdminReservationIndexRequest;
use App\Models\Reservation;
use App\Models\ReservationAdminAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservationManagementController extends Controller
{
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
            'renter',
            'adminActions.admin',
        ]);

        return view('admin.reservations.show', compact('reservation'));
    }

    public function cancel(AdminCancelReservationRequest $request, Reservation $reservation): RedirectResponse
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

        $message = $result === 'cancelled'
            ? ['success', 'La réservation a été annulée et l’intervention a été enregistrée.']
            : ['error', 'Cette réservation ne peut plus être annulée depuis son statut actuel.'];

        return redirect()
            ->route('admin.reservations.show', $reservation)
            ->with($message[0], $message[1]);
    }
}
