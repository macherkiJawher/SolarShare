<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_but_cannot_change_role_or_account_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nouveau Nom',
                'email' => $user->email,
                'phone' => '0600000000',
                'address' => 'Lyon',
                'role' => User::ROLE_ADMIN,
                'is_active' => false,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertSame('Nouveau Nom', $user->name);
        $this->assertSame('0600000000', $user->phone);
        $this->assertSame('Lyon', $user->address);
        $this->assertSame(User::ROLE_USER, $user->role);
        $this->assertTrue($user->is_active);
    }

    public function test_changing_email_requires_otp_verification_and_sends_a_code(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => 'new.address@example.test',
                'phone' => null,
                'address' => null,
            ])
            ->assertRedirect(route('verification.notice'));

        $user->refresh();
        $this->assertSame('new.address@example.test', $user->email);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, EmailOtpNotification::class);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $user->name,
                'email' => $other->email,
                'phone' => null,
                'address' => null,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('email');
    }

    public function test_user_must_provide_the_current_password_to_change_it(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password'), [
                'current_password' => 'wrong-password',
                'password' => 'NewSolarPass2!',
                'password_confirmation' => 'NewSolarPass2!',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors('current_password');

        $this->put(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'NewSolarPass2!',
            'password_confirmation' => 'NewSolarPass2!',
        ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewSolarPass2!', $user->fresh()->password));
    }
}
