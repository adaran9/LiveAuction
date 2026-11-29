<?php

namespace App\Http\Controllers;

use App\Interfaces\WatchlistServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WatchController extends Controller
{
    public function store(Request $request, int $auction, WatchlistServiceInterface $watchlist): RedirectResponse
    {
        $watching = $watchlist->toggle($auction, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => $watching ? __('Added to your watchlist.') : __('Removed from your watchlist.')]);

        return back();
    }
}
