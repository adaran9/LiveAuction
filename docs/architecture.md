# Architecture

A short map of how LiveAuction is put together.

## Layers

```
HTTP request
  → FormRequest        validation; dollars are converted to cents here
  → Controller         thin: takes int $id, calls one service, returns an Inertia page or a redirect
  → Service interface  app/Interfaces, bound in ServicesServiceProvider
  → Service            app/Services: all business logic, transactions, events
  → Eloquent models    app/Models
```

Controllers never touch models directly. An arch test (`tests/Unit/ArchTest.php`) enforces this.

## Services

| Service                                                                      | Responsibility                                                                      |
| ---------------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `AuctionService`                                                             | Listing, creating and closing auctions                                              |
| `BidService`                                                                 | Bids, proxy bids, buy now, checkout                                                 |
| `OfferService`                                                               | Offer and counter-offer after a reserve is not met                                  |
| `PaymentService`, `BillingService`                                           | Simulated card payments, guarantee, 48 h payment deadline                           |
| `FeeService`                                                                 | Commission, auction fee, VAT and transport (mirrored in `resources/js/lib/fees.ts`) |
| `QuestionService`, `VinService`, `ResultsService`                            | Q&A, VIN decoding, sold-results archive                                             |
| `NotificationService`, `WatchlistService`                                    | Bell notifications and the watchlist                                                |
| `AdminService`, `ModerationService`, `VerificationService`, `DisputeService` | Admin panel                                                                         |

## Money

Every amount is stored as integer cents. Dollars appear only in FormRequests (input) and in Vue (display). `FeeService` and `lib/fees.ts` are both checked against the same fixture, `tests/fixtures/fee-vectors.json`, so server and browser always show the same total.

## Live bidding

1. `BidService::placeBid` runs one guarded conditional `UPDATE` on the auction row inside a transaction. The update only succeeds if the price is still what the bidder saw, so two simultaneous bids cannot both win.
2. Proxy bids are repriced in the same transaction: the leader pays the runner-up's maximum plus one increment, and equal maximums go to whoever bid first.
3. After commit, `BidPlaced` is broadcast on the public channel `auctions.{id}` through Reverb. `ReserveChanged` and `AuctionEnded` use the same channel.
4. Personal alerts (outbid, won, offer received) go to the private channel `App.Models.User.{id}` and show up in the bell.

## Closing

The scheduler runs `auctions:close` and `auctions:remind` every minute, with `withoutOverlapping()` and `onOneServer()`. Closing decides sold or not sold against the reserve, creates the pending payment and notifies both sides.

## Frontend

Inertia 3 with SSR renders Vue 3 + TypeScript pages from `resources/js/pages`. Routes are typed through Wayfinder, components come from shadcn-vue on reka-ui, and translations (EN/RO) use laravel-vue-i18n, switching without a page reload.

## Security

`SecurityHeaders` middleware sends a CSP with a per-request nonce, plus `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` and HSTS on HTTPS. Blocked users are signed out by `SignOutBlockedUsers`, and admin routes sit behind `EnsureAdmin`.
