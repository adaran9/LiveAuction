<?php

use App\Http\Controllers\Settings\PaymentMethodController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\VerificationController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('settings/verification', [VerificationController::class, 'edit'])->name('verification.edit');
    Route::post('settings/verification', [VerificationController::class, 'store'])->middleware('throttle:5,1')->name('verification.store');

    Route::get('settings/payment-method', [PaymentMethodController::class, 'edit'])->name('payment-method.edit');
    Route::put('settings/payment-method', [PaymentMethodController::class, 'update'])->middleware('throttle:10,1')->name('payment-method.update');
    Route::delete('settings/payment-method', [PaymentMethodController::class, 'destroy'])->name('payment-method.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/Appearance')->name('appearance.edit');
});
