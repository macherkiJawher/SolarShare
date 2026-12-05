<?php

namespace App\Http\Requests;

use App\Models\Equipment;

class UpdateEquipmentRequest extends StoreEquipmentRequest
{
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && $this->user()?->can('update', $equipment) === true;
    }
}
