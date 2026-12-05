<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use App\Policies\EquipmentPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Equipment::class => EquipmentPolicy::class,
        Reservation::class => ReservationPolicy::class,
        User::class => UserPolicy::class,
    ];
}
