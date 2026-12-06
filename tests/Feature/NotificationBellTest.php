<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class NotificationBellTest extends TestCase
{
    use RefreshDatabase;

    public function test_front_layout_shows_the_unread_count_and_only_the_five_most_recent_notifications(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create(['email_verified_at' => now()]);
        $notifications = [];

        for ($index = 1; $index <= 6; $index++) {
            $notification = $this->createNotification($user, "Aperçu {$index}", "/reservations/{$index}");
            $notification->forceFill(['created_at' => now()->subMinutes(6 - $index)])->save();
            $notifications[] = $notification->fresh();
        }
        $this->createNotification($otherUser, 'Notification d’un autre compte');

        $response = $this->actingAs($user)->get(route('front.home'));

        $response->assertOk()
            ->assertSee('Notifications : 6 non lues', false)
            ->assertSee('Aperçu 2')
            ->assertSee('Aperçu 6')
            ->assertDontSee('Aperçu 1')
            ->assertDontSee('Notification d’un autre compte')
            ->assertSee(route('notifications.index'), false)
            ->assertSee(route('notifications.open', $notifications[5]), false);
    }

    public function test_admin_layout_uses_only_the_authenticated_admins_notifications(): void
    {
        $admin = User::factory()->create([
            'email_verified_at' => now(),
            'role' => User::ROLE_ADMIN,
        ]);
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->createNotification($admin, 'Notification administrateur');
        $this->createNotification($user, 'Notification utilisateur');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Notification administrateur')
            ->assertDontSee('Notification utilisateur')
            ->assertSee(route('notifications.index'), false);
    }

    public function test_front_layout_renders_for_visitors_without_notification_queries_or_errors(): void
    {
        $this->get(route('front.home'))
            ->assertOk()
            ->assertDontSee('Notifications : 0 non lues', false);
    }

    public function test_unsafe_notification_urls_are_not_exposed_in_the_preview(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $notification = $this->createNotification($user, 'Notification sans lien interne', 'https://example.com');

        $this->actingAs($user)
            ->get(route('front.home'))
            ->assertOk()
            ->assertSee('Notification sans lien interne')
            ->assertDontSee('https://example.com')
            ->assertDontSee(route('notifications.open', $notification), false)
            ->assertSee(route('notifications.index'), false);
    }

    private function createNotification(User $user, string $title, string $url = '/notifications'): DatabaseNotification
    {
        $existingIds = $user->notifications()->pluck('id');

        $user->notifyNow(new SolarShareNotification(
            title: $title,
            message: "Message de {$title}.",
            event: 'test.notification',
            url: $url,
            icon: 'bell',
        ));

        return $user->notifications()
            ->whereNotIn('id', $existingIds)
            ->firstOrFail();
    }
}
