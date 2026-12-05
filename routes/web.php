<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('front.home');
Route::get('/equipment', [App\Http\Controllers\EquipmentController::class, 'index'])->name('equipment.index');
Route::view('/assistant', 'assistant.index')->name('assistant.index');

Auth::routes(['verify' => true]);

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::view('/profile/edit', 'profile.edit')->name('profile.edit');
    Route::get('/reservations', [App\Http\Controllers\ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/received', [App\Http\Controllers\ReservationController::class, 'received'])->name('reservations.received');
    Route::get('/reservations/{reservation}', [App\Http\Controllers\ReservationController::class, 'show'])->name('reservations.show');
    Route::patch('/reservations/{reservation}/accept', [App\Http\Controllers\ReservationController::class, 'accept'])->name('reservations.accept');
    Route::patch('/reservations/{reservation}/reject', [App\Http\Controllers\ReservationController::class, 'reject'])->name('reservations.reject');
    Route::patch('/reservations/{reservation}/cancel', [App\Http\Controllers\ReservationController::class, 'cancel'])->name('reservations.cancel');

    Route::get('/my-equipment', [App\Http\Controllers\EquipmentController::class, 'mine'])->name('equipment.mine');
    Route::get('/equipment/create', [App\Http\Controllers\EquipmentController::class, 'create'])->name('equipment.create');
    Route::post('/equipment', [App\Http\Controllers\EquipmentController::class, 'store'])->name('equipment.store');
    Route::get('/equipment/{equipment}/edit', [App\Http\Controllers\EquipmentController::class, 'edit'])->name('equipment.edit');
    Route::put('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'update'])->name('equipment.update');
    Route::delete('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'destroy'])->name('equipment.destroy');
    Route::patch('/equipment/{equipment}/resubmit', [App\Http\Controllers\EquipmentController::class, 'resubmit'])->name('equipment.resubmit');
    Route::get('/equipment/{equipment}/reservations/create', [App\Http\Controllers\ReservationController::class, 'create'])->name('reservations.create');
    Route::post('/equipment/{equipment}/reservations', [App\Http\Controllers\ReservationController::class, 'store'])->name('reservations.store');
});

Route::get('/equipment/{equipment}', [App\Http\Controllers\EquipmentController::class, 'show'])->name('equipment.show');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['admin', 'verified'])
    ->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/users', [App\Http\Controllers\Admin\UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [App\Http\Controllers\Admin\UserManagementController::class, 'show'])->name('users.show');
        Route::patch('/users/{user}/deactivate', [App\Http\Controllers\Admin\UserManagementController::class, 'deactivate'])->name('users.deactivate');
        Route::patch('/users/{user}/reactivate', [App\Http\Controllers\Admin\UserManagementController::class, 'reactivate'])->name('users.reactivate');
        Route::get('/equipment', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'index'])->name('equipment.index');
        Route::get('/equipment/{equipment}', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'show'])->name('equipment.show');
        Route::patch('/equipment/{equipment}/approve', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'approve'])->name('equipment.approve');
        Route::patch('/equipment/{equipment}/reject', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'reject'])->name('equipment.reject');
        Route::patch('/equipment/{equipment}/suspend', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'suspend'])->name('equipment.suspend');
        Route::patch('/equipment/{equipment}/reactivate', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'reactivate'])->name('equipment.reactivate');
        Route::get('/reservations', [App\Http\Controllers\Admin\ReservationManagementController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/{reservation}', [App\Http\Controllers\Admin\ReservationManagementController::class, 'show'])->name('reservations.show');
        Route::patch('/reservations/{reservation}/cancel', [App\Http\Controllers\Admin\ReservationManagementController::class, 'cancel'])->name('reservations.cancel');
    });
