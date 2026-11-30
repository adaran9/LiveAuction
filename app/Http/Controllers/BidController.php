<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bids\BuyNowRequest;
use App\Http\Requests\Bids\StoreBidRequest;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\FeeServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BidController extends Controller
{
    public function __construct(
        private readonly BidServiceInterface $bids,
        private readonly FeeServiceInterface $fees,
    ) {}

    public function store(StoreBidRequest $request, int $auction): RedirectResponse
    {
        $result = $this->bids->placeBid($auction, (int) $request->user()?->id, $request->cents());

        Inertia::flash('toast', $result['leading']
            ? ['type' => 'success', 'message' => __('You are the highest bidder. We bid for you up to your maximum.')]
            : ['type' => 'warning', 'message' => __('Another bidder\'s maximum is higher. Current bid :amount.', ['amount' => '$'.number_format(intdiv($result['price'], 100))])]);

        return back();
    }

    public function checkout(Request $request, int $auction): Response
    {
        return Inertia::render('auctions/Checkout', [
            ...$this->bids->checkout($auction, (int) $request->user()?->id),
            'pricing' => $this->fees->forFrontend(),
        ]);
    }

    public function buyNow(BuyNowRequest $request, int $auction): RedirectResponse
    {
        $payment = $this->bids->buyNow($auction, (int) $request->user()?->id, $request->expectedCents(), $request->cardNumber(), $request->destination());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Payment approved. You bought this car.')]);

        return to_route('payments.show', $payment);
    }
}
