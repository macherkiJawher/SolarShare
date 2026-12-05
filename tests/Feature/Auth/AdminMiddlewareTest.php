<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/__tests/admin', fn () => response()->noContent())
            ->middleware('admin');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/__tests/admin')->assertRedirect(route('login'));
    }

    public function test_regular_user_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $this->actingAs($user)
            ->get('/__tests/admin')
            ->assertForbidden();
    }

    public function test_admin_is_allowed(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->get('/__tests/admin')
            ->assertNoContent();
    }
}
