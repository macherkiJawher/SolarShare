<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_the_notification_center(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    public function test_verified_user_sees_only_their_own_notifications(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);

        $this->createNotification($user, 'Ma notification');
        $this->createNotification($otherUser, 'Notification privée');

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Mes notifications')
            ->assertSee('Ma notification')
            ->assertDontSee('Notification privée')
            ->assertViewHas('unreadCount', 1);
    }

    public function test_user_cannot_mark_another_users_notification_as_read_or_unread(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $notification = $this->createNotification($otherUser, 'Privée');

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertNotFound();

        $this->actingAs($user)
            ->patch(route('notifications.unread', $notification))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_notification_can_be_marked_as_read_repeatedly_and_is_retained(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $notification = $this->createNotification($user, 'À lire');

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'));

        $this->actingAs($user)
            ->patch(route('notifications.read', $notification))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_notification_can_be_marked_as_unread(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $notification = $this->createNotification($user, 'Déjà lue');
        $notification->markAsRead();

        $this->actingAs($user)
            ->patch(route('notifications.unread', $notification))
            ->assertRedirect(route('notifications.index'));

        $this->assertNull($notification->fresh()->read_at);
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_read_all_marks_only_the_current_users_unread_notifications(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $unread = $this->createNotification($user, 'Non lue');
        $read = $this->createNotification($user, 'Déjà lue');
        $otherUserNotification = $this->createNotification($otherUser, 'Autre compte');
        $read->markAsRead();

        $this->actingAs($user)
            ->patch(route('notifications.read-all'))
            ->assertRedirect(route('notifications.index'));

        $this->assertNotNull($unread->fresh()->read_at);
        $this->assertNotNull($read->fresh()->read_at);
        $this->assertNull($otherUserNotification->fresh()->read_at);
        $this->assertDatabaseCount('notifications', 3);
    }

    public function test_open_marks_notification_as_read_before_redirecting_to_internal_path(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $notification = $this->createNotification($user, 'Ouvrable', '/reservations/42');

        $this->actingAs($user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect('/reservations/42');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_open_rejects_external_and_malformed_urls(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach (['https://example.com', '//example.com/path', '/items/../admin'] as $url) {
            $notification = $this->createNotification($user, 'Lien invalide', $url);

            $this->actingAs($user)
                ->get(route('notifications.open', $notification))
                ->assertRedirect(route('notifications.index'))
                ->assertSessionHas('error');

            $this->assertNull($notification->fresh()->read_at);
        }
    }

    public function test_notification_list_is_paginated_by_fifteen_and_keeps_all_records(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        for ($index = 1; $index <= 16; $index++) {
            $this->createNotification($user, "Notification {$index}");
        }

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewHas('notifications', function ($notifications): bool {
                return $notifications->perPage() === 15
                    && $notifications->count() === 15
                    && $notifications->total() === 16;
            });

        $this->assertDatabaseCount('notifications', 16);
    }

    private function createNotification(User $user, string $title, string $url = '/reservations'): DatabaseNotification
    {
        $user->notifyNow(new SolarShareNotification(
            title: $title,
            message: "Message de {$title}.",
            event: 'test.notification',
            url: $url,
            icon: 'bell',
        ));

        return $user->notifications()->latest()->firstOrFail();
    }
}
