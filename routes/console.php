<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('reservations:send-reminders')
    ->hourly()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('otp:prune')
    ->daily()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
