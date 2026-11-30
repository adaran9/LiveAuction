<?php

namespace App\Services;

use App\Events\AuctionEnded;
use App\Interfaces\OfferServiceInterface;
use App\Interfaces\PaymentServiceInterface;
use App\Models\Auction;
use App\Models\Bid;
use App\Models\Offer;
use App\Models\User;
use App\Notifications\AuctionResult;
use App\Notifications\AuctionWon;
use App\Notifications\OfferDeclined;
use App\Notifications\OfferReceived;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferService implements OfferServiceInterface
{
    public const WINDOW_HOURS = 24;

    public function __construct(private readonly PaymentServiceInterface $payments) {}

    public function forViewer(int $auctionId, ?int $userId): ?array
    {
        $auction = Auction::query()->find($auctionId);
        $bidderId = $auction === null ? null : $this->negotiableBidder($auction);

        if ($auction === null || $bidderId === null || $userId === null || ! in_array($userId, [$auction->seller_id, $bidderId], true)) {
            return null;
        }

        $role = $userId === $auction->seller_id ? 'seller' : 'buyer';
        $open = $this->isOpen($auction);
        $offers = Offer::query()->where('auction_id', $auctionId)->orderByDesc('id')->get();
        $pending = $offers->firstWhere('status', 'pending');

        return [
            'role' => $role,
            'endsAt' => $this->endsAt($auction)->toIso8601String(),
            'open' => $open,
            'offers' => array_values($offers->map(fn (Offer $o) => [
                'id' => $o->id,
                'from_role' => $o->from_role,
                'amount' => $o->amount,
                // A pending offer nobody answered in time simply expired.
                'status' => $o->status === 'pending' && ! $open ? 'expired' : $o->status,
                'created_at' => $o->created_at?->toIso8601String(),
            ])->all()),
            'canOffer' => $open && ($pending === null || $pending->from_role !== $role),
            'canRespond' => $open && $pending !== null && $pending->from_role !== $role,
            'min' => (int) $auction->current_price + 100,
            // The reserve stays secret from the buyer; it only caps the seller's counter-offer.
            'max' => $role === 'seller' ? (int) $auction->reserve_price : null,
        ];
    }

    public function make(int $auctionId, int $userId, int $amount): void
    {
        [$auction, $role] = $this->party($auctionId, $userId);
        $fail = fn (string $message, array $replace = []) => ValidationException::withMessages(['amount' => __($message, $replace)]);

        if (! $this->isOpen($auction)) {
            throw $fail('The 24 hours to agree on a price are over.');
        }

        $min = (int) $auction->current_price + 100;
        $max = (int) $auction->reserve_price;
        if ($role === 'buyer' && $amount < $min) {
            throw $fail('Offer more than :amount.', ['amount' => $this->dollars((int) $auction->current_price)]);
        }
        if ($role === 'seller' && ($amount < $min || $amount > $max)) {
            throw $fail('Offer between :min and :max.', ['min' => $this->dollars($min), 'max' => $this->dollars($max)]);
        }

        DB::transaction(function () use ($auction, $role, $amount, $fail): void {
            // Lock the auction first (still unsold), so two offers can't both become "the" pending one.
            $locked = Auction::query()->whereKey($auction->id)->whereNull('winner_id')->update(['bid_seq' => DB::raw('bid_seq + 1')]);
            if ($locked === 0) {
                throw $fail('This car is already sold.');
            }

            $pending = Offer::query()->where('auction_id', $auction->id)->where('status', 'pending')->first();
            if ($pending !== null && $pending->from_role === $role) {
                throw $fail('Wait for the answer to your offer.');
            }
            $pending?->update(['status' => 'countered']);

            Offer::query()->create(['auction_id' => $auction->id, 'from_role' => $role, 'amount' => $amount, 'status' => 'pending']);

            $other = $role === 'seller' ? $this->negotiableBidder($auction) : $auction->seller_id;
            DB::afterCommit(fn () => User::query()->find($other)?->notify(new OfferReceived($auction->id, $auction->title, $amount)));
        });
    }

    public function accept(int $offerId, int $userId): void
    {
        [$offer, $auction] = $this->respondable($offerId, $userId);
        $bidderId = (int) $this->negotiableBidder($auction);

        DB::transaction(function () use ($offer, $auction, $bidderId): void {
            $locked = Auction::query()->whereKey($auction->id)->whereNull('winner_id')->update(['bid_seq' => DB::raw('bid_seq + 1')]);
            $taken = $locked === 0 ? 0 : Offer::query()->whereKey($offer->id)->where('status', 'pending')->update(['status' => 'accepted']);

            if ($taken === 0) {
                throw ValidationException::withMessages(['offer' => __('This offer is no longer open.')]);
            }

            Auction::query()->whereKey($auction->id)->update(['winner_id' => $bidderId, 'current_price' => $offer->amount, 'updated_at' => now()]);
            $this->payments->openFor($auction->id, $bidderId, $offer->amount);
            AuctionEnded::dispatch($auction->id, $offer->amount, true, true);

            DB::afterCommit(function () use ($auction, $bidderId, $offer): void {
                User::query()->find($bidderId)?->notify(new AuctionWon($auction->id, $auction->title, $offer->amount));
                $auction->seller?->notify(new AuctionResult($auction->id, $auction->title, $offer->amount));
            });
        });
    }

    public function decline(int $offerId, int $userId): void
    {
        [$offer, $auction] = $this->respondable($offerId, $userId);

        $declined = Offer::query()->whereKey($offer->id)->where('status', 'pending')->update(['status' => 'declined']);
        if ($declined === 0) {
            throw ValidationException::withMessages(['offer' => __('This offer is no longer open.')]);
        }

        $maker = $offer->from_role === 'seller' ? $auction->seller_id : $this->negotiableBidder($auction);
        User::query()->find($maker)?->notify(new OfferDeclined($auction->id, $auction->title, $offer->amount));
    }

    /**
     * @return array{0: Offer, 1: Auction}
     */
    private function respondable(int $offerId, int $userId): array
    {
        $offer = Offer::query()->findOrFail($offerId);
        [$auction, $role] = $this->party($offer->auction_id, $userId);

        if ($offer->from_role === $role || $offer->status !== 'pending') {
            throw new AuthorizationException;
        }

        if (! $this->isOpen($auction)) {
            throw ValidationException::withMessages(['offer' => __('The 24 hours to agree on a price are over.')]);
        }

        return [$offer, $auction];
    }

    /**
     * @return array{0: Auction, 1: string}
     */
    private function party(int $auctionId, int $userId): array
    {
        $auction = Auction::query()->findOrFail($auctionId);
        $bidderId = $this->negotiableBidder($auction);

        return match (true) {
            $bidderId === null => throw new AuthorizationException,
            $userId === $auction->seller_id => [$auction, 'seller'],
            $userId === $bidderId => [$auction, 'buyer'],
            default => throw new AuthorizationException,
        };
    }

    /**
     * The highest bidder when the auction closed unsold below its reserve; null when there is nothing to negotiate.
     */
    private function negotiableBidder(Auction $auction): ?int
    {
        $soldOrOpen = $auction->closed_at === null || $auction->current_price === null || $auction->reserve_price === null;
        if ($soldOrOpen || ($auction->winner_id !== null && ! Offer::query()->where('auction_id', $auction->id)->where('status', 'accepted')->exists())) {
            return null;
        }

        $id = $auction->leader_id ?? Bid::query()->where('auction_id', $auction->id)->where('amount', $auction->current_price)->value('user_id');

        return $id === null ? null : (int) $id;
    }

    private function isOpen(Auction $auction): bool
    {
        return $auction->winner_id === null && $this->endsAt($auction)->isFuture();
    }

    private function endsAt(Auction $auction): CarbonImmutable
    {
        return ($auction->closed_at ?? CarbonImmutable::now())->addHours(self::WINDOW_HOURS);
    }

    private function dollars(int $cents): string
    {
        return '$'.number_format(intdiv($cents, 100));
    }
}
