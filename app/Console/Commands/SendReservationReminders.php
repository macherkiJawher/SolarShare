<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Services\SolarShareNotificationService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class SendReservationReminders extends Command
{
    protected $signature = 'reservations:send-reminders';

    protected $description = 'Envoie les rappels automatiques des réservations.';

    public function handle(SolarShareNotificationService $notifications): int
    {
        // Reservation start and end values have date precision, so reminders are due on the preceding calendar day.
        $today = today();
        $tomorrow = $today->copy()->addDay()->toDateString();
        $dayAfterTomorrow = $today->copy()->addDays(2)->toDateString();
        $accepted = Reservation::query()
            ->where('status', Reservation::STATUS_ACCEPTED)
            ->with(['equipment', 'renter']);

        $startReminders = $this->sendFor(
            (clone $accepted)
                ->where('start_date', '>=', $tomorrow)
                ->where('start_date', '<', $dayAfterTomorrow),
            static fn (Reservation $reservation): bool => $notifications->reservationStartReminder($reservation),
        );

        $endReminders = $this->sendFor(
            (clone $accepted)
                ->where('end_date', '>=', $tomorrow)
                ->where('end_date', '<', $dayAfterTomorrow),
            static fn (Reservation $reservation): bool => $notifications->reservationEndReminder($reservation),
        );

        $pendingReminders = $this->sendFor(
            Reservation::query()
                ->where('status', Reservation::STATUS_PENDING)
                ->where('created_at', '<=', now()->subHours(24))
                ->with(['equipment', 'renter']),
            static fn (Reservation $reservation): bool => $notifications->reservationPendingReminder($reservation),
        );

        $this->info(sprintf(
            'Rappels envoyés : %d (début : %d, fin : %d, demandes en attente : %d).',
            $startReminders + $endReminders + $pendingReminders,
            $startReminders,
            $endReminders,
            $pendingReminders,
        ));

        return self::SUCCESS;
    }

    private function sendFor(Builder $reservations, callable $sendReminder): int
    {
        $sent = 0;

        $reservations->chunkById(100, function ($chunk) use (&$sent, $sendReminder): void {
            foreach ($chunk as $reservation) {
                if ($sendReminder($reservation)) {
                    $sent++;
                }
            }
        });

        return $sent;
    }
}
