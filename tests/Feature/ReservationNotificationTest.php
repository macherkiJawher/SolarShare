<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_reservation_notifies_the_active_equipment_owner(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner, 'Panneau solaire partagé');

        $this->actingAs($renter)
            ->post(route('reservations.store', $equipment), $this->reservationDates())
            ->assertRedirect();

        $reservation = Reservation::query()->firstOrFail();
        $this->assertNotification(
            $owner,
            'reservation.requested',
            route('reservations.show', $reservation, false),
            ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()],
            'Une demande a été envoyée',
            'Nouvelle demande de réservation',
        );
        $this->assertCount(0, $renter->notifications);
    }

    public function test_acceptance_notifies_only_the_renter_once(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner, 'Batterie de stockage');
        $reservation = $this->reservation($equipment, $renter);

        $this->actingAs($owner)
            ->patch(route('reservations.accept', $reservation))
            ->assertSessionHas('success');
        $this->patch(route('reservations.accept', $reservation))
            ->assertSessionHas('error');

        $this->assertNotification(
            $renter,
            'reservation.accepted',
            route('reservations.show', $reservation, false),
            ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()],
            'a été acceptée',
            'Réservation acceptée',
        );
        $this->assertCount(1, $renter->notifications);
        $this->assertCount(0, $owner->notifications);
    }

    public function test_rejection_notifies_the_renter(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->reservation($equipment, $renter);

        $this->actingAs($owner)
            ->patch(route('reservations.reject', $reservation))
            ->assertSessionHas('success');

        $this->assertNotification(
            $renter,
            'reservation.rejected',
            route('reservations.show', $reservation, false),
            ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()],
            'a été refusée',
            'Réservation refusée',
        );
        $this->assertCount(0, $owner->notifications);
    }

    public function test_renter_cancellation_notifies_the_equipment_owner(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->reservation($equipment, $renter);

        $this->actingAs($renter)
            ->patch(route('reservations.cancel', $reservation))
            ->assertSessionHas('success');

        $this->assertNotification(
            $owner,
            'reservation.cancelled_by_renter',
            route('reservations.show', $reservation, false),
            ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()],
            'Le locataire a annulé',
            'Réservation annulée',
        );
        $this->assertCount(0, $renter->notifications);
    }

    public function test_administrative_cancellation_notifies_both_active_parties_once(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->reservation($equipment, $renter);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.cancel', $reservation), [
                'reason' => 'Annulation administrative après vérification.',
            ])
            ->assertSessionHas('success');

        $metadata = ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()];
        $url = route('reservations.show', $reservation, false);
        $this->assertNotification(
            $owner,
            'reservation.cancelled_by_admin',
            $url,
            $metadata,
            'annulée par l’administration',
            'Réservation annulée par l’administration',
        );
        $this->assertNotification(
            $renter,
            'reservation.cancelled_by_admin',
            $url,
            $metadata,
            'annulée par l’administration',
            'Réservation annulée par l’administration',
        );
        $this->assertCount(0, $admin->notifications);
    }

    public function test_administrative_acceptance_notifies_both_parties_after_the_decision(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);
        $reservation = $this->reservation($equipment, $renter);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.accept', $reservation), [
                'reason' => 'Disponibilité et dates vérifiées par l’administration.',
            ])
            ->assertSessionHas('success');

        foreach ([$owner, $renter] as $recipient) {
            $this->assertNotification(
                $recipient,
                'reservation.accepted_by_admin',
                route('reservations.show', $reservation, false),
                ['reservation_id' => $reservation->getKey(), 'equipment_id' => $equipment->getKey()],
                'acceptée par l’administration',
                'Réservation acceptée par l’administration',
            );
        }

        $this->assertCount(0, $admin->notifications);
    }

    public function test_administrative_rejection_and_completion_notify_both_active_parties(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);
        $rejected = $this->reservation($equipment, $renter);

        $this->actingAs($admin)
            ->patch(route('admin.reservations.reject', $rejected), [
                'reason' => 'La demande ne satisfait pas les règles applicables.',
            ])
            ->assertSessionHas('success');

        $completed = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->subDays(4),
            'end_date' => today()->subDay(),
        ]);
        $this->patch(route('admin.reservations.complete', $completed), [
            'reason' => 'La période de location est terminée et vérifiée.',
        ])->assertSessionHas('success');

        foreach ([$owner, $renter] as $recipient) {
            $this->assertNotification(
                $recipient,
                'reservation.rejected_by_admin',
                route('reservations.show', $rejected, false),
                ['reservation_id' => $rejected->getKey(), 'equipment_id' => $equipment->getKey()],
                'refusée par l’administration',
                'Réservation refusée par l’administration',
            );
            $this->assertNotification(
                $recipient,
                'reservation.completed',
                route('reservations.show', $completed, false),
                ['reservation_id' => $completed->getKey(), 'equipment_id' => $equipment->getKey()],
                'marquée comme terminée',
                'Réservation terminée',
            );
        }
    }

    public function test_failed_reservation_operations_do_not_create_notifications(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);

        $this->actingAs($renter)
            ->post(route('reservations.store', $equipment), [
                'start_date' => today()->addDays(2)->toDateString(),
                'end_date' => today()->addDay()->toDateString(),
            ])
            ->assertSessionHasErrors('end_date');

        $reservation = $this->reservation($equipment, $renter, ['status' => Reservation::STATUS_ACCEPTED]);
        $this->actingAs($owner)
            ->patch(route('reservations.accept', $reservation))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reservations', 1);
        $this->assertCount(0, $owner->notifications);
        $this->assertCount(0, $renter->notifications);
    }

    public function test_notifications_are_discarded_when_the_outer_business_transaction_rolls_back(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($owner);

        DB::beginTransaction();
        try {
            $this->actingAs($renter)
                ->post(route('reservations.store', $equipment), $this->reservationDates())
                ->assertRedirect();

            $this->assertDatabaseCount('reservations', 1);
            $this->assertDatabaseCount('notifications', 0);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('reservations', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_inactive_reservation_recipients_are_not_notified(): void
    {
        $inactiveOwner = $this->activeUser(['is_active' => false]);
        $renter = $this->activeUser();
        $equipment = $this->availableEquipment($inactiveOwner);

        $this->actingAs($renter)
            ->post(route('reservations.store', $equipment), $this->reservationDates())
            ->assertRedirect();

        $this->assertCount(0, $inactiveOwner->notifications);
    }

    private function activeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'is_active' => true,
        ], $attributes));
    }

    private function availableEquipment(User $owner, string $name = 'Équipement solaire'): Equipment
    {
        return Equipment::factory()->for($owner, 'owner')->create([
            'name' => $name,
            'status' => Equipment::STATUS_AVAILABLE,
            'daily_price' => '18.50',
        ]);
    }

    private function reservation(Equipment $equipment, User $renter, array $attributes = []): Reservation
    {
        return Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create(array_merge([
                'start_date' => today()->addDays(3),
                'end_date' => today()->addDays(5),
                'status' => Reservation::STATUS_PENDING,
            ], $attributes));
    }

    private function reservationDates(): array
    {
        return [
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(5)->toDateString(),
        ];
    }

    private function assertNotification(
        User $recipient,
        string $event,
        string $url,
        array $metadata,
        string $messageFragment,
        string $title,
    ): void {
        $notification = $recipient->notifications()
            ->get()
            ->first(fn (DatabaseNotification $item): bool => $item->data['event'] === $event);

        $this->assertInstanceOf(DatabaseNotification::class, $notification);
        $this->assertSame($title, $notification->data['title']);
        $this->assertStringContainsString($messageFragment, $notification->data['message']);
        $this->assertSame($event, $notification->data['event']);
        $this->assertSame($url, $notification->data['url']);
        $this->assertSame($metadata, $notification->data['metadata']);
        $this->assertSame(SolarShareNotification::class, $notification->type);
    }
}
