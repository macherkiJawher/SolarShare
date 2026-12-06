<?php

namespace App\Services;

class EnergyCalculatorService
{
    /**
     * @return array{daily_kwh: float, sun_hours: float, efficiency_percent: float, estimated_kw: float}
     */
    public function calculate(float $dailyKwh, float $sunHours, float $efficiencyPercent): array
    {
        return [
            'daily_kwh' => $dailyKwh,
            'sun_hours' => $sunHours,
            'efficiency_percent' => $efficiencyPercent,
            'estimated_kw' => round($dailyKwh / ($sunHours * ($efficiencyPercent / 100)), 2),
        ];
    }
}
