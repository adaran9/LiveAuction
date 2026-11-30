<?php

namespace App\Http\Controllers;

use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\VinServiceInterface;
use Illuminate\Http\JsonResponse;

class VinController extends Controller
{
    public function __construct(
        private readonly AuctionServiceInterface $auctions,
        private readonly VinServiceInterface $vins,
    ) {}

    /** Full VIN details from NHTSA for a logged-in viewer (the route requires auth). */
    public function show(int $auction): JsonResponse
    {
        $vin = $this->auctions->find($auction)->vin;
        $details = $vin === null ? null : $this->vins->lookup($vin);

        return $details === null
            ? response()->json(['message' => __('The NHTSA service is not available right now.')], 503)
            : response()->json($details);
    }
}
