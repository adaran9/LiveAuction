<?php

namespace App\Http\Controllers;

use App\Interfaces\UserActivityServiceInterface;
use App\Interfaces\WatchlistServiceInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function bids(Request $request, UserActivityServiceInterface $activity): Response
    {
        return Inertia::render('account/Bids', $activity->myBids($this->userId($request)));
    }

    public function auctions(Request $request, UserActivityServiceInterface $activity): Response
    {
        return Inertia::render('account/Listings', ['listings' => $activity->myListings($this->userId($request))]);
    }

    public function watchlist(Request $request, WatchlistServiceInterface $watchlist): Response
    {
        return Inertia::render('account/Watchlist', ['auctions' => $watchlist->list($this->userId($request))]);
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()?->id;
    }
}
