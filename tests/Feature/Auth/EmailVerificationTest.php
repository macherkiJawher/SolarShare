<?php

namespace Tests\Feature\Auth;

use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Notification::fake();
    }

    public function test_registration_sends_a_hashed_six_digit_email_code_and_verifies_the_user(): void
    {
        $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'amina@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'amina@example.com')->firstOrFail();
        Notification::assertSentTo($user, EmailOtpNotification::class);
        $notification = Notification::sent($user, EmailOtpNotification::class)->first();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $notification->code);

        $challenge = EmailOtpChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(EmailOtpChallenge::PURPOSE_EMAIL_VERIFICATION, $challenge->purpose);
        $this->assertNotSame($notification->code, $challenge->code_hash);
        $this->assertTrue(Hash::check($notification->code, $challenge->code_hash));
        $this->assertSame(0, $challenge->attempts);
        $this->assertFalse($user->hasVerifiedEmail());

        $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => $notification->code])
            ->assertRedirect(route('home'))
            ->assertSessionHas('success');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertNotNull($challenge->fresh()->consumed_at);
        $this->assertSame(
            \App\Services\OtpService::RESULT_USED,
            app(\App\Services\OtpService::class)->verifyEmailCode($user->fresh(), $notification->code),
        );
    }

    public function test_incorrect_code_is_limited_and_expired_code_is_rejected(): void
    {
        $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'attempts@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);
        $user = User::where('email', 'attempts@example.com')->firstOrFail();
        $code = Notification::sent($user, EmailOtpNotification::class)->first()->code;
        $wrongCode = $code === '000000' ? '000001' : '000000';

        for ($attempt = 1; $attempt < 5; $attempt++) {
            $this->actingAs($user)
                ->post(route('verification.code.verify'), ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $this->post(route('verification.code.verify'), ['code' => $wrongCode])
            ->assertSessionHasErrors('code');
        $challenge = EmailOtpChallenge::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(5, $challenge->attempts);
        $this->assertNotNull($challenge->consumed_at);

        $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => '123456'])
            ->assertSessionHasErrors('code');
    }

    public function test_expired_code_cannot_verify_the_address(): void
    {
        $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'expired@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);
        $user = User::where('email', 'expired@example.com')->firstOrFail();
        $notification = Notification::sent($user, EmailOtpNotification::class)->first();

        Carbon::setTestNow(now()->addMinutes((int) config('services.otp.expires_minutes') + 1));

        try {
            $this->actingAs($user)
                ->post(route('verification.code.verify'), ['code' => $notification->code])
                ->assertSessionHasErrors('code');
            $this->assertFalse($user->fresh()->hasVerifiedEmail());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_code_sent_to_one_account_cannot_verify_another_account(): void
    {
        $this->post('/register', [
            'name' => 'First User',
            'email' => 'first@example.test',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);
        $firstUser = User::where('email', 'first@example.test')->firstOrFail();
        $code = Notification::sent($firstUser, EmailOtpNotification::class)->first()->code;
        $secondUser = User::factory()->unverified()->create();

        $this->actingAs($secondUser)
            ->post(route('verification.code.verify'), ['code' => $code])
            ->assertSessionHasErrors('code');

        $this->assertFalse($secondUser->fresh()->hasVerifiedEmail());
    }

    public function test_resending_replaces_the_old_code_and_is_rate_limited(): void
    {
        $this->post('/register', [
            'name' => 'Amina Ben Ali',
            'email' => 'resend@example.com',
            'password' => 'SolarShare1!',
            'password_confirmation' => 'SolarShare1!',
        ]);
        $user = User::where('email', 'resend@example.com')->firstOrFail();
        $oldCode = Notification::sent($user, EmailOtpNotification::class)->first()->code;

        $this->actingAs($user)
            ->post(route('verification.resend'))
            ->assertSessionHas('status');
        Notification::assertSentToTimes($user, EmailOtpNotification::class, 1);

        $emailHash = hash_hmac('sha256', $user->email, (string) config('app.key'));
        RateLimiter::clear('otp:issue:'.EmailOtpChallenge::PURPOSE_EMAIL_VERIFICATION.':'.$emailHash);

        $this->post(route('verification.resend'))->assertSessionHas('status');
        Notification::assertSentToTimes($user, EmailOtpNotification::class, 2);

        $newCode = Notification::sent($user, EmailOtpNotification::class)->last()->code;
        $this->assertNotSame($oldCode, $newCode);
        $this->post(route('verification.code.verify'), ['code' => $oldCode])
            ->assertSessionHasErrors('code');
        $this->post(route('verification.code.verify'), ['code' => $newCode])
            ->assertRedirect(route('home'));
    }
}
