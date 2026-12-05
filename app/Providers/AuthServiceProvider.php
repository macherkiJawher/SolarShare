<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Policies\EquipmentPolicy;
use App\Policies\ReservationPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Equipment::class => EquipmentPolicy::class,
        Reservation::class => ReservationPolicy::class,
    ];
}
