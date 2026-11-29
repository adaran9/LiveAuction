<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bids\StoreBidRequest;
use App\Interfaces\BidServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BidController extends Controller
{
    public function __construct(private readonly BidServiceInterface $bids) {}

    public function store(StoreBidRequest $request, int $auction): RedirectResponse
    {
        $this->bids->placeBid($auction, (int) $request->user()?->id, $request->cents());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Bid placed.')]);

        return back();
    }

    public function buyNow(Request $request, int $auction): RedirectResponse
    {
        $this->bids->buyNow($auction, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('You bought this car.')]);

        return back();
    }
}
