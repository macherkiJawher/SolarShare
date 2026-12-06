<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmailOtpChallenge extends Model
{
    public const PURPOSE_EMAIL_VERIFICATION = 'email_verification';
    public const PURPOSE_PASSWORD_RESET = 'password_reset';

    protected $fillable = [
        'email_hash',
        'purpose',
        'user_id',
        'code_hash',
        'attempts',
        'expires_at',
        'consumed_at',
        'reset_token_hash',
        'reset_token_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'reset_token_expires_at' => 'datetime',
        ];
    }
}
