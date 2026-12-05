<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('front.home');
Route::get('/equipment', [App\Http\Controllers\EquipmentController::class, 'index'])->name('equipment.index');
Route::view('/assistant', 'assistant.index')->name('assistant.index');

Auth::routes(['verify' => true]);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::view('/profile/edit', 'profile.edit')->name('profile.edit');
    Route::view('/reservations', 'reservations.index')->name('reservations.index');

    Route::get('/my-equipment', [App\Http\Controllers\EquipmentController::class, 'mine'])->name('equipment.mine');
    Route::get('/equipment/create', [App\Http\Controllers\EquipmentController::class, 'create'])->name('equipment.create');
    Route::post('/equipment', [App\Http\Controllers\EquipmentController::class, 'store'])->name('equipment.store');
    Route::get('/equipment/{equipment}/edit', [App\Http\Controllers\EquipmentController::class, 'edit'])->name('equipment.edit');
    Route::put('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'update'])->name('equipment.update');
    Route::delete('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'destroy'])->name('equipment.destroy');
});

Route::get('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'show'])->name('equipment.show');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['admin', 'verified'])
    ->group(function () {
        Route::view('/', 'admin.dashboard')->name('dashboard');
        Route::view('/users', 'admin.users.index')->name('users.index');
        Route::view('/equipment', 'admin.equipment.index')->name('equipment.index');
        Route::view('/reservations', 'admin.reservations.index')->name('reservations.index');
    });
