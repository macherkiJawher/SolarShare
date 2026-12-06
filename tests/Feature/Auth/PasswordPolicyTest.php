<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordPolicyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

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
        $this->post(route('password.email'), ['email' => $user->email]);
        $code = Notification::sent($user, EmailOtpNotification::class)->first()->code;
        $this->post(route('password.code.verify'), ['code' => $code])
            ->assertRedirect(route('password.reset'));

        $this->from(route('password.reset'))->post(route('password.update'), [
            'password' => 'Solarshare123',
            'password_confirmation' => 'Solarshare123',
        ])->assertSessionHasErrors('password');

        $this->assertStringContainsString('symbole', session('errors')->first('password'));
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_password_reset_accepts_a_password_matching_the_shared_policy(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);
        $code = Notification::sent($user, EmailOtpNotification::class)->first()->code;
        $this->post(route('password.code.verify'), ['code' => $code]);

        $this->post(route('password.update'), [
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('SolarShare1!', $user->fresh()->password));
    }
}
