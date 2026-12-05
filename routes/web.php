<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('front.home');
Route::view('/equipment', 'equipment.index')->name('equipment.index');
Route::get('/equipment/{slug}', fn (string $slug) => view('equipment.show', ['slug' => $slug]))
    ->name('equipment.show');
Route::view('/assistant', 'assistant.index')->name('assistant.index');

Auth::routes(['verify' => true]);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::view('/profile/edit', 'profile.edit')->name('profile.edit');
    Route::view('/reservations', 'reservations.index')->name('reservations.index');
});

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['admin', 'verified'])
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::view('/users', 'admin.users.index')->name('users.index');
        Route::view('/equipment', 'admin.equipment.index')->name('equipment.index');
        Route::view('/reservations', 'admin.reservations.index')->name('reservations.index');
    });
