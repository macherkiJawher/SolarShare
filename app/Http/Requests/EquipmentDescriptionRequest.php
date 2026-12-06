<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentDescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(Equipment::CATEGORIES)],
            'brand' => ['nullable', 'string', 'max:100'],
            'power_watt' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'characteristics' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
