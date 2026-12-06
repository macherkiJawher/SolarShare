<?php

namespace App\Http\Requests;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['required', 'string', Rule::in(Equipment::CATEGORIES)],
            'brand' => ['nullable', 'string', 'max:100'],
            'power_watt' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'daily_price' => ['required', 'numeric', 'gt:0', 'max:99999999.99', 'decimal:0,2'],
            'location' => ['required', 'string', 'max:255'],
            'image' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:5120',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'category.in' => 'Sélectionnez une catégorie valide.',
            'power_watt.min' => 'La puissance doit être supérieure à zéro.',
            'daily_price.gt' => 'Le prix journalier doit être supérieur à zéro.',
            'daily_price.decimal' => 'Le prix journalier doit comporter au maximum deux décimales.',
            'image.image' => 'Le fichier doit être une image valide.',
            'image.mimes' => 'L’image doit être au format JPG, PNG ou WEBP.',
            'image.mimetypes' => 'Le type MIME de l’image doit être JPG, PNG ou WEBP.',
            'image.max' => 'L’image ne doit pas dépasser 5 Mo.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nom',
            'description' => 'description',
            'category' => 'catégorie',
            'brand' => 'marque',
            'power_watt' => 'puissance',
            'daily_price' => 'prix journalier',
            'location' => 'localisation',
            'image' => 'image',
        ];
    }
}
