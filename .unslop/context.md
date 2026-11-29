# unslop context

## Product

- What: live car auctions; browse cars with photos and specs, bid in real time
- Users: private buyers and small dealers, desktop and phone (assumed; confirm)
- Scene: comparing several cars calmly, then a tense last minute before the auction ends
- Platforms: web (Laravel + Inertia + Vue 3, Tailwind 4, shadcn-vue from the starter kit)

## Surfaces

- Home: Persuade
- Catalogue (/auctions), My bids, My listings: Operate
- Car detail (/auctions/{id}): Read; the current price is the one hero
- Create / edit auction form: Operate

## Keeps (written decisions; the project wins over the checklist)

- Starter kit tokens (shadcn neutral palette, Instrument Sans, radius) stay; dark mode + appearance setting stay
- One brand accent only for the bid action (`--brand`, white text; measured AA light and dark); everything else neutral
- Money: whole dollars, `$12,500`, tabular numerals
- Signature: the countdown turns `--danger` (text role, measured AA light and dark) in the last minute
- Logo: text wordmark "LiveAuction", no Laravel mark

## Machine-read

- scale: 0,1,2,4,8,12,16,20,24,32,40,48,64
- allow: stock-kit
- hook: on

## Not negotiable here either

Contrast, focus, target size and invented claims can't be allowed
(principles 5 and 6). They are reported with the measured value.
