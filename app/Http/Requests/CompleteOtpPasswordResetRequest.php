<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CompleteOtpPasswordResetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return is_string($this->session()->get('password_reset_challenge_id'))
            && is_string($this->session()->get('password_reset_token'));
    }

    public function rules(): array
    {
        return [
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ];
    }
}
