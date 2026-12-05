<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackOfficePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_the_admin_area_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_any_admin_page(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/equipment')->assertForbidden();
        $this->get('/admin/reservations')->assertForbidden();
    }

    public function test_admin_can_access_all_prepared_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin);

        foreach (['/admin', '/admin/users', '/admin/equipment', '/admin/reservations'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }
    }
}
