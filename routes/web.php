<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('front.home');
Route::get('/equipment', [App\Http\Controllers\EquipmentController::class, 'index'])->name('equipment.index');
Route::get('/assistant', [App\Http\Controllers\SolarBotController::class, 'index'])->name('assistant.index');
Route::post('/assistant/chat', [App\Http\Controllers\SolarBotController::class, 'chat'])->middleware('throttle:10,1')->name('assistant.chat');
Route::post('/assistant/clear', [App\Http\Controllers\SolarBotController::class, 'clear'])->middleware('throttle:20,1')->name('assistant.clear');
Route::post('/assistant/calculate', [App\Http\Controllers\SolarBotController::class, 'calculate'])->middleware('throttle:10,1')->name('assistant.calculate');

Auth::routes(['verify' => false, 'reset' => false]);

Route::middleware('auth')->group(function () {
    Route::get('/verify-email-code', [App\Http\Controllers\Auth\EmailVerificationCodeController::class, 'show'])
        ->name('verification.notice');
    Route::post('/verify-email-code', [App\Http\Controllers\Auth\EmailVerificationCodeController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('verification.code.verify');
    Route::post('/verify-email-code/resend', [App\Http\Controllers\Auth\EmailVerificationCodeController::class, 'resend'])
        ->middleware('throttle:3,10')
        ->name('verification.resend');
});

Route::middleware('guest')->group(function () {
    Route::get('/password/forgot', [App\Http\Controllers\Auth\OtpPasswordController::class, 'requestForm'])
        ->name('password.request');
    Route::post('/password/email', [App\Http\Controllers\Auth\OtpPasswordController::class, 'sendCode'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/password/code', [App\Http\Controllers\Auth\OtpPasswordController::class, 'codeForm'])
        ->name('password.code');
    Route::post('/password/code/resend', [App\Http\Controllers\Auth\OtpPasswordController::class, 'resendCode'])
        ->middleware('throttle:3,10')
        ->name('password.code.resend');
    Route::post('/password/code/verify', [App\Http\Controllers\Auth\OtpPasswordController::class, 'verifyCode'])
        ->middleware('throttle:10,1')
        ->name('password.code.verify');
    Route::get('/password/new', [App\Http\Controllers\Auth\OtpPasswordController::class, 'resetForm'])
        ->name('password.reset');
    Route::post('/password/reset', [App\Http\Controllers\Auth\OtpPasswordController::class, 'resetPassword'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
    Route::get('/profile/edit', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [App\Http\Controllers\ProfileController::class, 'changePassword'])->name('profile.password');
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [App\Http\Controllers\NotificationController::class, 'read'])->name('notifications.read');
    Route::patch('/notifications/{notification}/unread', [App\Http\Controllers\NotificationController::class, 'unread'])->name('notifications.unread');
    Route::get('/notifications/{notification}/open', [App\Http\Controllers\NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/reservations', [App\Http\Controllers\ReservationController::class, 'index'])->name('reservations.index');
    Route::get('/reservations/received', [App\Http\Controllers\ReservationController::class, 'received'])->name('reservations.received');
    Route::get('/reservations/{reservation}', [App\Http\Controllers\ReservationController::class, 'show'])->name('reservations.show');
    Route::patch('/reservations/{reservation}/accept', [App\Http\Controllers\ReservationController::class, 'accept'])->name('reservations.accept');
    Route::patch('/reservations/{reservation}/reject', [App\Http\Controllers\ReservationController::class, 'reject'])->name('reservations.reject');
    Route::patch('/reservations/{reservation}/cancel', [App\Http\Controllers\ReservationController::class, 'cancel'])->name('reservations.cancel');
    Route::post('/reservations/{reservation}/reviews', [App\Http\Controllers\ReviewController::class, 'store'])->name('reservations.reviews.store');
    Route::post('/assistant/equipment-description', [App\Http\Controllers\SolarBotController::class, 'suggestEquipmentDescription'])
        ->middleware('throttle:5,1')
        ->name('assistant.equipment-description');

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
        Route::patch('/equipment/{equipment}/unavailable', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'unavailable'])->name('equipment.unavailable');
        Route::patch('/equipment/{equipment}/reactivate', [App\Http\Controllers\Admin\EquipmentModerationController::class, 'reactivate'])->name('equipment.reactivate');
        Route::get('/reservations', [App\Http\Controllers\Admin\ReservationManagementController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/{reservation}', [App\Http\Controllers\Admin\ReservationManagementController::class, 'show'])->name('reservations.show');
        Route::patch('/reservations/{reservation}/accept', [App\Http\Controllers\Admin\ReservationManagementController::class, 'accept'])->name('reservations.accept');
        Route::patch('/reservations/{reservation}/reject', [App\Http\Controllers\Admin\ReservationManagementController::class, 'reject'])->name('reservations.reject');
        Route::patch('/reservations/{reservation}/complete', [App\Http\Controllers\Admin\ReservationManagementController::class, 'complete'])->name('reservations.complete');
        Route::patch('/reservations/{reservation}/cancel', [App\Http\Controllers\Admin\ReservationManagementController::class, 'cancel'])->name('reservations.cancel');
        Route::get('/reviews', [App\Http\Controllers\Admin\ReviewModerationController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{review}', [App\Http\Controllers\Admin\ReviewModerationController::class, 'show'])->name('reviews.show');
        Route::patch('/reviews/{review}/publish', [App\Http\Controllers\Admin\ReviewModerationController::class, 'publish'])->name('reviews.publish');
        Route::patch('/reviews/{review}/hide', [App\Http\Controllers\Admin\ReviewModerationController::class, 'hide'])->name('reviews.hide');
    });
