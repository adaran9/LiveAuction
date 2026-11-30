<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\DisputeController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfferController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResultsController;
use App\Http\Controllers\VinController;
use App\Http\Controllers\WatchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('locale', [LocaleController::class, 'update'])->middleware('throttle:30,1')->name('locale.update');

// Fortify sends users to /dashboard after login; their bids are the dashboard.
Route::middleware(['auth', 'verified'])->get('dashboard', fn () => to_route('account.bids'))->name('dashboard');

Route::middleware('auth')->prefix('account')->name('account.')->controller(AccountController::class)->group(function () {
    Route::get('bids', 'bids')->name('bids');
    Route::get('auctions', 'auctions')->name('auctions');
    Route::get('watchlist', 'watchlist')->name('watchlist');
});

Route::resource('auctions', AuctionController::class)->where(['auction' => '[0-9]+']);

Route::post('auctions/{auction}/bids', [BidController::class, 'store'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:30,1'])
    ->name('auctions.bids.store');

Route::patch('auctions/{auction}/reserve', [AuctionController::class, 'lowerReserve'])
    ->whereNumber('auction')
    ->middleware('auth')
    ->name('auctions.reserve');

Route::middleware(['auth', 'throttle:20,1'])->controller(OfferController::class)->group(function () {
    Route::post('auctions/{auction}/offers', 'store')->whereNumber('auction')->name('auctions.offers.store');
    Route::post('offers/{offer}/accept', 'accept')->whereNumber('offer')->name('offers.accept');
    Route::post('offers/{offer}/decline', 'decline')->whereNumber('offer')->name('offers.decline');
});

Route::get('auctions/{auction}/vin', [VinController::class, 'show'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:10,1'])
    ->name('auctions.vin');

Route::middleware(['auth', 'throttle:10,1'])->controller(QuestionController::class)->group(function () {
    Route::post('auctions/{auction}/questions', 'store')->whereNumber('auction')->name('auctions.questions.store');
    Route::post('questions/{question}/answer', 'answer')->whereNumber('question')->name('questions.answer');
});

Route::get('results', [ResultsController::class, 'index'])->name('results.index');

Route::post('auctions/{auction}/reports', [ReportController::class, 'store'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:10,1'])
    ->name('auctions.reports.store');

Route::get('auctions/{auction}/checkout', [BidController::class, 'checkout'])
    ->whereNumber('auction')
    ->middleware('auth')
    ->name('auctions.checkout');

Route::post('auctions/{auction}/buy-now', [BidController::class, 'buyNow'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:10,1'])
    ->name('auctions.buy-now');

Route::middleware('auth')->controller(PaymentController::class)->group(function () {
    Route::get('payments/{payment}', 'show')->whereNumber('payment')->name('payments.show');
    Route::post('payments/{payment}/disputes', [DisputeController::class, 'store'])->whereNumber('payment')->middleware('throttle:5,1')->name('payments.disputes.store');
    Route::post('payments/{payment}/pay', 'pay')->whereNumber('payment')->middleware('throttle:10,1')->name('payments.pay');
});

Route::post('notifications/read', [NotificationController::class, 'markAllRead'])
    ->middleware('auth')
    ->name('notifications.read');

Route::post('auctions/{auction}/watch', [WatchController::class, 'store'])
    ->whereNumber('auction')
    ->middleware(['auth', 'throttle:60,1'])
    ->name('auctions.watch');

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
