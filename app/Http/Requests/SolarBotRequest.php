<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolarBotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:1', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'Écrivez une question pour SolarBot.',
            'message.max' => 'Votre message ne peut pas dépasser 2 000 caractères.',
        ];
    }
}
