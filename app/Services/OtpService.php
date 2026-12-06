<?php

namespace App\Services;

use App\Models\EmailOtpChallenge;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class OtpService
{
    public const RESULT_SENT = 'sent';
    public const RESULT_COOLDOWN = 'cooldown';
    public const RESULT_MAIL_UNAVAILABLE = 'mail_unavailable';
    public const RESULT_VERIFIED = 'verified';
    public const RESULT_INVALID = 'invalid';
    public const RESULT_EXPIRED = 'expired';
    public const RESULT_USED = 'used';
    public const RESULT_LOCKED = 'locked';

    public function sendEmailVerificationCode(User $user): array
    {
        return $this->issue(
            $user->email,
            EmailOtpChallenge::PURPOSE_EMAIL_VERIFICATION,
            $user,
        );
    }

    public function requestPasswordResetCode(string $email): array
    {
        $normalizedEmail = $this->normalizeEmail($email);
        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
            ->first();

        return $this->issue(
            $normalizedEmail,
            EmailOtpChallenge::PURPOSE_PASSWORD_RESET,
            $user,
        );
    }

    public function verifyEmailCode(User $user, string $code): string
    {
        $result = DB::transaction(function () use ($user, $code): string {
            $challenge = EmailOtpChallenge::query()
                ->where('email_hash', $this->emailHash($user->email))
                ->where('purpose', EmailOtpChallenge::PURPOSE_EMAIL_VERIFICATION)
                ->where('user_id', $user->getKey())
                ->lockForUpdate()
                ->first();

            if ($challenge === null) {
                return self::RESULT_INVALID;
            }

            return $this->verifyChallenge($challenge, $code);
        });

        if ($result === self::RESULT_VERIFIED) {
            $user->markEmailAsVerified();
        }

        return $result;
    }

    /**
     * @return array{status: string, reset_token?: string}
     */
    public function verifyPasswordResetCode(string $challengeId, string $code): array
    {
        return DB::transaction(function () use ($challengeId, $code): array {
            $challenge = EmailOtpChallenge::query()
                ->whereKey($challengeId)
                ->where('purpose', EmailOtpChallenge::PURPOSE_PASSWORD_RESET)
                ->lockForUpdate()
                ->first();

            if ($challenge === null) {
                return ['status' => self::RESULT_INVALID];
            }

            $result = $this->verifyChallenge($challenge, $code);
            if ($result !== self::RESULT_VERIFIED) {
                return ['status' => $result];
            }

            $user = $challenge->user_id === null
                ? null
                : User::query()->find($challenge->user_id);

            if ($user === null || $challenge->email_hash !== $this->emailHash($user->email)) {
                return ['status' => self::RESULT_INVALID];
            }

            $resetToken = Str::random(64);
            $challenge->forceFill([
                'reset_token_hash' => Hash::make($resetToken),
                'reset_token_expires_at' => now()->addMinutes(max(1, (int) config('services.otp.reset_minutes', 15))),
            ])->save();

            return [
                'status' => self::RESULT_VERIFIED,
                'reset_token' => $resetToken,
            ];
        });
    }

    public function hasValidPasswordResetToken(string $challengeId, string $resetToken): bool
    {
        $challenge = EmailOtpChallenge::query()
            ->whereKey($challengeId)
            ->where('purpose', EmailOtpChallenge::PURPOSE_PASSWORD_RESET)
            ->whereNotNull('consumed_at')
            ->whereNotNull('reset_token_hash')
            ->where('reset_token_expires_at', '>', now())
            ->first();

        return $challenge !== null
            && Hash::check($resetToken, $challenge->reset_token_hash);
    }

    public function completePasswordReset(string $challengeId, string $resetToken, string $password): bool
    {
        return DB::transaction(function () use ($challengeId, $resetToken, $password): bool {
            $challenge = EmailOtpChallenge::query()
                ->whereKey($challengeId)
                ->where('purpose', EmailOtpChallenge::PURPOSE_PASSWORD_RESET)
                ->whereNotNull('consumed_at')
                ->whereNotNull('reset_token_hash')
                ->where('reset_token_expires_at', '>', now())
                ->lockForUpdate()
                ->first();

            if ($challenge === null || ! Hash::check($resetToken, $challenge->reset_token_hash)) {
                return false;
            }

            $user = User::query()->whereKey($challenge->user_id)->lockForUpdate()->first();
            if ($user === null || $challenge->email_hash !== $this->emailHash($user->email)) {
                return false;
            }

            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            $challenge->forceFill([
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
            ])->save();

            return true;
        });
    }

    private function issue(string $email, string $purpose, ?User $user): array
    {
        if (config('mail.default') === 'log') {
            return [
                'status' => self::RESULT_MAIL_UNAVAILABLE,
                'challenge_id' => null,
                'retry_after' => 0,
            ];
        }

        $emailHash = $this->emailHash($email);
        $limiterKey = 'otp:issue:'.$purpose.':'.$emailHash;
        $existing = EmailOtpChallenge::query()
            ->where('email_hash', $emailHash)
            ->where('purpose', $purpose)
            ->first();

        if (RateLimiter::tooManyAttempts($limiterKey, 1)) {
            return [
                'status' => self::RESULT_COOLDOWN,
                'challenge_id' => $existing?->getKey(),
                'retry_after' => RateLimiter::availableIn($limiterKey),
            ];
        }

        $cooldownSeconds = max(1, (int) config('services.otp.resend_cooldown_seconds', 60));
        RateLimiter::hit($limiterKey, $cooldownSeconds);
        do {
            $code = sprintf('%06d', random_int(0, 999999));
        } while ($existing !== null && Hash::check($code, $existing->code_hash));

        $challenge = EmailOtpChallenge::query()->updateOrCreate(
            [
                'email_hash' => $emailHash,
                'purpose' => $purpose,
            ],
            [
                'user_id' => $user?->getKey(),
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(max(1, (int) config('services.otp.expires_minutes', 10))),
                'consumed_at' => null,
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
            ],
        );

        if ($user !== null) {
            Notification::send($user, new EmailOtpNotification($code, $purpose));
        }

        return [
            'status' => self::RESULT_SENT,
            'challenge_id' => $challenge->getKey(),
            'retry_after' => $cooldownSeconds,
        ];
    }

    private function verifyChallenge(EmailOtpChallenge $challenge, string $code): string
    {
        if ($challenge->consumed_at !== null) {
            return self::RESULT_USED;
        }

        if ($challenge->expires_at->isPast()) {
            return self::RESULT_EXPIRED;
        }

        $maxAttempts = max(1, (int) config('services.otp.max_attempts', 5));
        if ($challenge->attempts >= $maxAttempts) {
            return self::RESULT_LOCKED;
        }

        if (! Hash::check($code, $challenge->code_hash)) {
            $challenge->attempts++;
            if ($challenge->attempts >= $maxAttempts) {
                $challenge->consumed_at = now();
            }
            $challenge->save();

            return $challenge->attempts >= $maxAttempts
                ? self::RESULT_LOCKED
                : self::RESULT_INVALID;
        }

        $challenge->consumed_at = now();
        $challenge->save();

        return self::RESULT_VERIFIED;
    }

    private function emailHash(string $email): string
    {
        return hash_hmac('sha256', $this->normalizeEmail($email), (string) config('app.key'));
    }

    private function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
