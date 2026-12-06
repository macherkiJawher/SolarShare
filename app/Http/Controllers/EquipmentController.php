<?php

namespace App\Http\Controllers;

use App\Http\Requests\EquipmentIndexRequest;
use App\Http\Requests\StoreEquipmentRequest;
use App\Http\Requests\UpdateEquipmentRequest;
use App\Models\Equipment;
use App\Models\Review;
use App\Services\SolarShareNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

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

    public function store(StoreEquipmentRequest $request, SolarShareNotificationService $notifications): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);
        $imagePath = $image ? $this->storeImage($image) : null;

        try {
            $equipment = DB::transaction(fn (): Equipment => $request->user()->equipments()->create(array_merge($data, [
                'image' => $imagePath,
                'status' => Equipment::STATUS_PENDING,
            ])));
        } catch (Throwable $exception) {
            if ($imagePath !== null && ! Storage::disk('public')->delete($imagePath)) {
                Log::warning('Unable to remove a newly uploaded SolarShare equipment image after creation failed.', [
                    'image_path' => $imagePath,
                ]);
            }

            throw $exception;
        }

        $notifications->equipmentSubmitted($equipment);

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été ajouté et est en attente de validation.');
    }

    public function show(Equipment $equipment): View
    {
        $this->authorize('view', $equipment);

        $ratingCounts = $equipment->reviews()
            ->where('status', Review::STATUS_PUBLISHED)
            ->selectRaw('rating, COUNT(*) as review_count')
            ->groupBy('rating')
            ->pluck('review_count', 'rating');
        $ratingDistribution = collect(range(1, 5))
            ->mapWithKeys(fn (int $rating): array => [$rating => (int) $ratingCounts->get($rating, 0)]);
        $reviewCount = $ratingDistribution->sum();
        $ratingTotal = 0;

        foreach ($ratingDistribution as $rating => $count) {
            $ratingTotal += $rating * $count;
        }

        $averageRating = $reviewCount > 0 ? $ratingTotal / $reviewCount : null;
        $reviews = $equipment->reviews()
            ->where('status', Review::STATUS_PUBLISHED)
            ->with('reviewer:id,name')
            ->latest()
            ->paginate(10);

        return view('equipment.show', compact(
            'equipment',
            'averageRating',
            'ratingDistribution',
            'reviewCount',
            'reviews',
        ));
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
        $newImagePath = null;
        if ($image instanceof UploadedFile) {
            $newImagePath = $this->storeImage($image);
            $data['image'] = $newImagePath;
        }

        try {
            DB::transaction(function () use ($equipment, $data): void {
                $equipment->fill($data);
                $equipment->save();
            });
        } catch (Throwable $exception) {
            if ($newImagePath !== null && ! Storage::disk('public')->delete($newImagePath)) {
                Log::warning('Unable to remove a newly uploaded SolarShare equipment image after an update failure.', [
                    'equipment_id' => $equipment->getKey(),
                    'image_path' => $newImagePath,
                ]);
            }

            throw $exception;
        }

        if ($previousImage !== $equipment->image) {
            $this->deleteUnusedImage($previousImage, $equipment);
        }

        return redirect()
            ->route('equipment.mine')
            ->with('success', 'Votre équipement a été mis à jour.');
    }

    public function resubmit(Equipment $equipment, SolarShareNotificationService $notifications): RedirectResponse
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

        $notifications->equipmentSubmitted($equipment);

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
        $path = $image->store('equipments', 'public');

        if ($path === false) {
            throw new RuntimeException('Impossible d’enregistrer l’image de cet équipement.');
        }

        return $path;
    }

    private function deleteUnusedImage(?string $path, Equipment $equipment): void
    {
        if ($path === null
            || (! str_starts_with($path, 'equipments/')
                && ! str_starts_with($path, 'equipment-images/'))) {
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
