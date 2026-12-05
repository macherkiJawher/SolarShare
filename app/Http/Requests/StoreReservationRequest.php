<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after:start_date'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'La date de début doit être aujourd’hui ou ultérieure.',
            'end_date.after' => 'La date de fin doit être postérieure à la date de début.',
        ];
    }

    public function attributes(): array
    {
        return [
            'start_date' => 'date de début',
            'end_date' => 'date de fin',
            'message' => 'message',
        ];
    }
}
