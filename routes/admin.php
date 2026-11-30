<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('users', [UserController::class, 'index'])->name('users');
    Route::post('users/{user}/block', [UserController::class, 'block'])->whereNumber('user')->name('users.block');
    Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
});
