# Plan v3: LiveAuction (Laravel 13 + Inertia 3 + Vue 3 + Reverb) — car auctions, after EGM review

v3 changes (user, 2026-11-29): domain is **car auctions** with images + technical specs (inspiration: openlane.eu/en/findcar); money stored in cents but entered/shown in **whole dollars (USD)**; Services naming rule; sitemap public vs auth; frontend built with the `unslop-design` skill. Still planning only, no code yet.

## 0. Facts and decisions

- Current `/Users/User/PhpstormProjects/proiectNou`: throwaway Laravel 13 + Product demo, not git, `.idea/` must survive. It is replaced by a clean install named LiveAuction.
- Layer rule kept: Controller -> Service -> Model; interfaces in `app/Interfaces`, bound only in `app/Providers/ServicesServiceProvider.php` (`$bindings`), registered in `bootstrap/providers.php`.
- **All business logic lives in `app/Services`**, one class per area, named `<What it does>Service` (`AuctionService`, `BidService`), each implementing `app/Interfaces/<Name>ServiceInterface`. Controllers only validate (FormRequest), call one service method and return an Inertia response/redirect. Services own the Eloquent models; models hold relations, casts and scopes only.
- Verified: `laravel/vue-starter-kit:dev-main` (framework ^13.17, inertia-laravel ^3, fortify, wayfinder; tag v1.0.2 is the old L12 kit), `laravel/reverb` 1.14 (illuminate ^13), `laravel/boost` 2.10.4. Node 22, npm 10, jq present.
- Unverified until installed (check at end of Phase 1): Pest vs PHPUnit, dev script (`@php artisan dev` + `DevCommands` vs `concurrently`), `@laravel/echo-vue` API (`useEchoPublic`), Wayfinder conventions.

## 1. Architecture

### Money

- Stored as integer **cents** in the DB; users type and see **whole dollars** (`$12,500`, no decimals).
- Conversion only at the edges: FormRequests validate `integer|min:1` dollars and expose `cents()` (`dollars * 100`, exact for integers); Inertia props send cents and Vue formats with `Intl.NumberFormat('en-US', {style:'currency', currency:'USD', maximumFractionDigits:0})` after `/100`. Services and DB never see dollars.

### Data (UTC everywhere)

- `auctions` (one car per auction, specs as columns: no separate vehicles table until a car can be relisted):
    - auction: id, seller_id fk, title (generated "Make Model Variant" if empty), description, starting_price ubigint (>=1), min_increment ubigint (>=1), current_price ubigint nullable, ends_at, closed_at nullable, timestamps. Index (closed_at, ends_at).
    - car specs: make, model, variant nullable, first_registration date, mileage_km uint, fuel (string, PHP backed enum `Fuel`: petrol, diesel, electric, hybrid, plugin_hybrid, lpg), transmission (enum `Transmission`: manual, automatic), power_kw usmallint (hp shown = kW × 1.341), engine_cc usmallint nullable (null for EV), body_type (enum `BodyType`: hatchback, sedan, estate, suv, coupe, convertible, van), color, doors utinyint, seats utinyint, vin nullable (shown only to logged-in users), location (city/country string), damaged bool. Indexes: make+model, fuel, first_registration, mileage_km.
- `auction_images`: id, auction_id fk cascade, path, position utinyint, timestamps. First by position = cover. Stored on `public` disk under `auctions/{id}/` (`storage:link`); upload 1–12 images, `image|mimes:jpg,jpeg,png,webp|max:5120`. Seeder uses a few local placeholder car photos.
- `bids`: id, auction_id fk cascade, user_id fk, amount ubigint, created_at only (`const UPDATED_AT = null`). UNIQUE (auction_id, amount) — backstop + leader lookup (top amount).
- No `starts_at`, no status enum, no `highest_bid_id`: an auction is open from creation while `ends_at > now`; leader = highest bid row; `closed_at` only marks "end already broadcast".

### Placing a bid (`BidService::placeBid(Auction $a, User $u, int $amount)`)

Controller passes `$request->cents()` (an int; a string binding on SQLite makes `int <= 'text'` always true).
One `DB::transaction`, write first:

1. Query-builder conditional update:
   `Auction::whereKey($id)->where('ends_at','>',now())->where('seller_id','<>',$u->id)->whereRaw('? >= CASE WHEN current_price IS NULL THEN starting_price ELSE current_price + min_increment END', [$amount])->update(['current_price'=>$amount])`
2. 0 rows -> throw `BidRejected`. Else insert bid, then `BidPlaced::dispatch(...)` **inside** the closure (so ShouldDispatchAfterCommit defers it).

- Atomic on SQLite/MySQL/Postgres; no lockForUpdate, no cache lock; no unsigned subtraction.
- SQLite config: `busy_timeout => 5000`, `journal_mode => 'wal'` so concurrent writers wait instead of 500.
- `BidController` catches `BidRejected`, re-reads auction (outside tx) and returns `back()->withErrors(['amount' => reason])`: closed / own auction / too low (min next bid = X).

### Real-time

- `php artisan install:broadcasting --reverb -n` (fallback `--without-node` + `npm i -D laravel-echo pusher-js @laravel/echo-vue`). Check `.env` REVERB_*, `channels:` in bootstrap/app.php, `configureEcho` in app.ts.
- `BidPlaced` and `AuctionEnded`: `ShouldBroadcastNow, ShouldDispatchAfterCommit, ShouldRescue` (Reverb down never turns an accepted bid into a 500), `broadcastAs()` = 'BidPlaced' / 'AuctionEnded', public channel `auctions.{id}`.
- Payloads: BidPlaced {amount, bidder name, created_at}; AuctionEnded {winner name|null, final price|null}.
- Vue: `useEchoPublic('auctions.'+id, '.BidPlaced', cb)`; ignore events with amount <= current price (covers render/subscribe gap).

### Closing

`auctions:close` every minute `->withoutOverlapping()`: for each auction with closed_at null and ends_at <= now, guarded `update(['closed_at'=>now()])` where closed_at is null; broadcast AuctionEnded only if 1 row changed. Bidding correctness never depends on it (update checks ends_at).

### App layer

Services (`app/Services`, each with `app/Interfaces/<Name>Interface`):

- `AuctionService`: `search(filters)` (paginated catalogue: make, model, fuel, transmission, body_type, year from/to, mileage max, price max, sort: ending soon / newest / price / mileage), `featured()` (home: ending soon + newest), `show(id)` (car, images, leader, last 20 bids), `create(seller, data, images)` (one transaction; images stored, rows written; files deleted if the transaction fails), `closeExpired()`.
- `BidService`: `placeBid()` as above.
- `UserActivityService`: `myBids(user)` (auctions I bid on: leading / outbid / won / lost), `myAuctions(user)` (my listings with current price and bid count).

Controllers (thin):

- `HomeController@index`, `AuctionController` (index, show public; create, store auth), `BidController@store` (auth, `throttle:30,1`), `AccountController` (bids, auctions; auth). `verified` middleware: no (MVP).
- Requests: `StoreAuctionRequest` (car spec fields + enums via `Rule::enum`, prices in whole dollars int>=1, ends_at after:now and before:+30 days, images array 1..12), `StoreBidRequest` (amount whole dollars int>=1), `SearchAuctionsRequest` (all filters optional, whitelisted sort).
- No policy (auth middleware + update condition cover it).
- Privacy: public pages show bidders as "Bidder 3" (stable per auction); real names only to the bidder themself ("You").
- `DatabaseSeeder`: 3 users with known passwords, ~12 cars with images and realistic specs (one ending in ~3 min), one ended with bids.

### Sitemap

Public (no account):

| URL                                       | Page                         | What's on it                                                                                                                                                                                     |
| ----------------------------------------- | ---------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `/`                                       | Home                         | Ending soon + newest cars (cards), search box (make/model), "How it works" in 3 steps                                                                                                            |
| `/auctions`                               | Catalogue                    | Filter sidebar (drawer on mobile), sort, card grid: cover photo, title, year · km · fuel · gearbox · hp, current price, countdown, bid count. Filters live in the query string (shareable links) |
| `/auctions/{id}`                          | Car detail                   | Gallery, title + key specs, full spec table, description, live current price + countdown, bid history (anonymised). Guest sees "Log in to bid" button instead of the form; VIN hidden            |
| `/login`, `/register`, `/forgot-password` | Auth (starter kit / Fortify) |                                                                                                                                                                                                  |

Account required:

| URL                        | Page                          | What's on it                                                                   |
| -------------------------- | ----------------------------- | ------------------------------------------------------------------------------ |
| `POST /auctions/{id}/bids` | Bid form on the detail page   | Amount in dollars, min next bid prefilled, errors inline, live update          |
| `/auctions/create`         | Sell a car                    | Multi-section form: car specs, photos (drag & drop, reorder), prices, end date |
| `/account/bids`            | My bids                       | Tabs: active (leading / outbid), won, lost                                     |
| `/account/auctions`        | My listings                   | Current price, bids, time left / result                                        |
| `/settings/*`              | Profile, password, appearance | From the starter kit, unchanged                                                |

Navigation: header with logo, "Browse cars", "Sell a car" (asks login), login/register or account menu. After login, redirect back to the page the user came from (the car they wanted to bid on). The starter kit's `/dashboard` redirects to `/account/bids`.

### Deferred

Anti-sniping, scheduled start, cancel, edit after first bid, buy-now price, reserve price, watchlist, outbid notifications, payments, proxy bidding, admin, presence, image resizing/thumbnails, multiple currencies, non-SQLite DB.

## 2. Phases

### Phase 1 — clean reinstall (destructive; user confirmed)

1. Tarball current tree (excluding vendor, node_modules) to `~/PhpstormProjects/proiectNou-backup-<date>.tgz`.
2. Move `.idea` and `docs/plan-liveauction.md` to scratchpad; `find proiectNou -mindepth 1 -maxdepth 1 -exec rm -rf {} +`.
3. `composer create-project laravel/vue-starter-kit:dev-main /Users/User/PhpstormProjects/proiectNou` (does .env, key, sqlite, migrate). Move `.idea` and `docs/` back. `npm install && npm run build`.
4. `APP_NAME=LiveAuction` in `.env` and `.env.example`; composer name `liveauction/app` + `composer update --lock && composer validate`.
5. Settle unverified items (Pest, dev script, echo-vue).
6. Verify: `php artisan test` green; `php artisan serve --port=8001 &`, curl `/login` = 200, stop.
7. User renames folder to `LiveAuction` (close PhpStorm, rename, reopen) and starts a new Claude session there that reads `docs/plan-liveauction.md` first.

### Phase 2 — domain + bidding (tests first)

Migrations, models, factories (open/ended states), SQLite config, interfaces/services, ServicesServiceProvider, controllers, requests, routes, seeder.
Tests:

- first bid >= starting_price ok, below rejected; increment enforced; equal bid rejected
- bid at/after ends_at rejected (`travelTo`); seller rejected; guest redirected
- **HTTP feature test posting amount as form string** (catches the binding bug); "125" dollars stored as 12500 cents; "12.5" rejected
- catalogue filters + sort (each filter narrows, unknown sort ignored); guest sees detail page without VIN and without bid form
- create auction with images (`Storage::fake('public')`, `UploadedFile::fake()->image()`), >12 images rejected
- stale bid rejected by conditional update (sequential; proves the condition, not real concurrency)
- `Event::fake([BidPlaced::class])`: dispatched only on success
- rejected bid returns redirect with `amount` error
- Pest arch (install Pest if the kit ships PHPUnit): Services implement an interface from App\Interfaces; controllers do not use DB/Eloquent query methods; models have no dependency on Services; no `env()` outside config

### Phase 3 — real-time

install:broadcasting, events, `auctions:close` + schedule + test (no double broadcast), ShouldRescue test (broadcaster throws -> bid saved, redirect). Register `reverb:start` and `schedule:work` in the dev runner (via `DevCommands` if that's the mechanism).
Verify with Playwright: two browsers, bid in one appears in the other (explicitly catches private-channel / missing broadcastAs failures, which are silent).

### Phase 4 — frontend pages (with `unslop-design`)

1. `unslop init` -> `.unslop/context.md` (surface modes: Home = Persuade, Catalogue/Account = Operate, Car detail = Read).
2. Design system first (tokens in the kit's Tailwind CSS: spacing scale, type scale, one brand accent for the bid action, money/danger roles, radius, shadow). Hierarchy must work in grayscale.
3. One hero per screen: on the detail page it is the **current price**; on cards the cover photo then the price. Signature gesture from the domain (e.g. the countdown turning to the danger role in the last minute).
4. Build Home, Catalogue, Detail, Create, Account pages; after each, `unslop score` (`--save`), fix hits before moving on.
5. Playwright: create auction, bid from second user, live update, auction end shown; `web-audit` at 390/768/1280, light + dark.

### Phase 5 — Claude Code tooling (after MVP)

Boost (`composer require laravel/boost --dev`, user runs `! php artisan boost:install`), `.ai/guidelines/architecture.md` (layer rule + `<What>Service` naming, cents in DB / whole dollars in UI, bidding rule, broadcasting conventions), `.claude/settings.json` (narrow artisan allows, `.env*` deny, Pint + Prettier PostToolUse hook, exit 0).

## 3. Risks

- Starter kit dev-main has no stable tag; composer.lock pins it.
- Phase 1 is irreversible except via the tarball.
- SQLite + WAL is fine for dev; production needs MySQL/Postgres + supervised Reverb (out of scope).

## 4. Decisions approved by the user (2026-11-29, after docs/workflow.md)

1. Concurrency: keep the single conditional `UPDATE` inside the transaction (no `lockForUpdate`, a no-op on SQLite). An explicit test proves two bids at the same price cannot both win.
2. Winner: add `auctions.winner_id` (nullable fk users), set by `auctions:close` from the highest bid.
3. Controllers never touch models: no route model binding; controllers take `int $id` and pass ids to services.
4. Tests: Unit tests with mocks only where a service depends on another service/storage; DB logic is tested through the service interface with `RefreshDatabase`.
5. Broadcasting stays `ShouldBroadcastNow` (no queue, no `queue:work` needed).
6. Test runner: Pest (needed for `arch()` tests); existing PHPUnit-style kit tests keep running under Pest.

## 5. Phase 1 facts (as installed)

- Starter kit `dev-main`: Laravel 13, Inertia 3, Fortify, Wayfinder, Vite+ (`vp build|dev|check`). Auth features kept: registration, password confirmation (no email verification, 2FA, passkeys).
- Larastan ships with the kit at level 7 (kept). Pint ships. JS format/lint is `vp check` (oxfmt/oxlint), used instead of a separate Prettier.
- Installed: Pest 4.7.8 + pest-plugin-laravel, Reverb 1.14 (+ laravel-echo, pusher-js, @laravel/echo-vue), Boost 2.10.4 (`boost:install` pending, run by the user).
- `.gitignore` from the kit ignores `CLAUDE.md`, `AGENTS.md`, `.claude/`, `boost.json`: agent files stay local; `docs/` is versioned.

## 6. Slice 5 decisions (architect review + user, 2026-11-29)

1. `bids.user_id` nullable + `nullOnDelete`; `bids.bidder_no` (usmallint) stored on a user's first bid per auction, so "Bidder N" stays stable after account deletion. UNIQUE(auction_id, amount); index(user_id, auction_id).
2. The leading bidder cannot outbid themself (checked inside the same conditional UPDATE).
3. Rejections are `ValidationException` on `amount` (like `AuctionService::locked()`), no `BidRejected` class.
4. Page props carry `myBidderNo`; the client compares it with live events for "highest bidder" / "outbid". Payloads and props never contain user ids or names.
5. Account deletion is also blocked while the user leads an auction with `closed_at IS NULL`.
6. SQLite: WAL, busy_timeout 5000, `transaction_mode` IMMEDIATE. Reverb client timeout 2 s, connect timeout 1 s.
7. Event payload: amount, min_next_bid (server-computed), bidder_no, bid_count, ends_at, created_at. Bid max $10,000,000.
8. Resync on tab visibility / reconnect. Anti-sniping deferred (ends_at already in the payload).
9. Postgres must stay at READ COMMITTED (REPEATABLE READ/SERIALIZABLE turns a lost race into a 500).
10. Required tests: real two-process concurrency, Reverb down still saves the bid, privacy + labels (A, B, A -> 1, 2, 1).

## 7. New requirements (user, 2026-11-29) and revised slice order

- **Anti-sniping:** a bid placed in the last minute resets the end to 1 minute from that bid. An auction ends only after 1 full minute with no higher bid.
- **Reserve price:** optional, set by the seller when listing; never shown to buyers. Below the reserve at the end there is no winner.
- **Buy now:** optional price set by the seller when listing, visible to buyers; buying ends the auction at that price.
- **Watchlist:** logged-in users can mark a car to watch.
- **Notifications** and **payments**: details to be agreed with the user before their slices.

Revised slices (6 and 7 replace the old 6; anti-sniping is no longer deferred): 6. Bidding rules: anti-sniping, reserve price, buy now (create/edit form, bid rules, page states). 7. Closing: `auctions:close` every minute, winner only if the reserve is met, `AuctionEnded` broadcast once. 8. My bids / My listings / Watchlist (`/account/*`). 9. Notifications. 10. Payments.

User answers (2026-11-29):

- Buy now stays available until the auction ends, as long as the current bid is <= the buy-now price (edge case "equal" to confirm).
- Reserve: public badge "Reserve not met / Reserve met", never the amount.
- Notifications: in-app only (bell in the header, stored in the database). No email.
- Payments: simulated for now (to pay / paid flow, no real money); a real provider later.

Slice 6/7 decisions (architect review + user "ok tot", 2026-11-29):

- Bids must stay below the buy-now price; a bid >= buy-now is rejected with "Use Buy now".
- `reserve_price` and `winner_id` are `$hidden` on the model; only the seller sees the reserve.
- Anti-sniping in the bid UPDATE (`ends_at = now + 60 s` when less than 60 s remain), guarded by `closed_at IS NULL`.
- Buy now blocked once `ends_at` has passed, even before closing. Buy now closes the auction itself and broadcasts `AuctionEnded`.
- Lazy closing: opening an expired auction runs the same idempotent close; the scheduler is the safety net. One transaction per auction; `AuctionEnded` once.
- Seller account deletion blocked while any of their auctions has `closed_at IS NULL`.
- `reserve_met` in the BidPlaced payload; countdown retries only while it has hit zero.

## 8. Slices 8-10 decisions (taken by Claude; user asked to build without approval stops, 2026-11-29)

Slice 8, account pages (all behind auth, SiteLayout):

- `/account/bids` tabs active (leading / outbid), won, lost; `/account/auctions` (my listings: active, sold, not sold); `/account/watchlist`.
- `/dashboard` redirects to `/account/bids` (Fortify's home stays `/dashboard`). User menu links to the three pages.
- Watchlist: table `watchlist` (user_id, auction_id, created_at, unique pair); `POST /auctions/{id}/watch` toggles. Watch button on the car page for logged-in non-sellers.
- Services: `WatchlistService`, `UserActivityService` (my bids / my listings; expired auctions in the list are lazily closed).

Slice 9, notifications (in-app only, database channel):

- Outbid (previous leader), AuctionWon (winner), AuctionResult (seller: sold / not sold), WatchedEndingSoon (watchers, once, < 15 min left, via `auctions:remind` every minute + `auctions.ending_soon_notified_at`), PaymentReceived (seller, slice 10).
- Bell in the header with unread count (shared Inertia prop) and the latest 10; opening marks them read. Not pushed live: the count refreshes on navigation.
- Payloads: auction id, title, amount (cents), never other users' identities.

Slice 10, simulated payments:

- `payments` row created when an auction is won (closing or buy now): auction_id unique, buyer, amount (cents), status pending/paid, reference, paid_at.
- `/payments/{id}`: buyer-only page with a "Pay (simulated)" button; paid sets a `SIM-` reference and notifies the seller. Won tab and My listings show pending / paid.
- A buyer with a pending payment cannot delete the account.

## 9. Real content (user, 2026-11-29, branch design/openlane)

- Photos: Wikimedia Commons, CC BY / CC BY-SA / CC0 / public domain only; each photo keeps its author, license and source URL (`auction_images.credit`, `credit_url`) and the car page shows the credit under the photo.
- `php artisan migrate:fresh --seed` builds a clean demo: 4 users (seller, buyer, third, dealer; password `password`), ~16 real models with real specs and every state (live, ending in minutes, sold + payment, paid, reserve not met, no bids), bid history, watchlist. Photos are downloaded once into `storage/app/demo-photos` and reused.
- Banners with real data: Home hero (next car to end: photo, price, live countdown; live stats), "Just sold" strip (latest real results), catalogue banner "Ending next".

## 10. Competitor features (user, 2026-11-30)

Chosen from the competitor research (Bring a Trailer, Cars & Bids, Copart, OPENLANE). Architect reviewed; order follows the review.

| Slice | Feature                                              | Decisions                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                               |
| ----- | ---------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| S11 ✔ | Seller lowers / removes the reserve while open       | Guarded update, not below the start; `ReserveChanged` broadcast. After S14 a lower reserve must re-run proxy pricing.                                                                                                                                                                                                                                                                                                                                                                                                   |
| S12   | Price breakdown in the bid box, checkout and payment | Buyer commission 5% (min $250, max $5,000) + auction fee $99 + VAT 21% on commission and fee, **no VAT when the destination is outside the EU**; transport from a zone table (same country / neighbour / rest of EU / outside EU), buyer picks the destination country. Rates in `config/liveauction.php`, PHP is the authority, the bid box shows a labelled estimate. Auctions get an ISO-2 `country`. `payments.amount` stays the hammer price; new columns for commission, fee, VAT, transport, destination, total. |
| S13   | Card on file + account guarantee                     | Card on file (simulated) is required to bid. **One guarantee per account**: on the first bid ever, a hold equal to the commission on that bid (fixed). Payment due **48 h** after winning; at **3 overdue payments** the guarantee is forfeited and bidding + buy now are blocked until the debts are paid and a new guarantee is placed.                                                                                                                                                                               |
| S14   | Proxy (maximum) bid                                  | eBay rules: price = second max + increment, tie → earliest max; price jumps to the reserve when the leader's max reaches it; `leader_id` on auctions; anti-sniping on any price change; maxima never leave the server.                                                                                                                                                                                                                                                                                                  |
| S15   | Offer / counter-offer when the reserve is not met    | 24 h in total from the close, between the seller and the highest bidder; buyer offer above their highest bid, seller counter at most the reserve; accept → winner + payment due in 48 h.                                                                                                                                                                                                                                                                                                                                |
| S18   | Damage map + VIN                                     | Fixed body zones on an SVG top view (type, severity, note), edited while the listing is editable; VIN decoded locally (maker, year, check digit as a warning) + optional NHTSA vPIC lookup server-side, cached, throttled, logged-in only.                                                                                                                                                                                                                                                                              |
| S16   | Questions & answers                                  | Logged-in users ask, the seller answers, answered questions pinned first, no identities shown.                                                                                                                                                                                                                                                                                                                                                                                                                          |
| S17   | Auction results archive                              | Public; sold price or "not sold", filter by make/model, per-model median (computed in PHP).                                                                                                                                                                                                                                                                                                                                                                                                                             |

## 11. Administration and launch quality (user, 2026-11-30)

| Part                      | Decisions                                                                                                                                                                                                                                                                     |
| ------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| A1 Roles, blocking, stats | `users.is_admin`; `/admin` area (own Inertia pages, no Filament), `admin` middleware. Block = cannot log in, open listings hidden from the catalogue. Dashboard: sold cars, sales volume, commissions + fees collected, users, live auctions. Demo admin `admin@example.com`. |
| A2 Moderation + reports   | Admin hides / restores a listing with a reason (hidden = not in catalogue or results, 404 for others, seller sees why). Logged-in users report a listing (reason + note); admin queue: dismiss or hide.                                                                       |
| A3 Seller verification    | Seller requests (phone, optional company); admin approves / rejects; "Verified seller" badge on cards and the car page.                                                                                                                                                       |
| A4 Disputes               | Buyer opens a dispute within 7 days after paying; admin resolves: refund (simulated, payment `refunded`) or reject; both sides notified.                                                                                                                                      |
| E2E                       | Pest Browser plugin (approved) for bid, buy now, payment, offer.                                                                                                                                                                                                              |
| Stripe                    | Not approved: payments stay simulated.                                                                                                                                                                                                                                        |
| SEO                       | Per-page title/description, Open Graph with the car photo, `sitemap.xml`, `robots.txt`.                                                                                                                                                                                       |
| Accessibility             | Audit with the unslop web-audit script + keyboard checks (axe-core not approved).                                                                                                                                                                                             |
| Romanian                  | Claude reviews `lang/ro.json`, lists changes and what a native speaker should confirm.                                                                                                                                                                                        |
| Deploy                    | No deploy now; a guide plus a free, temporary option.                                                                                                                                                                                                                         |
