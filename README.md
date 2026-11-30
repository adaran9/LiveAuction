# LiveAuction

Live car auctions with real-time bidding. A demo project built with Laravel 13, Inertia 3, Vue 3 and Reverb.

## Features

- **Live bidding** over WebSockets (Reverb): prices, bid history and notifications update without a refresh
- **Proxy (maximum) bids**, anti-sniping (a bid in the last minute extends the auction), reserve price, buy now
- **Offer / counter-offer** for 24 h when the reserve is not met
- **Price breakdown**: buyer commission, auction fee, VAT (EU only) and transport by destination
- **Simulated payments**: card on file, account guarantee, 48 h payment deadline, disputes with refunds
- **Condition report** with a damage map, equipment list, VIN check (local decode + optional NHTSA lookup)
- **Questions & answers**, watchlist, auction results archive with per-model median prices
- **Catalogue filters** with live counts (fuel, gearbox, body, country, price, power, damage, equipment…)
- **Admin area**: platform stats, user blocking, listing moderation and reports, seller verification, disputes
- English / Romanian, light / dark theme, responsive down to 320 px

Car photos come from [Wikimedia Commons](https://commons.wikimedia.org); each photo shows its author and license.

## Run it locally

Requirements: PHP 8.4, Composer, Node 22+, SQLite.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan reverb:install   # creates the WebSocket keys in .env
php artisan migrate:fresh --seed
npm run build
composer run dev             # dev processes: app, Vite, Reverb, scheduler…
```

Open http://127.0.0.1:8000.

### Demo accounts (password `password`)

| Email                                      | Role    |
| ------------------------------------------ | ------- |
| `admin@example.com`                        | Admin   |
| `seller@example.com`, `dealer@example.com` | Sellers |
| `buyer@example.com`, `third@example.com`   | Buyers  |

Test cards for the simulated payments: `4242 4242 4242 4242` is approved, `4000 0000 0000 0002` is declined.

## Tests

```bash
php artisan test                               # unit, feature and browser (E2E) tests
php artisan test --testsuite=Concurrency       # simultaneous bids / buy now on a file database
npm test                                       # frontend unit tests
```

The browser tests need Playwright: `npx playwright install chromium`.

## Architecture

- Business logic lives in `app/Services`, behind interfaces in `app/Interfaces` (bound in `ServicesServiceProvider`); controllers stay thin.
- Money is stored in integer cents; whole dollars only in form requests and the UI.
- Concurrency: each bid, purchase and offer is decided by a single guarded `UPDATE` that also locks the auction row.

See `docs/` for the plan, the workflow and the design notes.
