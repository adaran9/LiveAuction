<?php

use App\Http\Controllers\AuctionController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::resource('auctions', AuctionController::class)->where(['auction' => '[0-9]+']);

require __DIR__.'/settings.php';
