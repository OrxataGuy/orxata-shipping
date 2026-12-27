<?php

use App\Http\Controllers\Auth\RegistrationController;
use App\Http\Middleware\EvenResponseTime;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

// Fortify registers the rest of the routes: login, 2FA, email verification...
Route::middleware('guest')->group(function () {
    Route::get('register', [RegistrationController::class, 'create'])->name('register');

    Route::post('register', [RegistrationController::class, 'store'])
        ->middleware(['throttle:register', EvenResponseTime::class])
        ->name('register.store');

    // Fortify's own routes, declared again because it ships them without a rate limit.
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware(['throttle:forgot-password', EvenResponseTime::class])
        ->name('password.email');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:reset-password')
        ->name('password.update');
});
