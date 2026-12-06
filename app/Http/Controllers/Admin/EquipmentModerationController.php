<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminEquipmentIndexRequest;
use App\Http\Requests\RejectEquipmentRequest;
use App\Http\Requests\SetEquipmentUnavailableRequest;
use App\Http\Requests\SuspendEquipmentRequest;
use App\Models\Equipment;
use App\Services\SolarShareNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EquipmentModerationController extends Controller
{
    public function index(AdminEquipmentIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Equipment::with('owner')->withTrashed();

        if (isset($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($equipmentQuery) use ($search): void {
                $equipmentQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhereHas('owner', fn ($ownerQuery) => $ownerQuery
                        ->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%'));
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $equipments = $query->paginate(12)->withQueryString();

        return view('admin.equipment.index', compact('equipments', 'filters'));
    }

    public function show(Equipment $equipment): View
    {
        $this->authorize('moderate', $equipment);
        $equipment->loadMissing(['owner', 'reservations.renter']);

        return view('admin.equipment.show', compact('equipment'));
    }

    public function approve(Equipment $equipment, SolarShareNotificationService $notifications): RedirectResponse
    {
        $result = DB::transaction(function () use ($equipment): string {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize('moderate', $locked);

            if ($locked->status !== Equipment::STATUS_PENDING) {
                return 'invalid';
            }

            $locked->status = Equipment::STATUS_AVAILABLE;
            $locked->moderation_note = null;
            $locked->save();

            return 'approved';
        });

        if ($result === 'approved') {
            $notifications->equipmentApproved($equipment, request()->user());
        }

        return $this->moderationRedirect($result, $equipment, [
            'approved' => ['success', 'L’équipement a été approuvé et publié.'],
            'invalid' => ['error', 'Cet équipement ne peut plus être approuvé depuis son statut actuel.'],
        ]);
    }

    public function reject(
        RejectEquipmentRequest $request,
        Equipment $equipment,
        SolarShareNotificationService $notifications,
    ): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $equipment): string {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize('moderate', $locked);

            if ($locked->status !== Equipment::STATUS_PENDING) {
                return 'invalid';
            }

            $locked->status = Equipment::STATUS_DRAFT;
            $locked->moderation_note = $request->validated('moderation_note');
            $locked->save();

            return 'rejected';
        });

        if ($result === 'rejected') {
            $notifications->equipmentRejected($equipment, $request->user(), $request->validated('moderation_note'));
        }

        return $this->moderationRedirect($result, $equipment, [
            'rejected' => ['success', 'L’équipement a été retourné au propriétaire pour correction.'],
            'invalid' => ['error', 'Seul un équipement en attente peut être retourné pour correction.'],
        ]);
    }

    public function suspend(
        SuspendEquipmentRequest $request,
        Equipment $equipment,
        SolarShareNotificationService $notifications,
    ): RedirectResponse
    {
        $result = DB::transaction(function () use ($request, $equipment): string {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize('moderate', $locked);

            if ($locked->status !== Equipment::STATUS_AVAILABLE) {
                return 'invalid';
            }

            $locked->status = Equipment::STATUS_SUSPENDED;
            $locked->moderation_note = $request->validated('moderation_note');
            $locked->save();

            return 'suspended';
        });

        if ($result === 'suspended') {
            $notifications->equipmentSuspended($equipment, $request->user(), $request->validated('moderation_note'));
        }

        return $this->moderationRedirect($result, $equipment, [
            'suspended' => ['success', 'L’équipement a été suspendu et retiré du catalogue.'],
            'invalid' => ['error', 'Seul un équipement disponible peut être suspendu.'],
        ]);
    }

    public function unavailable(
        SetEquipmentUnavailableRequest $request,
        Equipment $equipment,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $reason = $request->validated('moderation_note');
        $result = DB::transaction(function () use ($equipment, $reason): string {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize('moderate', $locked);

            if ($locked->status !== Equipment::STATUS_AVAILABLE) {
                return 'invalid';
            }

            $locked->status = Equipment::STATUS_UNAVAILABLE;
            $locked->moderation_note = $reason;
            $locked->save();

            return 'unavailable';
        });

        if ($result === 'unavailable') {
            $notifications->equipmentUnavailable($equipment, $request->user(), $reason);
        }

        return $this->moderationRedirect($result, $equipment, [
            'unavailable' => ['success', 'L’équipement est maintenant indisponible.'],
            'invalid' => ['error', 'Seul un équipement disponible peut être rendu indisponible.'],
        ]);
    }

    public function reactivate(Equipment $equipment, SolarShareNotificationService $notifications): RedirectResponse
    {
        $result = DB::transaction(function () use ($equipment): string {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            $this->authorize('moderate', $locked);

            if (! in_array($locked->status, [Equipment::STATUS_SUSPENDED, Equipment::STATUS_UNAVAILABLE], true)) {
                return 'invalid';
            }

            $locked->status = Equipment::STATUS_AVAILABLE;
            $locked->moderation_note = null;
            $locked->save();

            return 'reactivated';
        });

        if ($result === 'reactivated') {
            $notifications->equipmentReactivated($equipment, request()->user());
        }

        return $this->moderationRedirect($result, $equipment, [
            'reactivated' => ['success', 'L’équipement suspendu a été réactivé.'],
            'invalid' => ['error', 'Seul un équipement suspendu ou indisponible peut être réactivé.'],
        ]);
    }

    private function moderationRedirect(string $result, Equipment $equipment, array $messages): RedirectResponse
    {
        [$type, $message] = $messages[$result];

        return redirect()
            ->route('admin.equipment.show', $equipment)
            ->with($type, $message);
    }
}
