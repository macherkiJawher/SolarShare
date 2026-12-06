<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationInfrastructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_receive_database_notification_with_structured_payload(): void
    {
        Notification::fake();

        $user = User::factory()->create();
        $notification = new SolarShareNotification(
            title: 'Nouvelle demande',
            message: 'Une demande de réservation a été envoyée.',
            event: 'reservation.requested',
            url: '/reservations/1',
            icon: 'calendar',
            metadata: ['reservation_id' => 1],
        );

        Notification::sendNow($user, $notification);

        Notification::assertSentTo(
            $user,
            SolarShareNotification::class,
            fn (SolarShareNotification $sent): bool => $sent->toDatabase($user) === [
                'title' => 'Nouvelle demande',
                'message' => 'Une demande de réservation a été envoyée.',
                'event' => 'reservation.requested',
                'url' => '/reservations/1',
                'icon' => 'calendar',
                'metadata' => ['reservation_id' => 1],
            ]
        );
    }

    public function test_notification_is_stored_linked_to_the_correct_user(): void
    {
        $user = User::factory()->create();

        $user->notifyNow(new SolarShareNotification(
            title: 'Réservation acceptée',
            message: 'Votre demande a été acceptée.',
            event: 'reservation.accepted',
            url: '/reservations/12',
            icon: 'check',
        ));

        $this->assertDatabaseCount('notifications', 1);
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'type' => SolarShareNotification::class,
        ]);

        $stored = $user->notifications()->firstOrFail();
        $this->assertSame('Réservation acceptée', $stored->data['title']);
        $this->assertSame('Votre demande a été acceptée.', $stored->data['message']);
        $this->assertSame('reservation.accepted', $stored->data['event']);
        $this->assertSame('/reservations/12', $stored->data['url']);
        $this->assertSame('check', $stored->data['icon']);
    }

    public function test_multiple_users_receive_independent_notifications(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();

        $first->notifyNow(new SolarShareNotification(
            title: 'Première notification',
            message: 'Destinée au premier utilisateur.',
            event: 'test.first',
            url: '/notifications/first',
            icon: 'bell',
        ));
        $second->notifyNow(new SolarShareNotification(
            title: 'Deuxième notification',
            message: 'Destinée au second utilisateur.',
            event: 'test.second',
            url: '/notifications/second',
            icon: 'mail',
        ));

        $this->assertDatabaseCount('notifications', 2);
        $this->assertCount(1, $first->notifications);
        $this->assertCount(1, $second->notifications);
        $this->assertSame('Première notification', $first->notifications()->firstOrFail()->data['title']);
        $this->assertSame('Deuxième notification', $second->notifications()->firstOrFail()->data['title']);
    }

    public function test_notification_can_be_marked_read_and_unread(): void
    {
        $user = User::factory()->create();

        $user->notifyNow(new SolarShareNotification(
            title: 'Équipement approuvé',
            message: 'Votre équipement est maintenant disponible.',
            event: 'equipment.approved',
            url: '/equipment/1',
            icon: 'circle-check',
        ));

        $stored = $user->notifications()->firstOrFail();
        $this->assertNull($stored->read_at);

        $stored->markAsRead();
        $stored->refresh();
        $this->assertNotNull($stored->read_at);

        $stored->markAsUnread();
        $stored->refresh();
        $this->assertNull($stored->read_at);
    }
}
