<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_renter_can_submit_one_review_for_a_completed_reservation_using_server_side_ids(): void
    {
        [$owner, $renter, $equipment, $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);
        $otherUser = $this->user();
        $otherEquipment = Equipment::factory()->create();

        $this->actingAs($renter)
            ->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Votre avis sur cet équipement')
            ->assertSee(route('reservations.reviews.store', $reservation));

        $this->post(route('reservations.reviews.store', $reservation), [
            'rating' => 5,
            'comment' => 'Équipement fiable et facile à utiliser.',
            'reservation_id' => 99999,
            'equipment_id' => $otherEquipment->getKey(),
            'reviewer_id' => $otherUser->getKey(),
            'status' => Review::STATUS_PUBLISHED,
        ])
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success');

        $review = Review::query()->firstOrFail();
        $this->assertSame($reservation->getKey(), $review->reservation_id);
        $this->assertSame($equipment->getKey(), $review->equipment_id);
        $this->assertSame($renter->getKey(), $review->reviewer_id);
        $this->assertSame(5, $review->rating);
        $this->assertSame('Équipement fiable et facile à utiliser.', $review->comment);
        $this->assertSame(Review::STATUS_PENDING, $review->status);
        $this->assertNull($review->moderation_note);
        $this->assertCount(0, $renter->notifications);
    }

    public function test_review_form_is_denied_to_other_users_for_incomplete_reservations_and_for_owners(): void
    {
        [$owner, $renter, , $completed] = $this->reservation(Reservation::STATUS_COMPLETED);
        $pending = $this->reservation(Reservation::STATUS_PENDING)[3];

        $this->actingAs($this->user())
            ->post(route('reservations.reviews.store', $completed), ['rating' => 4])
            ->assertForbidden();

        $this->actingAs($renter)
            ->post(route('reservations.reviews.store', $pending), ['rating' => 4])
            ->assertForbidden();

        $ownerReservation = $this->reservation(
            Reservation::STATUS_COMPLETED,
            owner: $owner,
            renter: $owner,
        )[3];
        $this->actingAs($owner)
            ->post(route('reservations.reviews.store', $ownerReservation), ['rating' => 4])
            ->assertForbidden();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_a_reservation_cannot_receive_a_second_review(): void
    {
        [, $renter, , $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);
        $this->createReview($reservation);

        $this->actingAs($renter)
            ->post(route('reservations.reviews.store', $reservation), ['rating' => 3])
            ->assertForbidden();

        $duplicateRejected = false;
        try {
            $this->createReview($reservation);
        } catch (QueryException) {
            $duplicateRejected = true;
        }

        $this->assertTrue($duplicateRejected, 'The unique reservation constraint must reject duplicate reviews.');
        $this->assertDatabaseCount('reviews', 1);
    }

    public function test_review_rating_and_comment_are_validated(): void
    {
        [, $renter, , $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);

        foreach ([0, 6] as $rating) {
            $this->actingAs($renter)
                ->from(route('reservations.show', $reservation))
                ->post(route('reservations.reviews.store', $reservation), ['rating' => $rating])
                ->assertRedirect(route('reservations.show', $reservation))
                ->assertSessionHasErrors('rating');
        }

        $this->from(route('reservations.show', $reservation))
            ->post(route('reservations.reviews.store', $reservation), [
                'rating' => 4,
                'comment' => str_repeat('a', 2001),
            ])
            ->assertSessionHasErrors('comment');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_public_equipment_page_only_shows_published_reviews_and_calculates_statistics_from_them(): void
    {
        [$owner, , $equipment, $publishedFive] = $this->reservation(Reservation::STATUS_COMPLETED);
        $equipment->update(['status' => Equipment::STATUS_AVAILABLE]);
        $publishedFive = $this->createReview($publishedFive, [
            'rating' => 5,
            'comment' => 'Commentaire public autorisé.',
            'status' => Review::STATUS_PUBLISHED,
        ]);
        $publishedThreeReservation = $this->reservation(
            Reservation::STATUS_COMPLETED,
            owner: $owner,
            equipment: $equipment,
        )[3];
        $this->createReview($publishedThreeReservation, [
            'rating' => 3,
            'status' => Review::STATUS_PUBLISHED,
        ]);
        $pendingReservation = $this->reservation(
            Reservation::STATUS_COMPLETED,
            owner: $owner,
            equipment: $equipment,
        )[3];
        $this->createReview($pendingReservation, [
            'rating' => 1,
            'comment' => 'Contenu en attente privé.',
            'status' => Review::STATUS_PENDING,
        ]);
        $hiddenReservation = $this->reservation(
            Reservation::STATUS_COMPLETED,
            owner: $owner,
            equipment: $equipment,
        )[3];
        $this->createReview($hiddenReservation, [
            'rating' => 1,
            'comment' => 'Contenu masqué privé.',
            'status' => Review::STATUS_HIDDEN,
        ]);

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('Commentaire public autorisé.')
            ->assertDontSee('Contenu en attente privé.')
            ->assertDontSee('Contenu masqué privé.')
            ->assertDontSee($publishedFive->reviewer->email)
            ->assertViewHas('reviewCount', 2)
            ->assertViewHas('averageRating', 4.0)
            ->assertViewHas('ratingDistribution', fn ($distribution) => $distribution->get(5) === 1
                && $distribution->get(3) === 1
                && $distribution->get(1) === 0);
    }

    public function test_equipment_page_shows_an_empty_reviews_state_when_no_reviews_are_published(): void
    {
        $equipment = Equipment::factory()->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee('Aucune évaluation publiée pour le moment.')
            ->assertSee('Pas encore d’avis publié pour cet équipement.')
            ->assertViewHas('averageRating', null)
            ->assertViewHas('reviewCount', 0);
    }

    public function test_review_moderation_is_available_only_to_administrators(): void
    {
        $review = $this->createReview($this->reservation(Reservation::STATUS_COMPLETED)[3]);

        $this->get(route('admin.reviews.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reviews.show', $review))->assertRedirect(route('login'));

        $this->actingAs($this->user())
            ->get(route('admin.reviews.index'))
            ->assertForbidden();
        $this->patch(route('admin.reviews.publish', $review))
            ->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee($review->equipment->name)
            ->assertSee($review->reviewer->name);

        $this->get(route('admin.reviews.show', $review))
            ->assertOk()
            ->assertSee('Décision')
            ->assertSee($review->comment);
    }

    public function test_admin_can_publish_hide_and_republish_without_duplicate_notifications_for_repeated_actions(): void
    {
        [, $renter, , $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);
        $review = $this->createReview($reservation);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.reviews.publish', $review), ['moderation_note' => 'Contenu vérifié.'])
            ->assertSessionHas('success');
        $this->assertSame(Review::STATUS_PUBLISHED, $review->fresh()->status);
        $this->assertSame('Contenu vérifié.', $review->fresh()->moderation_note);
        $this->assertReviewNotification($renter, $review, 'review.published', 'Avis publié');

        $this->patch(route('admin.reviews.publish', $review))
            ->assertSessionHas('status');
        $this->assertSame(1, $renter->notifications()->where('data->event', 'review.published')->count());

        $this->patch(route('admin.reviews.hide', $review), [
            'moderation_note' => 'Le commentaire enfreint les règles.',
        ])->assertSessionHas('success');
        $this->assertSame(Review::STATUS_HIDDEN, $review->fresh()->status);
        $this->assertSame('Le commentaire enfreint les règles.', $review->fresh()->moderation_note);
        $this->assertReviewNotification($renter, $review, 'review.hidden', 'Avis masqué');

        $this->patch(route('admin.reviews.hide', $review), [
            'moderation_note' => 'Ce motif répété ne doit pas créer un doublon.',
        ])->assertSessionHas('status');
        $this->assertSame(1, $renter->notifications()->where('data->event', 'review.hidden')->count());

        $this->patch(route('admin.reviews.publish', $review))
            ->assertSessionHas('success');
        $this->assertSame(Review::STATUS_PUBLISHED, $review->fresh()->status);
        $this->assertSame(2, $renter->notifications()->where('data->event', 'review.published')->count());
    }

    public function test_hide_requires_a_moderation_reason_and_cannot_hide_a_pending_review(): void
    {
        $pendingReview = $this->createReview($this->reservation(Reservation::STATUS_COMPLETED)[3]);
        $review = $this->createReview($this->reservation(Reservation::STATUS_COMPLETED)[3], [
            'status' => Review::STATUS_PUBLISHED,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.reviews.hide', $pendingReview), [
                'moderation_note' => 'Motif valide mais action interdite.',
            ])
            ->assertForbidden();

        $this->patch(route('admin.reviews.hide', $review), ['moderation_note' => 'court'])
            ->assertSessionHasErrors('moderation_note');
        $this->assertSame(Review::STATUS_PUBLISHED, $review->fresh()->status);

        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_admin_review_search_and_status_filter_are_applied(): void
    {
        $admin = $this->admin();
        $published = $this->createReview($this->reservation(Reservation::STATUS_COMPLETED)[3], [
            'comment' => 'Commentaire filtrable unique.',
            'status' => Review::STATUS_PUBLISHED,
        ]);
        $pending = $this->createReview($this->reservation(Reservation::STATUS_COMPLETED)[3], [
            'status' => Review::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reviews.index', [
                'q' => 'Commentaire filtrable unique',
                'status' => Review::STATUS_PUBLISHED,
            ]))
            ->assertOk()
            ->assertSee($published->equipment->name)
            ->assertDontSee($pending->equipment->name);
    }

    public function test_review_decision_notifications_are_discarded_when_the_outer_transaction_rolls_back(): void
    {
        [, $renter, , $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);
        $review = $this->createReview($reservation);

        DB::beginTransaction();
        try {
            $this->actingAs($this->admin())
                ->patch(route('admin.reviews.publish', $review))
                ->assertSessionHas('success');

            $this->assertSame(Review::STATUS_PUBLISHED, $review->fresh()->status);
            $this->assertDatabaseCount('notifications', 0);
        } finally {
            DB::rollBack();
        }

        $this->assertSame(Review::STATUS_PENDING, $review->fresh()->status);
        $this->assertCount(0, $renter->notifications);
    }

    public function test_public_review_markup_does_not_render_reviewer_email(): void
    {
        [, , $equipment, $reservation] = $this->reservation(Reservation::STATUS_COMPLETED);
        $review = $this->createReview($reservation, [
            'status' => Review::STATUS_PUBLISHED,
            'comment' => 'Avis public sans donnée privée.',
        ]);
        $equipment->update(['status' => Equipment::STATUS_AVAILABLE]);

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertSee($review->reviewer->name)
            ->assertDontSee($review->reviewer->email);
    }

    private function reservation(
        string $status,
        ?User $owner = null,
        ?User $renter = null,
        ?Equipment $equipment = null,
    ): array {
        $owner ??= $equipment?->owner ?? $this->user();
        $renter ??= $this->user();
        $equipment ??= Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $reservation = Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create([
                'status' => $status,
                'start_date' => today()->subDays(5),
                'end_date' => today()->subDays(3),
            ]);

        return [$owner, $renter, $equipment, $reservation];
    }

    private function createReview(Reservation $reservation, array $attributes = []): Review
    {
        return Review::query()->create(array_merge([
            'reservation_id' => $reservation->getKey(),
            'equipment_id' => $reservation->equipment_id,
            'reviewer_id' => $reservation->renter_id,
            'rating' => 4,
            'comment' => 'Un avis de test utile.',
            'status' => Review::STATUS_PENDING,
        ], $attributes));
    }

    private function user(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'is_active' => true,
        ], $attributes));
    }

    private function admin(): User
    {
        return $this->user(['role' => User::ROLE_ADMIN]);
    }

    private function assertReviewNotification(
        User $reviewer,
        Review $review,
        string $event,
        string $title,
    ): void {
        $notification = $reviewer->notifications()
            ->get()
            ->first(fn (DatabaseNotification $item): bool => $item->data['event'] === $event);

        $this->assertInstanceOf(DatabaseNotification::class, $notification);
        $this->assertSame(SolarShareNotification::class, $notification->type);
        $this->assertSame($title, $notification->data['title']);
        $this->assertSame($event, $notification->data['event']);
        $this->assertStringContainsString($review->equipment->name, $notification->data['message']);
        $this->assertSame(route('reservations.show', $review->reservation_id, false), $notification->data['url']);
        $this->assertSame([
            'review_id' => $review->getKey(),
            'reservation_id' => $review->reservation_id,
            'equipment_id' => $review->equipment_id,
        ], $notification->data['metadata']);
    }
}
