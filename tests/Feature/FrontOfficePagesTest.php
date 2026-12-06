<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontOfficePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_front_office_pages_render(): void
    {
        foreach (['/', '/equipment', '/assistant'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        $equipment = Equipment::factory()->create([
            'status' => Equipment::STATUS_AVAILABLE,
        ]);

        $this->get(route('equipment.show', $equipment))
            ->assertStatus(200)
            ->assertSee('Connectez-vous pour réserver');
    }

    public function test_profile_and_reservations_require_a_verified_account(): void
    {
        $this->get('/profile/edit')->assertRedirect(route('login'));
        $this->get('/reservations')->assertRedirect(route('login'));

        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile/edit')->assertStatus(200);
        $this->actingAs($user)->get('/reservations')->assertStatus(200);
    }

    public function test_authentication_pages_use_the_front_office_layout(): void
    {
        foreach (['/login', '/register', '/password/forgot'] as $uri) {
            $this->get($uri)
                ->assertStatus(200)
                ->assertSee('SolarShare');
        }

        $this->get('/password/reset')->assertMethodNotAllowed();
        $this->get('/password/reset/demo-token')->assertNotFound();
        $this->get('/email/verify')->assertNotFound();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get('/verify-email-code')
            ->assertStatus(200)
            ->assertSee('SolarShare');

        $this->get('/password/confirm')
            ->assertStatus(200)
            ->assertSee('SolarShare');
    }
}
