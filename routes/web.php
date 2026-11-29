<?php

use App\Http\Controllers\AuctionController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

Route::resource('auctions', AuctionController::class)->where(['auction' => '[0-9]+']);

Route::post('auctions/{auction}/bids', [BidController::class, 'store'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('auctions.bids.store');

Route::post('auctions/{auction}/buy-now', [BidController::class, 'buyNow'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:10,1'])
    ->name('auctions.buy-now');

require __DIR__.'/settings.php';
