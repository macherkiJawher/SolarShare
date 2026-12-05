<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_a_password_without_a_symbol(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'password' => 'Solarshare123',
            'password_confirmation' => 'Solarshare123',
        ])->assertSessionHasErrors('password');

        $this->assertStringContainsString('symbole', session('errors')->first('password'));
    }

    public function test_password_reset_uses_the_same_password_policy(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->from('/password/reset')->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'Solarshare123',
            'password_confirmation' => 'Solarshare123',
        ])->assertSessionHasErrors('password');

        $this->assertStringContainsString('symbole', session('errors')->first('password'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_accepts_a_password_matching_the_shared_policy(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/password/reset', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);

        $this->assertTrue(Hash::check('SolarShare1!', $user->fresh()->password));
    }
}
