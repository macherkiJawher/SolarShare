<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_an_email_verification_notification(): void
    {
        Notification::fake();

        $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ])->assertRedirect('/home');

        $user = User::where('email', 'amina@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
        $notification = Notification::sent($user, VerifyEmail::class)->first();

        $this->assertSame('Vérifier l’adresse e-mail', $notification->toMail($user)->subject);
    }

    public function test_a_valid_signed_link_verifies_the_user_email(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );

        $this->actingAs($user)->get($url)->assertRedirect('/home');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
}
