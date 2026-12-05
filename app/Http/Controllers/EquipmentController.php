<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentIndexRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class EquipmentController extends Controller
{
    public function index(EquipmentIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Equipment::query()->where('status', Equipment::STATUS_AVAILABLE);

        if (isset($filters['q'])) {
            $search = $filters['q'];
            $query->where(function ($equipmentQuery) use ($search): void {
                $equipmentQuery
                    ->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['location'])) {
            $query->where('location', 'like', '%'.$filters['location'].'%');
        }

        if (isset($filters['min_price'])) {
            $query->where('daily_price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('daily_price', '<=', $filters['max_price']);
        }

        if (isset($filters['min_power_watt'])) {
            $query->where('power_watt', '>=', $filters['min_power_watt']);
        }

        if (isset($filters['max_power_watt'])) {
            $query->where('power_watt', '<=', $filters['max_power_watt']);
        }

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderBy('daily_price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('daily_price')->orderByDesc('id'),
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $equipments = $query->paginate(12)->withQueryString();

        return view('equipment.index', compact('equipments', 'filters'));
    }

    public function mine(Request $request): View
    {
        $equipments = $request->user()->equipments()->latest()->paginate(12);

        return view('equipment.mine', compact('equipments'));
    }

    public function create(): View
    {
        return view('equipment.create', ['equipment' => null]);
    }

    public function store(StoreEquipmentRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $equipment = $request->user()->equipments()->create(array_merge($data, [
            'image' => $image ? $this->storeImage($image) : null,
            'status' => Equipment::STATUS_PENDING,
        ]));

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été ajouté et est en attente de validation.');
    }

    public function show(Equipment $equipment): View
    {
        $this->authorize('view', $equipment);

        return view('equipment.show', compact('equipment'));
    }

    public function edit(Equipment $equipment): View
    {
        $this->authorize('update', $equipment);

        return view('equipment.edit', compact('equipment'));
    }

    public function update(UpdateEquipmentRequest $request, Equipment $equipment): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);

        $previousImage = $equipment->image;
        if ($image instanceof UploadedFile) {
            $data['image'] = $this->storeImage($image);
        }

        $equipment->fill($data);
        $equipment->save();

        if ($previousImage !== $equipment->image) {
            $this->deleteUnusedImage($previousImage, $equipment);
        }

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été mis à jour.');
    }

    public function resubmit(Equipment $equipment): RedirectResponse
    {
        $this->authorize('resubmit', $equipment);

        DB::transaction(function () use ($equipment): void {
            $locked = Equipment::query()->whereKey($equipment->getKey())->lockForUpdate()->firstOrFail();
            abort_unless(
                $locked->status === Equipment::STATUS_DRAFT
                    && $locked->moderation_note !== null,
                422
            );
            $locked->status = Equipment::STATUS_PENDING;
            $locked->save();
        });

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été soumis à nouveau pour validation.');
    }

    public function destroy(Equipment $equipment): RedirectResponse
    {
        $this->authorize('delete', $equipment);
        $equipment->delete();

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été archivé.');
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('equipment-images', 'public');

        if ($path === false) {
            throw new RuntimeException('Impossible d’enregistrer l’image de cet équipement.');
        }

        return $path;
    }

    private function deleteUnusedImage(?string $path, Equipment $equipment): void
    {
        if ($path === null || ! str_starts_with($path, 'equipment-images/')) {
            return;
        }

        $isReferenced = Equipment::withTrashed()
            ->where('image', $path)
            ->whereKeyNot($equipment->getKey())
            ->exists();

        if (! $isReferenced && ! Storage::disk('public')->delete($path)) {
            Log::warning('Unable to remove a replaced SolarShare equipment image.', [
                'equipment_id' => $equipment->getKey(),
                'image_path' => $path,
            ]);
        }
    }
}
