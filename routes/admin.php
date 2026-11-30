<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DisputeController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VerificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::controller(ModerationController::class)->group(function () {
        Route::get('auctions', 'listings')->name('auctions');
        Route::post('auctions/{auction}/hide', 'hide')->whereNumber('auction')->name('auctions.hide');
        Route::post('auctions/{auction}/restore', 'restore')->whereNumber('auction')->name('auctions.restore');
        Route::get('reports', 'reports')->name('reports');
        Route::post('reports/{report}/dismiss', 'dismiss')->whereNumber('report')->name('reports.dismiss');
    });

    Route::controller(VerificationController::class)->group(function () {
        Route::get('verifications', 'index')->name('verifications');
        Route::post('verifications/{verification}/approve', 'approve')->whereNumber('verification')->name('verifications.approve');
        Route::post('verifications/{verification}/reject', 'reject')->whereNumber('verification')->name('verifications.reject');
    });

    Route::get('disputes', [DisputeController::class, 'index'])->name('disputes');
    Route::post('disputes/{dispute}/resolve', [DisputeController::class, 'resolve'])->whereNumber('dispute')->name('disputes.resolve');

    Route::get('users', [UserController::class, 'index'])->name('users');
    Route::post('users/{user}/block', [UserController::class, 'block'])->whereNumber('user')->name('users.block');
    Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->whereNumber('user')->name('users.unblock');
});
