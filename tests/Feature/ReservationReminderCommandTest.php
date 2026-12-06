<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\SolarShareNotificationService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReservationReminderCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-10 12:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_start_reminder_is_sent_to_the_renter_with_the_start_date(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner, 'Panneau de test');
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertReminder(
            $renter,
            $reservation,
            'reservation.start_reminder',
            'Rappel : votre réservation commence demain',
            sprintf('Votre réservation pour « %s » commence le %s.', $equipment->name, $reservation->start_date->format('d/m/Y')),
            'calendar',
        );
        $this->assertCount(0, $owner->notifications);
        $this->assertSame(Reservation::STATUS_ACCEPTED, $reservation->fresh()->status);
    }

    public function test_end_reminder_is_sent_to_the_renter_with_the_end_date(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner, 'Batterie de test');
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertReminder(
            $renter,
            $reservation,
            'reservation.end_reminder',
            'Rappel : votre réservation se termine demain',
            sprintf('Votre réservation pour « %s » se termine le %s.', $equipment->name, $reservation->end_date->format('d/m/Y')),
            'calendar',
        );
        $this->assertCount(0, $owner->notifications);
        $this->assertSame(Reservation::STATUS_ACCEPTED, $reservation->fresh()->status);
    }

    public function test_pending_reminder_is_sent_to_the_equipment_owner_after_24_hours(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner, 'Équipement en attente');
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_PENDING,
            'created_at' => now()->subHours(24),
            'updated_at' => now()->subHours(24),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertReminder(
            $owner,
            $reservation,
            'reservation.pending_reminder',
            'Demande de réservation en attente',
            sprintf('Une demande pour « %s » attend votre examen depuis au moins 24 heures.', $equipment->name),
            'bell',
        );
        $this->assertCount(0, $renter->notifications);
        $this->assertSame(Reservation::STATUS_PENDING, $reservation->fresh()->status);
    }

    public function test_reminders_are_not_sent_before_their_due_time(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);

        $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDays(2)->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
        ]);
        $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_PENDING,
            'created_at' => now()->subHours(23)->subMinutes(59),
            'updated_at' => now()->subHours(23)->subMinutes(59),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('reservation_reminder_deliveries', 0);
    }

    public function test_repeated_runs_send_each_reminder_type_only_once(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();
        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertSame(1, $renter->notifications()->count());
        $this->assertDatabaseCount('reservation_reminder_deliveries', 1);
        $this->assertReminder(
            $renter,
            $reservation,
            'reservation.start_reminder',
            'Rappel : votre réservation commence demain',
            sprintf('Votre réservation pour « %s » commence le %s.', $equipment->name, $reservation->start_date->format('d/m/Y')),
            'calendar',
        );

        Carbon::setTestNow(Carbon::parse('2026-03-11 12:00:00', config('app.timezone')));

        $this->artisan('reservations:send-reminders')->assertSuccessful();
        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertSame(2, $renter->notifications()->count());
        $this->assertDatabaseCount('reservation_reminder_deliveries', 2);
        $this->assertReminder(
            $renter,
            $reservation,
            'reservation.end_reminder',
            'Rappel : votre réservation se termine demain',
            sprintf('Votre réservation pour « %s » se termine le %s.', $equipment->name, $reservation->end_date->format('d/m/Y')),
            'calendar',
        );
    }

    public function test_terminal_reservation_statuses_never_receive_reminders(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);

        foreach ([
            Reservation::STATUS_REJECTED,
            Reservation::STATUS_CANCELLED,
            Reservation::STATUS_COMPLETED,
        ] as $status) {
            $this->reservation($equipment, $renter, [
                'status' => $status,
                'start_date' => today()->addDay()->toDateString(),
                'end_date' => today()->addDays(2)->toDateString(),
                'created_at' => now()->subHours(25),
                'updated_at' => now()->subHours(25),
            ]);
        }

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('reservation_reminder_deliveries', 0);
    }

    public function test_current_status_is_rechecked_before_sending_a_due_reminder(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
        ]);
        $candidate = $reservation->load(['equipment', 'renter']);

        $reservation->update(['status' => Reservation::STATUS_CANCELLED]);

        $this->assertFalse(app(SolarShareNotificationService::class)->reservationStartReminder($candidate));
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('reservation_reminder_deliveries', 0);
    }

    public function test_inactive_recipients_are_skipped_without_claiming_the_reminder(): void
    {
        $owner = $this->activeUser();
        $renter = User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => false,
        ]);
        $equipment = $this->equipment($owner);
        $reservation = $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('reservation_reminder_deliveries', 0);

        $renter->is_active = true;
        $renter->save();
        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertReminder(
            $renter,
            $reservation,
            'reservation.start_reminder',
            'Rappel : votre réservation commence demain',
            sprintf('Votre réservation pour « %s » commence le %s.', $equipment->name, $reservation->start_date->format('d/m/Y')),
            'calendar',
        );
    }

    public function test_reminder_claim_and_notification_roll_back_together(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);
        $this->reservation($equipment, $renter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
        ]);

        DB::beginTransaction();
        try {
            $this->artisan('reservations:send-reminders')->assertSuccessful();
            $this->assertDatabaseCount('notifications', 1);
            $this->assertDatabaseCount('reservation_reminder_deliveries', 1);
        } finally {
            DB::rollBack();
        }

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('reservation_reminder_deliveries', 0);
    }

    public function test_reminders_are_scoped_to_their_own_reservations_and_recipients(): void
    {
        $firstOwner = $this->activeUser();
        $firstRenter = $this->activeUser();
        $firstEquipment = $this->equipment($firstOwner, 'Premier équipement');
        $firstReservation = $this->reservation($firstEquipment, $firstRenter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
        ]);

        $secondOwner = $this->activeUser();
        $secondRenter = $this->activeUser();
        $secondEquipment = $this->equipment($secondOwner, 'Second équipement');
        $secondReservation = $this->reservation($secondEquipment, $secondRenter, [
            'status' => Reservation::STATUS_ACCEPTED,
            'start_date' => today()->addDay()->toDateString(),
        ]);

        $this->artisan('reservations:send-reminders')->assertSuccessful();

        $this->assertReminder(
            $firstRenter,
            $firstReservation,
            'reservation.start_reminder',
            'Rappel : votre réservation commence demain',
            sprintf('Votre réservation pour « %s » commence le %s.', $firstEquipment->name, $firstReservation->start_date->format('d/m/Y')),
            'calendar',
        );
        $this->assertReminder(
            $secondRenter,
            $secondReservation,
            'reservation.start_reminder',
            'Rappel : votre réservation commence demain',
            sprintf('Votre réservation pour « %s » commence le %s.', $secondEquipment->name, $secondReservation->start_date->format('d/m/Y')),
            'calendar',
        );
        $this->assertCount(0, $firstOwner->notifications);
        $this->assertCount(0, $secondOwner->notifications);
        $this->assertSame(2, DB::table('reservation_reminder_deliveries')->count());
    }

    public function test_database_constraint_rejects_duplicate_delivery_claims(): void
    {
        $owner = $this->activeUser();
        $renter = $this->activeUser();
        $equipment = $this->equipment($owner);
        $reservation = $this->reservation($equipment, $renter);
        $claim = [
            'reservation_id' => $reservation->getKey(),
            'event' => 'reservation.start_reminder',
            'sent_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];

        DB::table('reservation_reminder_deliveries')->insert($claim);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('reservation_reminder_deliveries')->insert($claim);
    }

    private function activeUser(): User
    {
        return User::factory()->create([
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
    }

    private function equipment(User $owner, string $name = 'Équipement de test'): Equipment
    {
        return Equipment::factory()->for($owner, 'owner')->create([
            'name' => $name,
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
    }

    private function reservation(Equipment $equipment, User $renter, array $attributes = []): Reservation
    {
        return Reservation::factory()
            ->for($equipment, 'equipment')
            ->for($renter, 'renter')
            ->create(array_merge([
                'status' => Reservation::STATUS_PENDING,
            ], $attributes));
    }

    private function assertReminder(
        User $recipient,
        Reservation $reservation,
        string $event,
        string $title,
        string $message,
        string $icon,
    ): void {
        $notification = $recipient->notifications()
            ->get()
            ->first(fn (DatabaseNotification $item): bool => $item->data['event'] === $event);

        $this->assertInstanceOf(DatabaseNotification::class, $notification);
        $this->assertSame($title, $notification->data['title']);
        $this->assertSame($message, $notification->data['message']);
        $this->assertSame($event, $notification->data['event']);
        $this->assertSame(route('reservations.show', $reservation, false), $notification->data['url']);
        $this->assertSame($icon, $notification->data['icon']);
        $this->assertSame([
            'reservation_id' => $reservation->getKey(),
            'equipment_id' => $reservation->equipment_id,
        ], $notification->data['metadata']);
        $this->assertNull($notification->read_at);
        $this->assertSame('App\\Notifications\\SolarShareNotification', $notification->type);
    }
}
