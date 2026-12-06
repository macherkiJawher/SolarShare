<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnergyCalculatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'daily_kwh' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'sun_hours' => ['required', 'numeric', 'gt:0', 'max:24'],
            'efficiency_percent' => ['required', 'numeric', 'min:1', 'max:100'],
        ];
    }
}
