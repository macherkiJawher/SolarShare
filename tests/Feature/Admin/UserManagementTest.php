<?php

namespace Tests\Feature\Admin;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_regular_user_cannot_access_admin_users(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));

        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $this->actingAs($user)
            ->get(route('admin.users.index'))
            ->assertForbidden();
        $this->actingAs($user)
            ->patch(route('admin.users.deactivate', User::factory()->create()))
            ->assertForbidden();
    }

    public function test_admin_can_list_search_filter_sort_and_paginate_users(): void
    {
        $admin = $this->admin();
        $match = User::factory()->create([
            'name' => 'Alice Solar',
            'email' => 'alice@solarshare.test',
            'role' => User::ROLE_USER,
            'is_active' => false,
        ]);
        User::factory()->create(['name' => 'Bob Autre', 'role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', [
                'q' => 'alice',
                'role' => User::ROLE_USER,
                'state' => 'inactive',
                'sort' => 'newest',
            ]))
            ->assertOk()
            ->assertSee('alice@solarshare.test')
            ->assertDontSee('Bob Autre')
            ->assertViewHas('users', fn ($users) => $users->total() === 1
                && $users->first()->is($match));

        User::factory()->count(14)->create();
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->count() <= 12
                && $users->hasPages());
    }

    public function test_admin_can_view_user_details_and_histories(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create([
            'name' => 'Utilisateur Détaillé',
            'phone' => '0601020304',
            'address' => '12 rue du Soleil',
        ]);
        $equipment = Equipment::factory()->for($target, 'owner')->create([
            'name' => 'Panneau historique',
            'status' => Equipment::STATUS_AVAILABLE,
        ]);
        $reservation = Reservation::factory()->for($target, 'renter')->create([
            'equipment_id' => $equipment->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertSee('Utilisateur Détaillé')
            ->assertSee('0601020304')
            ->assertSee('12 rue du Soleil')
            ->assertSee('Panneau historique')
            ->assertSee($reservation->status)
            ->assertViewHas('equipments', fn ($equipments) => $equipments->contains($equipment))
            ->assertViewHas('reservations', fn ($reservations) => $reservations->contains($reservation));
    }

    public function test_admin_can_deactivate_user_and_invalidates_only_target_sessions(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create([
            'is_active' => true,
            'remember_token' => 'remember-target',
        ]);
        $other = User::factory()->create();
        DB::table('sessions')->insert([
            ['id' => 'target-session', 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'target', 'last_activity' => now()->timestamp],
            ['id' => 'other-session', 'user_id' => $other->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => 'other', 'last_activity' => now()->timestamp],
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.deactivate', $target))
            ->assertRedirect(route('admin.users.show', $target))
            ->assertSessionHas('success');

        $target->refresh();
        $this->assertFalse($target->is_active);
        $this->assertNull($target->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'target-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session']);

        $this->post('/logout');
        $this->post('/login', [
            'email' => $target->email,
            'password' => 'password',
        ])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_self_or_reactivate_already_active_user(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->patch(route('admin.users.deactivate', $admin))
            ->assertForbidden();

        $this->patch(route('admin.users.reactivate', $admin))
            ->assertForbidden();
    }

    public function test_admin_can_reactivate_user_without_changing_role_or_history(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create([
            'role' => User::ROLE_USER,
            'is_active' => false,
        ]);
        $equipment = Equipment::factory()->for($target, 'owner')->create();
        $reservation = Reservation::factory()->for($target, 'renter')->create([
            'equipment_id' => $equipment->id,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.users.reactivate', $target))
            ->assertRedirect(route('admin.users.show', $target));

        $target->refresh();
        $this->assertTrue($target->is_active);
        $this->assertSame(User::ROLE_USER, $target->role);
        $this->assertDatabaseHas('equipments', ['id' => $equipment->id, 'owner_id' => $target->id]);
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'renter_id' => $target->id]);

        $this->post('/logout');
        $this->post('/login', [
            'email' => $target->email,
            'password' => 'password',
        ])
            ->assertRedirect('/home');
        $this->assertAuthenticatedAs($target);
    }

    public function test_active_session_is_closed_when_account_is_deactivated(): void
    {
        $target = User::factory()->create(['is_active' => false]);

        $this->actingAs($target)
            ->get(route('home'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_cannot_change_role_or_deactivate_another_user(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);
        $other = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('admin.users.deactivate', $other))
            ->assertForbidden();

        $this->put(route('profile.edit'), [
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertSame(User::ROLE_USER, $user->fresh()->role);
    }

    public function test_suspicious_role_and_sensitive_fields_are_not_free_form_updateable(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)
            ->patch('/profile/edit', [
                'role' => User::ROLE_ADMIN,
                'is_active' => false,
                'password' => 'Attacker123!',
            ]);

        $user->refresh();
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => User::ROLE_ADMIN]);
    }
}
