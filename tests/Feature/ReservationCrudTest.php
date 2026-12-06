<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_request_a_reservation_with_server_owned_fields(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $forgedRenter = User::factory()->create();
        $equipment = $this->availableEquipment($owner, ['daily_price' => '18.50']);
        $data = array_merge($this->reservationDates(1, 1), [
            'message' => 'Je souhaite emprunter cet équipement.',
            'renter_id' => $forgedRenter->id,
            'daily_price' => '0.01',
            'total_price' => '0.02',
            'status' => Reservation::STATUS_ACCEPTED,
        ]);

        $response = $this->actingAs($renter)
            ->post(route('reservations.store', $equipment), $data)
            ->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame($renter->id, $reservation->renter_id);
        $this->assertSame($equipment->id, $reservation->equipment_id);
        $this->assertSame('18.50', $reservation->daily_price);
        $this->assertSame('18.50', $reservation->total_price);
        $this->assertSame(Reservation::STATUS_PENDING, $reservation->status);
        $this->assertSame('Je souhaite emprunter cet équipement.', $reservation->message);
        $response->assertRedirect(route('reservations.show', $reservation));
    }

    public function test_total_price_uses_whole_days_and_exact_cents(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner, ['daily_price' => '19.95']);

        $this->actingAs($renter)
            ->post(route('reservations.store', $equipment), $this->reservationDates(0, 3))
            ->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame(3, $reservation->duration_in_days);
        $this->assertSame('19.95', $reservation->daily_price);
        $this->assertSame('59.85', $reservation->total_price);
    }

    public function test_total_price_cannot_exceed_the_reservation_table_decimal_capacity(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner, ['daily_price' => '99999999.99']);

        $this->actingAs($renter)
            ->from(route('reservations.create', $equipment))
            ->post(route('reservations.store', $equipment), $this->reservationDates(1, 2))
            ->assertRedirect(route('reservations.create', $equipment))
            ->assertSessionHasErrors('end_date');

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_guest_and_unverified_user_cannot_request_a_reservation(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $data = $this->reservationDates(1, 1);

        $this->post(route('reservations.store', $equipment), $data)
            ->assertRedirect(route('login'));

        $unverified = User::factory()->unverified()->create();
        $this->actingAs($unverified)
            ->post(route('reservations.store', $equipment), $data)
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_user_cannot_reserve_their_own_or_unavailable_equipment(): void
    {
        $owner = User::factory()->create();
        $available = $this->availableEquipment($owner);
        $unavailable = $this->availableEquipment($owner, ['status' => Equipment::STATUS_UNAVAILABLE]);
        $data = $this->reservationDates(1, 1);

        $this->actingAs($owner)
            ->post(route('reservations.store', $available), $data)
            ->assertForbidden();

        $renter = User::factory()->create();
        $this->actingAs($renter)
            ->post(route('reservations.store', $unavailable), $data)
            ->assertForbidden();

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_start_date_cannot_be_past_and_end_date_must_be_after_start(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner);

        $this->actingAs($renter)
            ->from(route('reservations.create', $equipment))
            ->post(route('reservations.store', $equipment), [
                'start_date' => today()->subDay()->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
            ])
            ->assertRedirect(route('reservations.create', $equipment))
            ->assertSessionHasErrors('start_date');

        $startDate = today()->addDay()->toDateString();
        foreach ([$startDate, today()->toDateString()] as $endDate) {
            $this->from(route('reservations.create', $equipment))
                ->post(route('reservations.store', $equipment), [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ])
                ->assertRedirect(route('reservations.create', $equipment))
                ->assertSessionHasErrors('end_date');
        }

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_overlapping_pending_requests_can_be_created(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $firstRenter = User::factory()->create();
        $secondRenter = User::factory()->create();
        $dates = $this->reservationDates(3, 2);

        $this->actingAs($firstRenter)
            ->post(route('reservations.store', $equipment), $dates)
            ->assertRedirect();

        $this->actingAs($secondRenter)
            ->post(route('reservations.store', $equipment), $dates)
            ->assertRedirect();

        $this->assertDatabaseCount('reservations', 2);
        $this->assertSame(
            2,
            Reservation::query()->where('status', Reservation::STATUS_PENDING)->count()
        );
    }

    public function test_owner_can_accept_a_pending_reservation(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, User::factory()->create());

        $this->actingAs($owner)
            ->patch(route('reservations.accept', $reservation))
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success');

        $this->assertSame(Reservation::STATUS_ACCEPTED, $reservation->fresh()->status);
    }

    public function test_non_owner_and_renter_cannot_accept_a_reservation(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, $renter);
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser)
            ->patch(route('reservations.accept', $reservation))
            ->assertForbidden();

        $this->actingAs($renter)
            ->patch(route('reservations.accept', $reservation))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('reservations.reject', $reservation))
            ->assertForbidden();

        $this->actingAs($renter)
            ->patch(route('reservations.reject', $reservation))
            ->assertForbidden();

        $selfReservation = $this->makeReservation($equipment, $owner);
        $this->actingAs($owner)
            ->patch(route('reservations.accept', $selfReservation))
            ->assertForbidden();
        $this->patch(route('reservations.reject', $selfReservation))
            ->assertForbidden();

        $this->assertSame(Reservation::STATUS_PENDING, $reservation->fresh()->status);
        $this->assertSame(Reservation::STATUS_PENDING, $selfReservation->fresh()->status);
    }

    public function test_only_pending_reservations_can_be_accepted_or_rejected(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);

        foreach ([Reservation::STATUS_ACCEPTED, Reservation::STATUS_REJECTED, Reservation::STATUS_CANCELLED, Reservation::STATUS_COMPLETED] as $status) {
            $reservation = $this->makeReservation($equipment, User::factory()->create(), ['status' => $status]);

            $this->actingAs($owner)
                ->patch(route('reservations.accept', $reservation))
                ->assertRedirect(route('reservations.show', $reservation))
                ->assertSessionHas('error');
            $this->assertSame($status, $reservation->fresh()->status);

            $this->patch(route('reservations.reject', $reservation))
                ->assertRedirect(route('reservations.show', $reservation))
                ->assertSessionHas('error');
            $this->assertSame($status, $reservation->fresh()->status);
        }
    }

    public function test_acceptance_rejects_overlaps_but_allows_adjacent_periods(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $start = today()->addDays(2);
        $existing = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(2)->toDateString(),
            'status' => Reservation::STATUS_ACCEPTED,
        ]);
        $overlap = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => $start->copy()->addDay()->toDateString(),
            'end_date' => $start->copy()->addDays(3)->toDateString(),
        ]);

        $this->actingAs($owner)
            ->patch(route('reservations.accept', $overlap))
            ->assertRedirect(route('reservations.show', $overlap))
            ->assertSessionHas('error', 'Une autre réservation acceptée chevauche déjà cette période.');

        $this->assertSame(Reservation::STATUS_ACCEPTED, $existing->fresh()->status);
        $this->assertSame(Reservation::STATUS_PENDING, $overlap->fresh()->status);

        $adjacent = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => $existing->end_date->toDateString(),
            'end_date' => $existing->end_date->copy()->addDay()->toDateString(),
        ]);
        $this->assertSame($existing->end_date->toDateString(), $adjacent->start_date->toDateString());

        $this->patch(route('reservations.accept', $adjacent))
            ->assertRedirect(route('reservations.show', $adjacent))
            ->assertSessionHas('success');

        $this->assertSame(Reservation::STATUS_ACCEPTED, $adjacent->fresh()->status);
    }

    public function test_acceptance_fails_if_equipment_is_no_longer_available(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, User::factory()->create());
        $equipment->update(['status' => Equipment::STATUS_UNAVAILABLE]);

        $this->actingAs($owner)
            ->patch(route('reservations.accept', $reservation))
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('error', 'Cet équipement n’est plus disponible; la demande ne peut pas être acceptée.');

        $this->assertSame(Reservation::STATUS_PENDING, $reservation->fresh()->status);
    }

    public function test_owner_can_reject_a_pending_request(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, User::factory()->create());

        $this->actingAs($owner)
            ->patch(route('reservations.reject', $reservation))
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('success');

        $this->assertSame(Reservation::STATUS_REJECTED, $reservation->fresh()->status);
    }

    public function test_tenant_can_cancel_pending_and_future_accepted_reservations(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $pending = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ]);
        $accepted = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => today()->addDays(2)->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
            'status' => Reservation::STATUS_ACCEPTED,
        ]);

        $this->actingAs($pending->renter)
            ->patch(route('reservations.cancel', $pending))
            ->assertRedirect(route('reservations.show', $pending))
            ->assertSessionHas('success');

        $this->actingAs($accepted->renter)
            ->patch(route('reservations.cancel', $accepted))
            ->assertRedirect(route('reservations.show', $accepted))
            ->assertSessionHas('success');

        $this->assertSame(Reservation::STATUS_CANCELLED, $pending->fresh()->status);
        $this->assertSame(Reservation::STATUS_CANCELLED, $accepted->fresh()->status);
    }

    public function test_accepted_reservation_cannot_be_cancelled_once_its_period_has_started(): void
    {
        $owner = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, User::factory()->create(), [
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'status' => Reservation::STATUS_ACCEPTED,
        ]);

        $this->actingAs($reservation->renter)
            ->patch(route('reservations.cancel', $reservation))
            ->assertRedirect(route('reservations.show', $reservation))
            ->assertSessionHas('error');

        $this->assertSame(Reservation::STATUS_ACCEPTED, $reservation->fresh()->status);
    }

    public function test_only_the_renter_can_cancel_and_terminal_statuses_cannot_be_cancelled(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->makeReservation($equipment, $renter);
        $otherUser = User::factory()->create();

        $this->actingAs($owner)
            ->patch(route('reservations.cancel', $reservation))
            ->assertForbidden();

        $this->actingAs($otherUser)
            ->patch(route('reservations.cancel', $reservation))
            ->assertForbidden();

        foreach ([Reservation::STATUS_REJECTED, Reservation::STATUS_CANCELLED, Reservation::STATUS_COMPLETED] as $status) {
            $terminalReservation = $this->makeReservation($equipment, $renter, ['status' => $status]);

            $this->actingAs($renter)
                ->patch(route('reservations.cancel', $terminalReservation))
                ->assertRedirect(route('reservations.show', $terminalReservation))
                ->assertSessionHas('error');

            $this->assertSame($status, $terminalReservation->fresh()->status);
        }
    }

    public function test_reservation_pages_are_private_and_scoped_to_the_current_user(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $otherOwner = User::factory()->create();
        $otherRenter = User::factory()->create();
        $equipment = $this->availableEquipment($owner);
        $otherEquipment = $this->availableEquipment($otherOwner, ['name' => 'Équipement privé différent']);
        $tenantReservation = $this->makeReservation($equipment, $renter, ['message' => 'Message privé du locataire']);
        $otherReservation = $this->makeReservation($otherEquipment, $otherRenter);

        $this->get(route('reservations.index'))->assertRedirect(route('login'));
        $this->get(route('reservations.received'))->assertRedirect(route('login'));
        $this->get(route('reservations.show', $tenantReservation))->assertRedirect(route('login'));
        $this->get(route('reservations.create', $equipment))->assertRedirect(route('login'));

        $this->actingAs($renter)
            ->get(route('reservations.index'))
            ->assertOk()
            ->assertSee($equipment->name)
            ->assertDontSee($otherEquipment->name);

        $this->get(route('reservations.create', $equipment))
            ->assertOk()
            ->assertSee('Date de début')
            ->assertSee('Date de fin (non incluse)');

        $equipment->delete();
        $this->actingAs($owner)
            ->get(route('reservations.received'))
            ->assertOk()
            ->assertSee($tenantReservation->renter->name)
            ->assertDontSee($otherReservation->renter->name);

        $this->actingAs($otherRenter)
            ->get(route('reservations.show', $tenantReservation))
            ->assertForbidden();
    }

    public function test_tenant_and_owner_reservation_lists_are_paginated(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = $this->availableEquipment($owner);

        for ($index = 0; $index < 13; $index++) {
            $this->makeReservation($equipment, $renter);
        }

        $this->actingAs($renter)
            ->get(route('reservations.index', ['page' => 2]))
            ->assertViewHas('reservations', fn ($reservations) => $reservations->total() === 13
                && $reservations->currentPage() === 2
                && $reservations->count() === 1);

        $this->actingAs($owner)
            ->get(route('reservations.received', ['page' => 2]))
            ->assertViewHas('reservations', fn ($reservations) => $reservations->total() === 13
                && $reservations->currentPage() === 2
                && $reservations->count() === 1);
    }

    public function test_received_request_shows_owner_only_renter_details_and_calculated_statistics(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create([
            'name' => 'Nadia Ben Salem',
            'email' => 'nadia@example.test',
            'phone' => '+216 20 123 456',
            'address' => 'Tunis',
        ]);
        $otherOwner = User::factory()->create();
        $equipment = $this->availableEquipment($owner, ['name' => 'Panneau réservé']);

        $currentReservation = $this->makeReservation($equipment, $renter, [
            'message' => 'Je souhaite louer ce panneau.',
        ]);
        $completedReservation = $this->makeReservation($equipment, $renter, [
            'status' => Reservation::STATUS_COMPLETED,
        ]);
        $this->makeReservation($equipment, $renter, [
            'status' => Reservation::STATUS_CANCELLED,
        ]);
        Review::query()->create([
            'reservation_id' => $completedReservation->getKey(),
            'equipment_id' => $equipment->getKey(),
            'reviewer_id' => $renter->getKey(),
            'rating' => 5,
            'comment' => 'Avis public de test',
            'status' => Review::STATUS_PUBLISHED,
        ]);

        $this->actingAs($owner)
            ->get(route('reservations.received'))
            ->assertOk()
            ->assertSee('Informations sur le locataire')
            ->assertSee($renter->name)
            ->assertSee($renter->email)
            ->assertSee($renter->phone)
            ->assertSee($renter->address)
            ->assertSee('Membre depuis '.$renter->created_at->format('d/m/Y'))
            ->assertSee('Note moyenne reçue : non renseignée')
            ->assertSee('Je souhaite louer ce panneau.')
            ->assertSee(route('reservations.show', $currentReservation))
            ->assertViewHas('reservations', function ($reservations): bool {
                $renderedRenter = $reservations->first()->renter;

                return $renderedRenter->reservations_count === 3
                    && $renderedRenter->completed_reservations_count === 1
                    && $renderedRenter->cancelled_reservations_count === 1
                    && $renderedRenter->published_reviews_count === 1;
            });

        $this->get(route('reservations.show', $currentReservation))
            ->assertOk()
            ->assertSee($renter->phone)
            ->assertSee($renter->address);

        $this->actingAs($otherOwner)
            ->get(route('reservations.received'))
            ->assertOk()
            ->assertDontSee($renter->email)
            ->assertDontSee($renter->phone)
            ->assertDontSee($renter->address);

        $this->get(route('equipment.show', $equipment))
            ->assertOk()
            ->assertDontSee($renter->email)
            ->assertDontSee($renter->phone)
            ->assertDontSee($renter->address);

        $this->get(route('reservations.show', $currentReservation))->assertForbidden();
    }

    public function test_renter_and_equipment_owner_can_view_complete_reservation_details(): void
    {
        $owner = User::factory()->create(['name' => 'Propriétaire SolarShare']);
        $renter = User::factory()->create(['name' => 'Locataire SolarShare']);
        $equipment = $this->availableEquipment($owner, ['name' => 'Kit solaire partagé']);
        $reservation = $this->makeReservation($equipment, $renter, [
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
            'daily_price' => '18.50',
            'total_price' => '37.00',
            'message' => 'Merci pour cette mise à disposition.',
        ]);

        $this->actingAs($renter)
            ->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee('Kit solaire partagé')
            ->assertSee('Propriétaire SolarShare')
            ->assertSee('Locataire SolarShare')
            ->assertSee('18,50 €')
            ->assertSee('37,00 €')
            ->assertSee('Merci pour cette mise à disposition.')
            ->assertSee('2 jour(s)');

        $this->actingAs($owner)
            ->get(route('reservations.show', $reservation))
            ->assertOk()
            ->assertSee($reservation->message);
    }

    public function test_unverified_user_cannot_open_reservation_pages(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('reservations.index'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('reservations.received'))
            ->assertRedirect(route('verification.notice'));
    }

    private function availableEquipment(User $owner, array $attributes = []): Equipment
    {
        return Equipment::factory()
            ->for($owner, 'owner')
            ->create(array_merge([
                'status' => Equipment::STATUS_AVAILABLE,
                'daily_price' => '18.50',
            ], $attributes));
    }

    private function reservationDates(int $startOffset, int $durationInDays): array
    {
        $startDate = today()->addDays($startOffset);

        return [
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays($durationInDays)->toDateString(),
        ];
    }

    private function makeReservation(Equipment $equipment, User $renter, array $attributes = []): Reservation
    {
        return Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create(array_merge([
                'start_date' => today()->addDays(2)->toDateString(),
                'end_date' => today()->addDays(3)->toDateString(),
                'daily_price' => '18.50',
                'total_price' => '18.50',
            ], $attributes));
    }
}
