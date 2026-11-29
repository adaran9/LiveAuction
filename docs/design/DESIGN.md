# DESIGN.md: LiveAuction, adapted from OPENLANE

## Source and capture

- Reference: https://www.openlane.eu/en/findcar (car auction catalogue), captured 2026-11-29 with Firecrawl (`branding`, `markdown`, full-page `screenshot` 1920×8222, `images`, `maxAge: 0`), plus the user's screenshot of the header and banner at 2000 px.
- Inspected: result rows, filter sidebar, tags, prices, pagination area (capture); header, nav, banner, search panel (user screenshot).
- Not inspected: mobile layout, hover or focus states, animations, the car detail page.
- Legend: **[x]** extracted value (Firecrawl branding), **[v]** visual estimate from screenshots, **[p]** proposal for LiveAuction.

## Design tokens

| Role                                       | Value                                          | Evidence                     | LiveAuction token                                   |
| ------------------------------------------ | ---------------------------------------------- | ---------------------------- | --------------------------------------------------- |
| Primary (actions, active nav, links in UI) | `#0061FF`                                      | [x] buttonPrimary            | `--brand` (bid, primary buttons) [p]                |
| Deep navy (banner, brand surfaces)         | `#0A1B5F`                                      | [x] secondary                | `--navy` [p]                                        |
| Page background                            | `#F9F9F9`                                      | [x] background               | `--background` (light) [p]                          |
| Panels                                     | `#FFFFFF` with 1 px border                     | [v]                          | `--card` + `--border`                               |
| Border                                     | about `#E3E3E3` on panels, `#C3C3C3` on inputs | [v] panels, [x] input border | `--border`, `--input`                               |
| Text                                       | `#262626`                                      | [x] textPrimary              | `--foreground`                                      |
| Muted text                                 | about `#737373` ("Buy now" label, specs)       | [v]                          | `--muted-foreground` (kit value already AA)         |
| Discount / was-price                       | red text on pale red (`€25,700` struck)        | [v]                          | not used (no discounts)                             |
| Orange accent `#DC4405`                    | links in marketing copy                        | [x] link                     | **not adopted**: one accent only (unslop Keeps) [p] |

Typography: Roboto everywhere [x]; body 14 px [x]; result title about 18 px, bold make and model, uppercase [v]; price about 20 px bold [v]; small tags 12 px [v]. [p] Keep Instrument Sans (already loaded) unless the user wants Roboto: the system lives in layout and color, not the face.

Radius: inputs and panels 2 px [x]; buttons fully rounded pills (`500px`) [x]. [p] Panels `rounded-md` (6 px), buttons `rounded-full`.

Shadows: none [x]. Separation comes from borders on a grey page.

Spacing: 4 px base [x]. Panel padding about 20 to 24 px, gap between result rows about 16 px [v].

## Layout

- **Centered container** about 1110 px wide at 1920 px (sidebar left edge x≈405, results right edge x≈1515) [v]. Header, nav, banner and content share the same container. [p] `max-w-6xl` (1152 px) with `mx-auto px-4`.
- **Header**: logo with tagline on the left, `Login` (outline pill) and `Register` (filled pill) on the right, language selector [v]. Nav row below: Home, Find cars, Auctions, Info Centre; active item has a 3 px primary underline [v].
- **Banner**: full container width, navy, about 130 px tall, promo copy with a white outline pill CTA [v]. [p] Use a navy strip with _real_ content only (for example "Live auctions · bid in real time · N cars ending today"); no invented promos.
- **Catalogue**: grey page; left column about 255 px "Refine by" panel; right column about 825 px: search panel, results count panel, sort select, then result rows [v].

## Components

**Filter panel** [v]: white, bordered; header "Refine by"; collapsible groups (chevron + bold 14 px title, 1 px separators); checkboxes with counts right-aligned; selects full width, 40 px tall, 2 px radius.

**Result row** (main pattern) [v]:

1. Title line: make, model and version uppercase, bold first part, then ` - fuel - gearbox - hp - km`.
2. Sale type label under the title ("Buy now"), muted.
3. Body: photo 224×150 on the left with a photo count chip (camera icon + number) on its bottom-left; under the photo a grey strip "Ends: 1d 16h" bold.
4. Middle: price block (`BUY NOW` caps 12 px, price 20 px bold), then a 3-column spec grid (registration date, CO2, power / body, VAT, country + flag).
5. Bottom: small bordered tags ("Immediately available", ...).
6. A separate narrow column on the right with a primary chevron; the whole row links to the car.

**Buttons** [x]: primary pill filled `#0061FF`, white text; secondary pill white with primary border and text.

**Search panel** [v]: white bordered panel with a wide input and a primary pill "Search" button with a magnifier icon.

## Implementation guidance for LiveAuction (Tailwind 4 + shadcn-vue)

1. Tokens in `resources/css/app.css`: light `--background: #F9F9F9`, `--brand: #0061FF`, new `--navy: #0A1B5F`; keep dark mode values; measure contrast (white on `#0061FF` ≈ 4.9:1).
2. One container for everything: `mx-auto max-w-6xl px-4`. Header and nav sit on white full-width bars, but their content uses the same container as the page.
3. Header: logo + wordmark left; nav row (Home, Browse cars, Sell a car) with an underline active state; pill buttons for Log in / Register; bell + avatar for users.
4. Catalogue: switch from a 3-column card grid to **full-width result rows** (fixes the empty right column when there are few cars); white panels on the grey page; sidebar 256 px.
5. Result row content from our data: title, `Starting price` / `Current bid` + price, countdown strip under the photo, spec grid (year, km, fuel, gearbox, power, location), tags for real facts only (Buy now available, Reserve met / not met, N bids).
6. Keep the rules already in place: one accent (blue) for actions, `--danger` for the last-minute countdown, prices tabular, AA contrast.

## Image references (from the capture)

- Logo: https://www.openlane.eu/v6/images/openlane-logo.svg (reference only; never reused).
- Car thumbnails, for example `https://images.openlane.eu/thumbnail/6082949/24ab6ed6-...jpg?size=300`: 300 px wide, landscape about 3:2, real lot photos (reference only, not reused).

## Unresolved

- Mobile catalogue layout and the filter drawer: not captured.
- Exact panel border color and paddings: estimated.
- Banner art, hover and focus states: not inspected.
