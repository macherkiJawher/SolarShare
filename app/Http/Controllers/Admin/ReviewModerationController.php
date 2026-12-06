<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReviewIndexRequest;
use App\Http\Requests\HideReviewRequest;
use App\Http\Requests\PublishReviewRequest;
use App\Models\Review;
use App\Services\SolarShareNotificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function index(AdminReviewIndexRequest $request): View
    {
        $filters = $request->validated();
        $query = Review::query()->with([
            'equipment:id,name',
            'reviewer:id,name',
        ]);

        if (isset($filters['q'])) {
            $search = $filters['q'];
            $query->where(function (Builder $reviewQuery) use ($search): void {
                $reviewQuery
                    ->where('comment', 'like', '%'.$search.'%')
                    ->orWhereHas('equipment', fn (Builder $equipmentQuery) => $equipmentQuery
                        ->where('name', 'like', '%'.$search.'%'))
                    ->orWhereHas('reviewer', fn (Builder $reviewerQuery) => $reviewerQuery
                        ->where('name', 'like', '%'.$search.'%'));
            });
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $reviews = $query->latest()->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('filters', 'reviews'));
    }

    public function show(Review $review): View
    {
        $this->authorize('view', $review);
        $review->load(['equipment:id,name,owner_id', 'reviewer:id,name', 'reservation']);

        return view('admin.reviews.show', compact('review'));
    }

    public function publish(
        PublishReviewRequest $request,
        Review $review,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $note = $request->validated('moderation_note');
        $changed = DB::transaction(function () use ($review, $note): bool {
            $lockedReview = Review::query()
                ->whereKey($review->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('publish', $lockedReview);

            if ($lockedReview->status === Review::STATUS_PUBLISHED) {
                return false;
            }

            $lockedReview->status = Review::STATUS_PUBLISHED;
            $lockedReview->moderation_note = $note;
            $lockedReview->save();

            return true;
        });

        if ($changed) {
            $notifications->reviewPublished($review->fresh());
        }

        return redirect()
            ->route('admin.reviews.show', $review)
            ->with(
                $changed ? 'success' : 'status',
                $changed ? 'L’avis a été publié.' : 'Cet avis est déjà publié.',
            );
    }

    public function hide(
        HideReviewRequest $request,
        Review $review,
        SolarShareNotificationService $notifications,
    ): RedirectResponse {
        $note = $request->validated('moderation_note');
        $changed = DB::transaction(function () use ($review, $note): bool {
            $lockedReview = Review::query()
                ->whereKey($review->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            Gate::authorize('hide', $lockedReview);

            if ($lockedReview->status === Review::STATUS_HIDDEN) {
                return false;
            }

            $lockedReview->status = Review::STATUS_HIDDEN;
            $lockedReview->moderation_note = $note;
            $lockedReview->save();

            return true;
        });

        if ($changed) {
            $notifications->reviewHidden($review->fresh());
        }

        return redirect()
            ->route('admin.reviews.show', $review)
            ->with(
                $changed ? 'success' : 'status',
                $changed ? 'L’avis a été masqué.' : 'Cet avis est déjà masqué.',
            );
    }
}
