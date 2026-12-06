<?php

namespace Tests\Feature\Auth;

use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_password_reset_sends_a_hashed_code_and_uses_a_generic_response(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.code'))
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un code de vérification a été envoyé.');

        Notification::assertSentTo($user, EmailOtpNotification::class);
        $notification = Notification::sent($user, EmailOtpNotification::class)->first();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $notification->code);

        $challenge = EmailOtpChallenge::query()
            ->where('purpose', EmailOtpChallenge::PURPOSE_PASSWORD_RESET)
            ->firstOrFail();
        $this->assertSame($user->id, $challenge->user_id);
        $this->assertNotSame($notification->code, $challenge->code_hash);
        $this->assertTrue(Hash::check($notification->code, $challenge->code_hash));
        $this->assertSame(6, strlen((string) $notification->code));
    }

    public function test_valid_code_allows_one_password_reset_and_the_code_cannot_be_reused(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);
        $notification = Notification::sent($user, EmailOtpNotification::class)->first();
        $challengeId = (string) $this->app['session.store']->get('password_otp_challenge_id');

        $this->post(route('password.code.verify'), ['code' => $notification->code])
            ->assertRedirect(route('password.reset'));

        $resetToken = (string) $this->app['session.store']->get('password_reset_token');
        $challenge = EmailOtpChallenge::query()->findOrFail($challengeId);
        $this->assertNotNull($challenge->consumed_at);
        $this->assertNotSame($resetToken, $challenge->reset_token_hash);
        $this->assertTrue(Hash::check($resetToken, $challenge->reset_token_hash));

        $this->get(route('password.reset'))
            ->assertOk()
            ->assertSee('Confirmer le mot de passe')
            ->assertDontSee('name="token"');
        $this->assertSame(
            OtpService::RESULT_USED,
            app(OtpService::class)->verifyPasswordResetCode($challengeId, $notification->code)['status'],
        );

        $this->post(route('password.update'), [
            'password' => 'NewSolarPass2!',
            'password_confirmation' => 'NewSolarPass2!',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.');

        $this->assertTrue(Hash::check('NewSolarPass2!', $user->fresh()->password));
        $this->assertFalse(app(OtpService::class)->completePasswordReset(
            $challengeId,
            $resetToken,
            'AnotherSolarPass3!',
        ));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'NewSolarPass2!',
        ])->assertRedirect('/home');
    }

    public function test_invalid_code_is_limited_after_five_attempts(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);
        $code = Notification::sent($user, EmailOtpNotification::class)->first()->code;
        $wrongCode = $code === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.code.verify'), ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $challenge = EmailOtpChallenge::query()->firstOrFail();
        $this->assertSame(5, $challenge->attempts);
        $this->assertNotNull($challenge->consumed_at);
    }

    public function test_expired_password_code_is_rejected(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);
        $notification = Notification::sent($user, EmailOtpNotification::class)->first();

        Carbon::setTestNow(now()->addMinutes((int) config('services.otp.expires_minutes') + 1));

        try {
            $this->post(route('password.code.verify'), ['code' => $notification->code])
                ->assertSessionHasErrors('code');
            $this->assertFalse(Hash::check('NewSolarPass2!', $user->fresh()->password));
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_unknown_email_receives_the_same_response_without_sending_a_notification(): void
    {
        $response = $this->post(route('password.email'), ['email' => 'unknown@example.test']);

        $response->assertRedirect(route('password.code'))
            ->assertSessionHas('status', 'Si un compte correspond à cette adresse, un code de vérification a été envoyé.');
        Notification::assertNothingSent();
        $this->assertDatabaseHas('email_otp_challenges', [
            'purpose' => EmailOtpChallenge::PURPOSE_PASSWORD_RESET,
            'user_id' => null,
        ]);
    }

    public function test_resend_is_limited_and_a_new_code_invalidates_the_previous_one(): void
    {
        $user = User::factory()->create();
        $this->post(route('password.email'), ['email' => $user->email]);
        $oldCode = Notification::sent($user, EmailOtpNotification::class)->first()->code;

        $this->post(route('password.code.resend'))->assertSessionHas('status');
        Notification::assertSentToTimes($user, EmailOtpNotification::class, 1);

        $emailHash = hash_hmac('sha256', $user->email, (string) config('app.key'));
        RateLimiter::clear('otp:issue:'.EmailOtpChallenge::PURPOSE_PASSWORD_RESET.':'.$emailHash);
        $this->post(route('password.code.resend'))->assertSessionHas('status');

        $notifications = Notification::sent($user, EmailOtpNotification::class);
        Notification::assertSentToTimes($user, EmailOtpNotification::class, 2);
        $this->assertNotSame($oldCode, $notifications->last()->code);
        $challenge = EmailOtpChallenge::query()->firstOrFail();
        $this->assertSame(0, $challenge->attempts);
        $this->assertNull($challenge->consumed_at);

        $this->post(route('password.code.verify'), ['code' => $oldCode])
            ->assertSessionHasErrors('code');
    }

    public function test_code_is_not_generated_or_written_when_only_the_log_mailer_is_configured(): void
    {
        config(['mail.default' => 'log']);
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('email_otp_challenges', 0);
    }

    public function test_prune_command_removes_expired_codes_but_keeps_live_reset_sessions(): void
    {
        $expired = EmailOtpChallenge::query()->create([
            'email_hash' => hash('sha256', 'expired@example.test'),
            'purpose' => EmailOtpChallenge::PURPOSE_PASSWORD_RESET,
            'code_hash' => Hash::make('123456'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
        ]);
        $activeReset = EmailOtpChallenge::query()->create([
            'email_hash' => hash('sha256', 'active@example.test'),
            'purpose' => EmailOtpChallenge::PURPOSE_PASSWORD_RESET,
            'code_hash' => Hash::make('654321'),
            'attempts' => 0,
            'expires_at' => now()->subMinute(),
            'consumed_at' => now()->subMinute(),
            'reset_token_hash' => Hash::make('temporary-reset-token'),
            'reset_token_expires_at' => now()->addMinutes(5),
        ]);

        Artisan::call('otp:prune');

        $this->assertDatabaseMissing('email_otp_challenges', ['id' => $expired->id]);
        $this->assertDatabaseHas('email_otp_challenges', ['id' => $activeReset->id]);
    }
}
