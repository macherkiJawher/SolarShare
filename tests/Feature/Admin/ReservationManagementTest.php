<?php

namespace Tests\Feature\Admin;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\ReservationAdminAction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_reservation_management(): void
    {
        $reservation = $this->reservation();

        $this->get(route('admin.reservations.index'))->assertRedirect(route('login'));
        $this->get(route('admin.reservations.show', $reservation))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create(['role' => User::ROLE_USER]));
        $this->get(route('admin.reservations.index'))->assertForbidden();
        $this->patch(route('admin.reservations.cancel', $reservation))->assertForbidden();

        $this->actingAs($this->admin())
            ->get(route('admin.reservations.index'))
            ->assertOk();
    }

    public function test_admin_list_searches_filters_paginates_and_counts_reservations(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $renter = User::factory()->create([
            'name' => 'Locataire Recherche',
            'email' => 'locataire.search@solarshare.test',
        ]);
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau Recherche',
            'category' => 'Panneau solaire',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $match = Reservation::factory()->for($equipment, 'equipment')->for($renter, 'renter')->create([
            'status' => Reservation::STATUS_PENDING,
        ]);
        Reservation::factory()->for($equipment, 'equipment')->create([
            'status' => Reservation::STATUS_ACCEPTED,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.reservations.index', [
                'q' => 'locataire.search',
                'status' => Reservation::STATUS_PENDING,
            ]))
            ->assertOk()
            ->assertSee('Panneau Recherche')
            ->assertViewHas('reservations', fn ($reservations) => $reservations->total() === 1
                && $reservations->first()->is($match))
            ->assertViewHas('counts', fn ($counts) => $counts['total'] === 2
                && $counts['PENDING'] === 1
                && $counts['ACCEPTED'] === 1);

        $this->get(route('admin.reservations.index', [
            'q' => 'Panneau solaire',
            'sort' => 'oldest',
        ]))->assertOk();

        for ($index = 0; $index < 12; $index++) {
            Reservation::factory()->for($equipment, 'equipment')->create();
        }
        $this->get(route('admin.reservations.index', ['page' => 2]))
            ->assertOk()
            ->assertViewHas('reservations', fn ($reservations) => $reservations->hasPages());
    }

    public function test_admin_can_view_complete_reservation_detail(): void
    {
        $reservation = $this->reservation([
            'message' => 'Message administratif de test',
            'daily_price' => '19.95',
            'total_price' => '39.90',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.reservations.show', $reservation))
            ->assertOk()
            ->assertSee($reservation->renter->name)
            ->assertSee($reservation->equipment->owner->name)
            ->assertSee($reservation->equipment->name)
            ->assertSee('19,95 €')
            ->assertSee('39,90 €')
            ->assertSee('Message administratif de test')
            ->assertDontSee($reservation->renter->password)
            ->assertDontSee($reservation->renter->remember_token ?: '__never__');
    }

    public function test_admin_can_cancel_pending_reservation_and_create_audit_action(): void
    {
        $admin = $this->admin();
        $reservation = $this->reservation([
            'status' => Reservation::STATUS_PENDING,
            'start_date' => today()->addDays(5),
            'end_date' => today()->addDays(7),
            'daily_price' => '18.50',
            'total_price' => '37.00',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.cancel', $reservation), [
                'reason' => 'Demande litigieuse nécessitant une annulation administrative.',
            ])
            ->assertRedirect(route('admin.reservations.show', $reservation))
            ->assertSessionHas('success');

        $reservation->refresh();
        $this->assertSame(Reservation::STATUS_CANCELLED, $reservation->status);
        $this->assertSame('18.50', $reservation->daily_price);
        $this->assertSame('37.00', $reservation->total_price);
        $this->assertSame(today()->addDays(5)->toDateString(), $reservation->start_date->toDateString());
        $this->assertDatabaseHas('reservation_admin_actions', [
            'reservation_id' => $reservation->id,
            'admin_id' => $admin->id,
            'action' => ReservationAdminAction::ACTION_CANCELLED,
        ]);
    }

    public function test_admin_can_cancel_accepted_reservation_before_start_only(): void
    {
        $admin = $this->admin();
        $future = $this->reservation([
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay(),
            'end_date' => today()->addDays(2),
        ]);
        $started = $this->reservation([
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today(),
            'end_date' => today()->addDay(),
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.cancel', $future), [
                'reason' => 'Litige constaté avant le début de la location.',
            ])
            ->assertSessionHas('success');
        $this->assertSame(Reservation::STATUS_CANCELLED, $future->fresh()->status);

        $this->patch(route('admin.reservations.cancel', $started), [
            'reason' => 'Cette annulation ne doit pas être autorisée.',
        ])
            ->assertSessionHas('error');
        $this->assertSame(Reservation::STATUS_ACCEPTED, $started->fresh()->status);
    }

    public function test_terminal_and_cancelled_reservations_cannot_be_cancelled_again(): void
    {
        foreach ([Reservation::STATUS_REJECTED, Reservation::STATUS_CANCELLED, Reservation::STATUS_COMPLETED] as $status) {
            $reservation = $this->reservation(['status' => $status]);
            $this->actingAs($this->admin())
                ->patch(route('admin.reservations.cancel', $reservation), [
                    'reason' => 'Une intervention administrative ne doit pas changer ce statut.',
                ])
                ->assertSessionHas('error');
            $this->assertSame($status, $reservation->fresh()->status);
            $this->assertDatabaseMissing('reservation_admin_actions', [
                'reservation_id' => $reservation->id,
            ]);
        }
    }

    public function test_cancel_reason_is_required_and_double_processing_is_safe(): void
    {
        $admin = $this->admin();
        $reservation = $this->reservation(['status' => Reservation::STATUS_PENDING]);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.cancel', $reservation), ['reason' => 'court'])
            ->assertSessionHasErrors('reason');
        $this->assertSame(Reservation::STATUS_PENDING, $reservation->fresh()->status);

        $this->patch(route('admin.reservations.cancel', $reservation), [
            'reason' => 'Première annulation administrative valable.',
        ]);
        $this->patch(route('admin.reservations.cancel', $reservation), [
            'reason' => 'Deuxième annulation qui ne doit pas être enregistrée.',
        ]);

        $this->assertSame(1, $reservation->adminActions()->count());
    }

    public function test_owner_and_renter_actions_remain_authorized_after_admin_audit_changes(): void
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $reservation = Reservation::factory()->for($equipment, 'equipment')->for($renter, 'renter')->create([
            'status' => Reservation::STATUS_PENDING,
        ]);
        $tenantCancellation = Reservation::factory()->for($equipment, 'equipment')->for($renter, 'renter')->create([
            'status' => Reservation::STATUS_PENDING,
        ]);

        $this->actingAs($owner)
            ->patch(route('reservations.reject', $reservation))
            ->assertRedirect();
        $this->assertSame(Reservation::STATUS_REJECTED, $reservation->fresh()->status);

        $this->actingAs($renter)
            ->patch(route('reservations.cancel', $tenantCancellation))
            ->assertRedirect();
        $this->assertSame(Reservation::STATUS_CANCELLED, $tenantCancellation->fresh()->status);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }

    private function reservation(array $attributes = []): Reservation
    {
        $owner = User::factory()->create();
        $renter = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        return Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create(array_merge([
                'start_date' => today()->addDays(3),
                'end_date' => today()->addDays(5),
                'daily_price' => '18.50',
                'total_price' => '37.00',
                'status' => Reservation::STATUS_PENDING,
            ], $attributes));
    }
}
