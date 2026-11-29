<?php

namespace App\Http\Controllers;

use App\Interfaces\AuctionServiceInterface;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(AuctionServiceInterface $auctions): Response
    {
        return Inertia::render('Home', [
            ...$auctions->featured(),
            'makes' => $auctions->facets(null)['makes'],
            'options' => AuctionController::options(),
        ]);
    }
}
