<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use App\Notifications\SolarShareNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class EquipmentNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_submission_notifies_active_admins_only_and_resubmission_notifies_again(): void
    {
        $owner = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $activeAdmin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $secondActiveAdmin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $inactiveAdmin = $this->activeUser(['role' => User::ROLE_ADMIN, 'is_active' => false]);

        $this->actingAs($owner)
            ->post(route('equipment.store'), $this->equipmentData())
            ->assertRedirect(route('equipment.mine'));

        $equipment = Equipment::query()->firstOrFail();
        $metadata = ['equipment_id' => $equipment->getKey()];
        $url = route('admin.equipment.show', $equipment, false);
        foreach ([$activeAdmin, $secondActiveAdmin] as $admin) {
            $this->assertNotification(
                $admin,
                'equipment.submitted',
                $url,
                $metadata,
                'a été soumis pour validation',
                'Nouvel équipement à valider',
            );
        }
        $this->assertCount(0, $inactiveAdmin->notifications);
        $this->assertCount(0, $owner->notifications);

        $equipment->status = Equipment::STATUS_DRAFT;
        $equipment->moderation_note = 'Complément nécessaire avant validation.';
        $equipment->save();

        $this->patch(route('equipment.resubmit', $equipment))
            ->assertRedirect(route('equipment.mine'));

        $this->assertCount(2, $activeAdmin->notifications);
        $this->assertCount(2, $secondActiveAdmin->notifications);
        $this->assertCount(0, $inactiveAdmin->notifications);
    }

    public function test_approval_notifies_the_active_owner_once(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $equipment = $this->equipment($owner, Equipment::STATUS_PENDING);

        $this->actingAs($admin)
            ->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect();
        $this->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect();

        $this->assertNotification(
            $owner,
            'equipment.approved',
            route('equipment.show', $equipment, false),
            ['equipment_id' => $equipment->getKey()],
            'a été approuvé',
            'Équipement approuvé',
        );
        $this->assertCount(1, $owner->notifications);
        $this->assertCount(0, $admin->notifications);
    }

    public function test_rejection_notifies_owner_with_the_validated_reason(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $equipment = $this->equipment($owner, Equipment::STATUS_PENDING);
        $reason = 'La description doit préciser les informations techniques.';

        $this->actingAs($admin)
            ->patch(route('admin.equipment.reject', $equipment), ['moderation_note' => $reason])
            ->assertRedirect();

        $this->assertNotification(
            $owner,
            'equipment.returned_for_correction',
            route('equipment.show', $equipment, false),
            ['equipment_id' => $equipment->getKey()],
            $reason,
            'Équipement à corriger',
        );
    }

    public function test_suspension_notifies_owner_with_the_validated_reason(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $equipment = $this->equipment($owner, Equipment::STATUS_AVAILABLE);
        $reason = 'Cet équipement doit être retiré pendant une vérification.';

        $this->actingAs($admin)
            ->patch(route('admin.equipment.suspend', $equipment), ['moderation_note' => $reason])
            ->assertRedirect();

        $this->assertNotification(
            $owner,
            'equipment.suspended',
            route('equipment.show', $equipment, false),
            ['equipment_id' => $equipment->getKey()],
            $reason,
            'Équipement suspendu',
        );
    }

    public function test_reactivation_notifies_owner(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $equipment = $this->equipment($owner, Equipment::STATUS_SUSPENDED);

        $this->actingAs($admin)
            ->patch(route('admin.equipment.reactivate', $equipment))
            ->assertRedirect();

        $this->assertNotification(
            $owner,
            'equipment.reactivated',
            route('equipment.show', $equipment, false),
            ['equipment_id' => $equipment->getKey()],
            'a été réactivé',
            'Équipement réactivé',
        );
    }

    public function test_marking_equipment_unavailable_notifies_its_owner(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $owner = $this->activeUser();
        $equipment = $this->equipment($owner, Equipment::STATUS_AVAILABLE);
        $reason = 'Le propriétaire ne peut pas louer cet équipement temporairement.';

        $this->actingAs($admin)
            ->patch(route('admin.equipment.unavailable', $equipment), ['moderation_note' => $reason])
            ->assertRedirect();

        $this->assertNotification(
            $owner,
            'equipment.unavailable',
            route('equipment.show', $equipment, false),
            ['equipment_id' => $equipment->getKey()],
            $reason,
            'Équipement rendu indisponible',
        );
    }

    public function test_failed_moderation_and_inactive_owners_receive_no_notifications(): void
    {
        $admin = $this->activeUser(['role' => User::ROLE_ADMIN]);
        $inactiveOwner = $this->activeUser(['is_active' => false]);
        $equipment = $this->equipment($inactiveOwner, Equipment::STATUS_PENDING);

        $this->actingAs($admin)
            ->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect();
        $this->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect();

        $draft = $this->equipment($inactiveOwner, Equipment::STATUS_DRAFT);
        $this->patch(route('admin.equipment.approve', $draft))
            ->assertRedirect();

        $this->assertCount(0, $inactiveOwner->notifications);
        $this->assertCount(0, $admin->notifications);
    }

    private function activeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email_verified_at' => now(),
            'is_active' => true,
        ], $attributes));
    }

    private function equipment(User $owner, string $status): Equipment
    {
        return Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau solaire de test',
            'status' => $status,
        ]);
    }

    private function equipmentData(): array
    {
        return [
            'name' => 'Panneau soumis',
            'description' => 'Description complète de cet équipement solaire.',
            'category' => Equipment::CATEGORIES[0],
            'brand' => 'SolarShare',
            'power_watt' => 850,
            'daily_price' => '18.50',
            'location' => 'Lyon',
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
