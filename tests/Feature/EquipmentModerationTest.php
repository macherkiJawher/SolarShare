<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EquipmentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_moderation_pages_require_admin_access(): void
    {
        $equipment = Equipment::factory()->create(['status' => Equipment::STATUS_PENDING]);

        $this->get(route('admin.equipment.index'))->assertRedirect(route('login'));
        $this->get(route('admin.equipment.show', $equipment))->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($user);
        $this->get(route('admin.equipment.index'))->assertForbidden();
        $this->patch(route('admin.equipment.approve', $equipment))->assertForbidden();
    }

    public function test_admin_can_approve_pending_equipment(): void
    {
        $admin = $this->admin();
        $equipment = Equipment::factory()->create([
            'status' => Equipment::STATUS_PENDING,
            'moderation_note' => 'Note ancienne',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect(route('admin.equipment.show', $equipment));

        $equipment->refresh();
        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->status);
        $this->assertNull($equipment->moderation_note);
    }

    public function test_admin_can_reject_and_owner_can_read_correct_and_resubmit(): void
    {
        $owner = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_PENDING,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.reject', $equipment), [
                'moderation_note' => 'La description doit préciser les informations techniques.',
            ])
            ->assertRedirect(route('admin.equipment.show', $equipment));

        $equipment->refresh();
        $this->assertSame(Equipment::STATUS_DRAFT, $equipment->status);
        $this->assertSame('La description doit préciser les informations techniques.', $equipment->moderation_note);

        $this->actingAs($owner)
            ->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee('À corriger')
            ->assertSee('Motif de correction')
            ->assertSee('La description doit préciser les informations techniques.');

        $this->put(route('equipment.update', $equipment), [
            'name' => 'Panneau corrigé',
            'description' => 'La description contient maintenant les caractéristiques demandées.',
            'category' => Equipment::CATEGORIES[0],
            'brand' => 'SolarShare',
            'power_watt' => 750,
            'daily_price' => '19.50',
            'location' => 'Lyon',
            'status' => Equipment::STATUS_AVAILABLE,
        ])->assertRedirect(route('equipment.mine'));

        $this->assertSame(Equipment::STATUS_DRAFT, $equipment->fresh()->status);
        $this->assertSame('La description doit préciser les informations techniques.', $equipment->fresh()->moderation_note);
        $this->assertSame('Panneau corrigé', $equipment->fresh()->name);

        $this->actingAs($owner)
            ->patch(route('equipment.resubmit', $equipment))
            ->assertRedirect(route('equipment.mine'));

        $equipment->refresh();
        $this->assertSame(Equipment::STATUS_PENDING, $equipment->status);
        $this->assertSame('La description doit préciser les informations techniques.', $equipment->moderation_note);

        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect(route('admin.equipment.show', $equipment));
        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->fresh()->status);
    }

    public function test_reject_requires_a_moderation_note(): void
    {
        $equipment = Equipment::factory()->create(['status' => Equipment::STATUS_PENDING]);

        $this->actingAs($this->admin())
            ->from(route('admin.equipment.show', $equipment))
            ->patch(route('admin.equipment.reject', $equipment), ['moderation_note' => ''])
            ->assertRedirect(route('admin.equipment.show', $equipment))
            ->assertSessionHasErrors('moderation_note');

        $this->assertSame(Equipment::STATUS_PENDING, $equipment->fresh()->status);
    }

    public function test_admin_can_suspend_and_reactivate_equipment(): void
    {
        $owner = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.suspend', $equipment), [
                'moderation_note' => 'Cet équipement ne respecte plus les règles de publication.',
            ])
            ->assertRedirect(route('admin.equipment.show', $equipment));

        $equipment->refresh();
        $this->assertSame(Equipment::STATUS_SUSPENDED, $equipment->status);
        $this->assertSame('Cet équipement ne respecte plus les règles de publication.', $equipment->moderation_note);

        $this->actingAs($owner)
            ->get(route('equipment.mine'))
            ->assertOk()
            ->assertSee('Cet équipement ne respecte plus les règles de publication.');

        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.reactivate', $equipment))
            ->assertRedirect(route('admin.equipment.show', $equipment));

        $equipment->refresh();
        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->status);
        $this->assertNull($equipment->moderation_note);
        $this->get(route('equipment.index'))->assertSee($equipment->name);
    }

    public function test_admin_can_mark_available_equipment_unavailable_and_reactivate_it(): void
    {
        $admin = $this->admin();
        $owner = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.equipment.unavailable', $equipment), [
                'moderation_note' => 'Le propriétaire a demandé une indisponibilité temporaire.',
            ])
            ->assertRedirect(route('admin.equipment.show', $equipment))
            ->assertSessionHas('success');

        $this->assertSame(Equipment::STATUS_UNAVAILABLE, $equipment->fresh()->status);

        $this->patch(route('admin.equipment.reactivate', $equipment))
            ->assertRedirect(route('admin.equipment.show', $equipment));

        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->fresh()->status);
        $this->assertNull($equipment->fresh()->moderation_note);
    }

    public function test_admin_unavailable_transition_requires_reason_and_non_admin_is_forbidden(): void
    {
        $equipment = Equipment::factory()->create(['status' => Equipment::STATUS_AVAILABLE]);
        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.unavailable', $equipment), ['moderation_note' => ''])
            ->assertSessionHasErrors('moderation_note');
        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->fresh()->status);

        $this->actingAs(User::factory()->create(['role' => User::ROLE_USER]))
            ->patch(route('admin.equipment.unavailable', $equipment), [
                'moderation_note' => 'Motif de test assez long.',
            ])
            ->assertForbidden();
    }

    public function test_suspended_equipment_disappears_from_public_catalogue(): void
    {
        $equipment = Equipment::factory()->create(['status' => Equipment::STATUS_AVAILABLE]);

        $this->actingAs($this->admin())
            ->patch(route('admin.equipment.suspend', $equipment), [
                'moderation_note' => 'Suspension temporaire pour vérification.',
            ]);

        $this->get(route('equipment.index'))->assertDontSee($equipment->name);
    }

    public function test_invalid_transitions_are_refused_and_double_processing_is_safe(): void
    {
        $equipment = Equipment::factory()->create(['status' => Equipment::STATUS_DRAFT]);
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.equipment.approve', $equipment))
            ->assertRedirect(route('admin.equipment.show', $equipment));
        $this->assertSame(Equipment::STATUS_DRAFT, $equipment->fresh()->status);

        $equipment->update(['status' => Equipment::STATUS_PENDING]);
        $this->patch(route('admin.equipment.approve', $equipment))->assertRedirect();
        $this->patch(route('admin.equipment.approve', $equipment))->assertRedirect();
        $this->assertSame(Equipment::STATUS_AVAILABLE, $equipment->fresh()->status);
    }

    public function test_owner_cannot_resubmit_regular_draft_or_other_users_rejection(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $equipment = Equipment::factory()->for($owner, 'owner')->create([
            'status' => Equipment::STATUS_DRAFT,
            'moderation_note' => null,
        ]);

        $this->actingAs($owner)->patch(route('equipment.resubmit', $equipment))->assertForbidden();

        $equipment->update(['moderation_note' => 'Motif enregistré']);
        $this->actingAs($other)->patch(route('equipment.resubmit', $equipment))->assertForbidden();
    }

    public function test_dashboard_counts_real_statuses_and_only_rejected_drafts(): void
    {
        Equipment::factory()->create(['status' => Equipment::STATUS_PENDING]);
        Equipment::factory()->create(['status' => Equipment::STATUS_AVAILABLE]);
        Equipment::factory()->create(['status' => Equipment::STATUS_SUSPENDED]);
        Equipment::factory()->create([
            'status' => Equipment::STATUS_DRAFT,
            'moderation_note' => 'Rejet réel',
        ]);
        Equipment::factory()->create([
            'status' => Equipment::STATUS_DRAFT,
            'moderation_note' => null,
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['total'] === 5
                && $stats['pending'] === 1
                && $stats['available'] === 1
                && $stats['suspended'] === 1
                && $stats['rejected'] === 1);
    }

    public function test_admin_filters_and_searches_equipment_list(): void
    {
        $owner = User::factory()->create(['name' => 'Propriétaire Recherche']);
        $match = Equipment::factory()->for($owner, 'owner')->create([
            'name' => 'Panneau administration',
            'status' => Equipment::STATUS_PENDING,
        ]);
        Equipment::factory()->create(['status' => Equipment::STATUS_AVAILABLE]);

        $this->actingAs($this->admin())
            ->get(route('admin.equipment.index', [
                'q' => 'Propriétaire',
                'status' => Equipment::STATUS_PENDING,
            ]))
            ->assertOk()
            ->assertSee('Panneau administration')
            ->assertViewHas('equipments', fn ($equipments) => $equipments->total() === 1
                && $equipments->first()->is($match));
    }

    public function test_admin_equipment_detail_displays_a_saved_image_and_falls_back_when_it_is_missing(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $owner = User::factory()->create();
        $imagePath = 'equipments/admin-preview.png';
        Storage::disk('public')->put($imagePath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'));
        $withImage = Equipment::factory()->for($owner, 'owner')->create([
            'image' => $imagePath,
            'status' => Equipment::STATUS_PENDING,
        ]);
        $withoutImage = Equipment::factory()->for($owner, 'owner')->create([
            'image' => 'equipment-images/missing.png',
            'status' => Equipment::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.equipment.index'))
            ->assertOk()
            ->assertSee('/storage/'.$imagePath);

        $this->get(route('admin.equipment.show', $withImage))
            ->assertOk()
            ->assertSee('/storage/'.$imagePath);

        $this->get(route('admin.equipment.show', $withoutImage))
            ->assertOk()
            ->assertSee('images/equipment-placeholder.svg')
            ->assertDontSee('equipment-images/missing.png');
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }
}
