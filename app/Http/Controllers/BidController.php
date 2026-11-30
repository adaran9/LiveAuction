<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bids\BuyNowRequest;
use App\Http\Requests\Bids\StoreBidRequest;
use App\Interfaces\BidServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BidController extends Controller
{
    public function __construct(private readonly BidServiceInterface $bids) {}

    public function store(StoreBidRequest $request, int $auction): RedirectResponse
    {
        $this->bids->placeBid($auction, (int) $request->user()?->id, $request->cents());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Bid placed.')]);

        return back();
    }

    public function checkout(Request $request, int $auction): Response
    {
        return Inertia::render('auctions/Checkout', $this->bids->checkout($auction, (int) $request->user()?->id));
    }

    public function buyNow(BuyNowRequest $request, int $auction): RedirectResponse
    {
        $payment = $this->bids->buyNow($auction, (int) $request->user()?->id, $request->expectedCents(), $request->cardNumber());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment approved. You bought this car.')]);

        return to_route('payments.show', $payment);
    }
}
