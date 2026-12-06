<?php

namespace App\Console\Commands;

use App\Models\EmailOtpChallenge;
use Illuminate\Console\Command;

class PruneExpiredOtpChallenges extends Command
{
    protected $signature = 'otp:prune';

    protected $description = 'Remove expired one-time password challenges';

    public function handle(): int
    {
        $deleted = EmailOtpChallenge::query()
            ->where('expires_at', '<', now())
            ->where(function ($query): void {
                $query->whereNull('reset_token_expires_at')
                    ->orWhere('reset_token_expires_at', '<', now());
            })
            ->delete();

        $this->info("Removed {$deleted} expired OTP challenge(s).");

        return self::SUCCESS;
    }
}
