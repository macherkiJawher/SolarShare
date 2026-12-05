<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminEquipmentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'string', Rule::in(Equipment::STATUSES)],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'name'])],
        ];
    }

    public function messages(): array
    {
        return [
            'status.in' => 'Sélectionnez un statut d’équipement valide.',
        ];
    }
}
