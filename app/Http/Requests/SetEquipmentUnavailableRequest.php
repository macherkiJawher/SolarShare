<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SetEquipmentUnavailableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'moderation_note' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['moderation_note' => 'motif d’indisponibilité'];
    }
}
