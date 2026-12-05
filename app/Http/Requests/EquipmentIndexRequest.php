<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EquipmentIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', 'string', Rule::in(Equipment::CATEGORIES)],
            'location' => ['nullable', 'string', 'max:255'],
            'min_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'max_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'min_power_watt' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'max_power_watt' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'sort' => ['nullable', Rule::in(['price_asc', 'price_desc', 'oldest', 'newest'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->validateRange($validator, 'min_price', 'max_price', 'Le prix minimum ne peut pas dépasser le prix maximum.');
                $this->validateRange($validator, 'min_power_watt', 'max_power_watt', 'La puissance minimale ne peut pas dépasser la puissance maximale.');
            },
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'recherche',
            'category' => 'catégorie',
            'location' => 'localisation',
            'min_price' => 'prix minimum',
            'max_price' => 'prix maximum',
            'min_power_watt' => 'puissance minimale',
            'max_power_watt' => 'puissance maximale',
        ];
    }

    private function validateRange(Validator $validator, string $minimumKey, string $maximumKey, string $message): void
    {
        $minimum = $this->input($minimumKey);
        $maximum = $this->input($maximumKey);

        if (is_numeric($minimum) && is_numeric($maximum) && (float) $minimum > (float) $maximum) {
            $validator->errors()->add($maximumKey, $message);
        }
    }
}
