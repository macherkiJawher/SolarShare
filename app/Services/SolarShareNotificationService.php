<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\User;
use App\Notifications\SolarShareNotification;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class SolarShareNotificationService
{
    public function reservationRequested(Reservation $reservation): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $reservation->renter_id,
            new SolarShareNotification(
                title: 'Nouvelle demande de réservation',
                message: sprintf('Une demande a été envoyée pour « %s ».', $equipment->name),
                event: 'reservation.requested',
                url: route('reservations.show', $reservation, false),
                icon: 'calendar',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationAccepted(Reservation $reservation): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id],
            $equipment->owner_id,
            new SolarShareNotification(
                title: 'Réservation acceptée',
                message: sprintf('Votre demande pour « %s » a été acceptée.', $equipment->name),
                event: 'reservation.accepted',
                url: route('reservations.show', $reservation, false),
                icon: 'check',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationAcceptedByAdmin(Reservation $reservation, User $admin): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id, $equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Réservation acceptée par l’administration',
                message: sprintf('La demande pour « %s » a été acceptée par l’administration.', $equipment->name),
                event: 'reservation.accepted_by_admin',
                url: route('reservations.show', $reservation, false),
                icon: 'check',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationRejected(Reservation $reservation): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id],
            $equipment->owner_id,
            new SolarShareNotification(
                title: 'Réservation refusée',
                message: sprintf('Votre demande pour « %s » a été refusée.', $equipment->name),
                event: 'reservation.rejected',
                url: route('reservations.show', $reservation, false),
                icon: 'bell',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationRejectedByAdmin(Reservation $reservation, User $admin): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id, $equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Réservation refusée par l’administration',
                message: sprintf('La demande pour « %s » a été refusée par l’administration.', $equipment->name),
                event: 'reservation.rejected_by_admin',
                url: route('reservations.show', $reservation, false),
                icon: 'bell',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationCompletedByAdmin(Reservation $reservation, User $admin): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id, $equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Réservation terminée',
                message: sprintf('La réservation de « %s » a été marquée comme terminée.', $equipment->name),
                event: 'reservation.completed',
                url: route('reservations.show', $reservation, false),
                icon: 'check',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationCancelledByRenter(Reservation $reservation): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $reservation->renter_id,
            new SolarShareNotification(
                title: 'Réservation annulée',
                message: sprintf('Le locataire a annulé la réservation de « %s ».', $equipment->name),
                event: 'reservation.cancelled_by_renter',
                url: route('reservations.show', $reservation, false),
                icon: 'bell',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function reservationCancelledByAdmin(Reservation $reservation, User $admin): void
    {
        $reservation->loadMissing('equipment');
        $equipment = $reservation->equipment;

        $this->notifyUsersAfterCommit(
            [$reservation->renter_id, $equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Réservation annulée par l’administration',
                message: sprintf('La réservation de « %s » a été annulée par l’administration.', $equipment->name),
                event: 'reservation.cancelled_by_admin',
                url: route('reservations.show', $reservation, false),
                icon: 'bell',
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ),
        );
    }

    public function equipmentSubmitted(Equipment $equipment): void
    {
        $this->notifyActiveAdminsAfterCommit(
            $equipment->owner_id,
            new SolarShareNotification(
                title: 'Nouvel équipement à valider',
                message: sprintf('« %s » a été soumis pour validation.', $equipment->name),
                event: 'equipment.submitted',
                url: route('admin.equipment.show', $equipment, false),
                icon: 'bell',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function equipmentApproved(Equipment $equipment, User $admin): void
    {
        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Équipement approuvé',
                message: sprintf('Votre équipement « %s » a été approuvé.', $equipment->name),
                event: 'equipment.approved',
                url: route('equipment.show', $equipment, false),
                icon: 'check',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function equipmentRejected(Equipment $equipment, User $admin, string $reason): void
    {
        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Équipement à corriger',
                message: sprintf('Votre équipement « %s » doit être corrigé avant une nouvelle soumission. Motif : %s', $equipment->name, $reason),
                event: 'equipment.returned_for_correction',
                url: route('equipment.show', $equipment, false),
                icon: 'bell',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function equipmentSuspended(Equipment $equipment, User $admin, string $reason): void
    {
        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Équipement suspendu',
                message: sprintf('Votre équipement « %s » a été suspendu. Motif : %s', $equipment->name, $reason),
                event: 'equipment.suspended',
                url: route('equipment.show', $equipment, false),
                icon: 'bell',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function equipmentUnavailable(Equipment $equipment, User $admin, string $reason): void
    {
        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Équipement rendu indisponible',
                message: sprintf('Votre équipement « %s » a été rendu indisponible. Motif : %s', $equipment->name, $reason),
                event: 'equipment.unavailable',
                url: route('equipment.show', $equipment, false),
                icon: 'bell',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function equipmentReactivated(Equipment $equipment, User $admin): void
    {
        $this->notifyUsersAfterCommit(
            [$equipment->owner_id],
            $admin->getKey(),
            new SolarShareNotification(
                title: 'Équipement réactivé',
                message: sprintf('Votre équipement « %s » a été réactivé.', $equipment->name),
                event: 'equipment.reactivated',
                url: route('equipment.show', $equipment, false),
                icon: 'check',
                metadata: ['equipment_id' => $equipment->getKey()],
            ),
        );
    }

    public function reservationStartReminder(Reservation $reservation): bool
    {
        return $this->sendReservationReminderOnce(
            $reservation,
            'reservation.start_reminder',
            Reservation::STATUS_ACCEPTED,
            static fn (Reservation $current): bool => $current->start_date->toDateString()
                === today()->addDay()->toDateString(),
            'Rappel : votre réservation commence demain',
            static fn (Reservation $current, Equipment $equipment): string => sprintf(
                'Votre réservation pour « %s » commence le %s.',
                $equipment->name,
                $current->start_date->format('d/m/Y'),
            ),
            'calendar',
        );
    }

    public function reservationEndReminder(Reservation $reservation): bool
    {
        return $this->sendReservationReminderOnce(
            $reservation,
            'reservation.end_reminder',
            Reservation::STATUS_ACCEPTED,
            static fn (Reservation $current): bool => $current->end_date->toDateString()
                === today()->addDay()->toDateString(),
            'Rappel : votre réservation se termine demain',
            static fn (Reservation $current, Equipment $equipment): string => sprintf(
                'Votre réservation pour « %s » se termine le %s.',
                $equipment->name,
                $current->end_date->format('d/m/Y'),
            ),
            'calendar',
        );
    }

    public function reservationPendingReminder(Reservation $reservation): bool
    {
        return $this->sendReservationReminderOnce(
            $reservation,
            'reservation.pending_reminder',
            Reservation::STATUS_PENDING,
            static fn (Reservation $current): bool => $current->created_at
                ->lessThanOrEqualTo(now()->subHours(24)),
            'Demande de réservation en attente',
            static fn (Reservation $current, Equipment $equipment): string => sprintf(
                'Une demande pour « %s » attend votre examen depuis au moins 24 heures.',
                $equipment->name,
            ),
            'bell',
            notifyOwner: true,
        );
    }

    public function reviewPublished(Review $review): void
    {
        $review->loadMissing(['equipment', 'reservation']);

        $this->notifyUserAfterCommit(
            $review->reviewer_id,
            new SolarShareNotification(
                title: 'Avis publié',
                message: sprintf('Votre avis sur « %s » a été publié.', $review->equipment->name),
                event: 'review.published',
                url: route('reservations.show', $review->reservation, false),
                icon: 'check',
                metadata: [
                    'review_id' => $review->getKey(),
                    'reservation_id' => $review->reservation_id,
                    'equipment_id' => $review->equipment_id,
                ],
            ),
        );
    }

    public function reviewHidden(Review $review): void
    {
        $review->loadMissing(['equipment', 'reservation']);

        $this->notifyUserAfterCommit(
            $review->reviewer_id,
            new SolarShareNotification(
                title: 'Avis masqué',
                message: sprintf('Votre avis sur « %s » a été masqué après modération.', $review->equipment->name),
                event: 'review.hidden',
                url: route('reservations.show', $review->reservation, false),
                icon: 'bell',
                metadata: [
                    'review_id' => $review->getKey(),
                    'reservation_id' => $review->reservation_id,
                    'equipment_id' => $review->equipment_id,
                ],
            ),
        );
    }

    private function sendReservationReminderOnce(
        Reservation $candidate,
        string $event,
        string $expectedStatus,
        Closure $isDue,
        string $title,
        Closure $message,
        string $icon,
        bool $notifyOwner = false,
    ): bool {
        $candidate->loadMissing('equipment');

        return DB::transaction(function () use (
            $candidate,
            $event,
            $expectedStatus,
            $isDue,
            $title,
            $message,
            $icon,
            $notifyOwner,
        ): bool {
            $reservation = Reservation::query()
                ->whereKey($candidate->getKey())
                ->lockForUpdate()
                ->first();

            if ($reservation === null || $reservation->status !== $expectedStatus || ! $isDue($reservation)) {
                return false;
            }

            $equipment = $candidate->equipment;
            if ($equipment === null || (string) $equipment->getKey() !== (string) $reservation->equipment_id) {
                $equipment = Equipment::query()->withTrashed()->find($reservation->equipment_id);
            }

            if ($equipment === null) {
                return false;
            }

            $recipient = $notifyOwner
                ? $equipment->owner()->where('is_active', true)->first()
                : $reservation->renter()->where('is_active', true)->first();

            if ($recipient === null) {
                return false;
            }

            try {
                DB::table('reservation_reminder_deliveries')->insert([
                    'reservation_id' => $reservation->getKey(),
                    'event' => $event,
                    'sent_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return false;
            }

            $recipient->notifyNow(new SolarShareNotification(
                title: $title,
                message: $message($reservation, $equipment),
                event: $event,
                url: route('reservations.show', $reservation, false),
                icon: $icon,
                metadata: [
                    'reservation_id' => $reservation->getKey(),
                    'equipment_id' => $equipment->getKey(),
                ],
            ));

            return true;
        });
    }

    private function notifyUsersAfterCommit(
        array $recipientIds,
        int|string $actorId,
        SolarShareNotification $notification,
    ): void {
        $recipientIds = array_values(array_unique(array_filter(
            $recipientIds,
            static fn (int|string|null $recipientId): bool => $recipientId !== null
                && (string) $recipientId !== (string) $actorId,
        )));

        if ($recipientIds === []) {
            return;
        }

        DB::afterCommit(function () use ($recipientIds, $notification): void {
            $recipients = User::query()
                ->whereKey($recipientIds)
                ->where('is_active', true)
                ->get();

            foreach ($recipients as $recipient) {
                $recipient->notifyNow($notification);
            }
        });
    }

    private function notifyActiveAdminsAfterCommit(
        int|string $submitterId,
        SolarShareNotification $notification,
    ): void {
        DB::afterCommit(function () use ($submitterId, $notification): void {
            $admins = User::query()
                ->where('role', User::ROLE_ADMIN)
                ->where('is_active', true)
                ->whereKeyNot($submitterId)
                ->get();

            foreach ($admins as $admin) {
                $admin->notifyNow($notification);
            }
        });
    }

    private function notifyUserAfterCommit(int|string $recipientId, SolarShareNotification $notification): void
    {
        DB::afterCommit(function () use ($recipientId, $notification): void {
            $recipient = User::query()
                ->whereKey($recipientId)
                ->where('is_active', true)
                ->first();

            if ($recipient !== null) {
                $recipient->notifyNow($notification);
            }
        });
    }
}
