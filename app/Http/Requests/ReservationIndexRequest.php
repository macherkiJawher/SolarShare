<?php

namespace App\Http\Requests;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReservationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', Rule::in(Reservation::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Sélectionnez un statut de réservation valide.',
        ];
    }
}
