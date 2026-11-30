<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auctions\StoreOfferRequest;
use App\Interfaces\OfferServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OfferController extends Controller
{
    public function __construct(private readonly OfferServiceInterface $offers) {}

    public function store(StoreOfferRequest $request, int $auction): RedirectResponse
    {
        $this->offers->make($auction, (int) $request->user()?->id, $request->cents());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Offer sent.')]);

        return back();
    }

    public function accept(Request $request, int $offer): RedirectResponse
    {
        $this->offers->accept($offer, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Offer accepted. The car is sold.')]);

        return back();
    }

    public function decline(Request $request, int $offer): RedirectResponse
    {
        $this->offers->decline($offer, (int) $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Offer declined.')]);

        return back();
    }
}
