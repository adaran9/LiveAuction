<?php

namespace App\Http\Controllers;

use App\Enums\BodyType;
use App\Enums\DamageSeverity;
use App\Enums\DamageType;
use App\Enums\DamageZone;
use App\Enums\Equipment;
use App\Enums\Fuel;
use App\Enums\Transmission;
use App\Http\Requests\Auctions\LowerReserveRequest;
use App\Http\Requests\Auctions\SearchAuctionsRequest;
use App\Http\Requests\Auctions\StoreAuctionRequest;
use App\Http\Requests\Auctions\UpdateAuctionRequest;
use App\Interfaces\AuctionServiceInterface;
use App\Interfaces\BidServiceInterface;
use App\Interfaces\BillingServiceInterface;
use App\Interfaces\FeeServiceInterface;
use App\Interfaces\OfferServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Interfaces\QuestionServiceInterface;
use App\Interfaces\VinServiceInterface;
use App\Interfaces\WatchlistServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class AuctionController extends Controller implements HasMiddleware
{
    public function __construct(
        private readonly AuctionServiceInterface $auctions,
        private readonly BidServiceInterface $bids,
        private readonly WatchlistServiceInterface $watchlist,
        private readonly FeeServiceInterface $fees,
        private readonly BillingServiceInterface $billing,
        private readonly OfferServiceInterface $offers,
        private readonly VinServiceInterface $vins,
        private readonly QuestionServiceInterface $questions,
        private readonly PaymentServiceInterface $payments,
    ) {}

    public static function middleware(): array
    {
        return [new Middleware('auth', except: ['index', 'show'])];
    }

    public function index(SearchAuctionsRequest $request): Response
    {
        $filters = $request->filters();

        return Inertia::render('auctions/Index', [
            'auctions' => $this->auctions->search($filters),
            // Echo the filters as typed (price in dollars) so the form keeps its values.
            'filters' => array_filter($request->validated(), fn ($value) => $value !== null && $value !== ''),
            'facets' => $this->auctions->facets($filters),
            'countries' => $this->fees->forFrontend()['countries'],
            'endingNext' => $this->auctions->endingNext(),
            'serverNow' => now()->toIso8601String(),
            'options' => self::options(),
        ]);
    }

    public function show(Request $request, int $auction): Response
    {
        $userId = $request->user()?->id;
        // Lazy close: an expired auction shows its final result now, not at the next scheduler run.
        $this->auctions->close($auction);
        $model = $this->auctions->forViewer($auction, $userId);

        if ($userId === null) {
            // "Log in to bid" brings the guest back to this car (Fortify redirects to the intended URL).
            $request->session()->put('url.intended', $request->url());
        }

        $viewer = $this->auctions->viewer($model, $userId);

        return Inertia::render('auctions/Show', [
            'auction' => $model,
            ...$viewer,
            // The winner's link to complete the purchase.
            'payment' => $viewer['isWinner'] ? ($this->payments->statusFor([$model->id])[$model->id] ?? null) : null,
            ...$this->bids->pageState($model, $userId),
            'isWatching' => $this->watchlist->isWatching($model->id, $userId),
            // The countdown runs on the server's clock, not the visitor's.
            'serverNow' => now()->toIso8601String(),
            'options' => self::options(),
            'pricing' => $this->fees->forFrontend(),
            'billing' => $this->billing->status($userId),
            'negotiation' => $this->offers->forViewer($model->id, $userId),
            'questions' => $this->questions->forAuction($model->id),
            'sellerVerified' => $model->seller?->verified_at !== null,
            // VIN facts only for logged-in viewers, like the VIN itself.
            'vin' => $userId === null || $model->vin === null ? null : $this->vins->decode($model->vin, $model->first_registration->year),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('auctions/Create', ['options' => self::options(), 'countries' => $this->fees->forFrontend()['countries']]);
    }

    public function store(StoreAuctionRequest $request): RedirectResponse
    {
        $auction = $this->auctions->create($this->userId($request), $request->auctionData(), $request->uploadedImages());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Auction created.')]);

        return to_route('auctions.show', $auction->id);
    }

    public function edit(Request $request, int $auction): Response
    {
        return Inertia::render('auctions/Edit', [
            'auction' => $this->auctions->findForSeller($auction, $this->userId($request)),
            'options' => self::options(),
            'countries' => $this->fees->forFrontend()['countries'],
        ]);
    }

    public function update(UpdateAuctionRequest $request, int $auction): RedirectResponse
    {
        $this->auctions->update($auction, $this->userId($request), $request->auctionData(), $request->uploadedImages(), $request->removeImageIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Auction updated.')]);

        return to_route('auctions.show', $auction);
    }

    public function destroy(Request $request, int $auction): RedirectResponse
    {
        $this->auctions->delete($auction, $this->userId($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Auction deleted.')]);

        return to_route('auctions.index');
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()?->id;
    }

    /**
     * @return array<string, list<array{value: string, label: string, group?: string}>>
     */
    public static function options(): array
    {
        $map = fn (array $cases) => array_values(array_map(fn (Fuel|Transmission|BodyType|DamageZone|DamageType|DamageSeverity $case) => ['value' => $case->value, 'label' => $case->label()], $cases));

        return [
            'fuel' => $map(Fuel::cases()),
            'transmission' => $map(Transmission::cases()),
            'body_type' => $map(BodyType::cases()),
            'damage_zone' => $map(DamageZone::cases()),
            'damage_type' => $map(DamageType::cases()),
            'damage_severity' => $map(DamageSeverity::cases()),
            'equipment' => array_map(fn (Equipment $e) => ['value' => $e->value, 'label' => $e->label(), 'group' => $e->group()], Equipment::cases()),
        ];
    }

    public function lowerReserve(LowerReserveRequest $request, int $auction): RedirectResponse
    {
        $this->auctions->lowerReserve($auction, (int) $request->user()?->id, $request->cents());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reserve updated.')]);

        return back();
    }
}
