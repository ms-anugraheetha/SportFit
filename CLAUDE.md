# SportFit — instructions for AI assistants

Read these at the start of every session, in this order:
1. docs/PROJECT_CONTEXT.md
2. docs/DECISIONS.md (approved decisions are LOCKED)
3. docs/ARCHITECTURE.md
4. docs/IMPLEMENTATION_STATUS.md
5. docs/CHANGELOG.md

## Rules
- Act as senior architect / tech lead. Recommend, explain the reasoning, then wait.
- Once the owner explicitly approves a decision it is LOCKED. Never change it without explicit approval.
- Wait for the owner's confirmation before starting feature work. Get an approved plan before code changes.
- Explain technical decisions; do not generate code blindly.
- Never reset, drop or wipe a database without approval and confirmation that it is the SportFit dev database.
- This repo is SportFit only. Rasova is a separate project: do not touch its repo or database.
- Update docs/CHANGELOG.md and docs/IMPLEMENTATION_STATUS.md with every change.

## Project facts (durable)
- SportFit: premium fitness-equipment e-commerce site for Kuwait. Branch `sportfit-kw`. GitHub `ms-anugraheetha/SportFit`. The owner runs all git and docker commands; never commit or push on your own.
- Stack: Laravel 13, PHP 8.4, Blade + Alpine, Tailwind (v3 config) via Vite 8, Breeze auth, PostgreSQL 17. Tests use in-memory SQLite, so guard Postgres-only SQL with `DB::getDriverName() === 'pgsql'`.
- Docker services: `app`, `nginx` (port 8000), `worker` (queue), `scheduler` (`schedule:work`), `postgres` (DB `sportfit`). Run everything through `docker compose exec app ...` (artisan, composer, npm). Run `npm run build` after any view or Tailwind change.
- Windows bind-mount quirks: no symlinks, so nginx aliases `/storage/` and `.npmrc` sets `bin-links=false`; package.json scripts call Vite through `node node_modules/vite/bin/vite.js`.
- AI sandbox limits: the Linux VM used by the assistant has no PHP, Docker or Node, so code cannot be run or linted there. The owner runs tests and builds and pastes the output back.
- Local dev login: `owner@sportfit.test` / `password` (seeded, local only). Staff need a second login step (authenticator app); `STAFF_TWO_FACTOR=false` in the local `.env` skips it, production ignores that. `.env` stays untracked.

## Architecture conventions
- Money: whole fils (1 KWD = 1,000), format with `App\Support\Money`. No tax. Single currency KWD.
- i18n: routes live under `/{locale}` (en|ar). `SetLocale` strips the locale route parameter, so controller methods must not take `$locale`. Strings in `lang/en.json` and `lang/ar.json`; add both for every new label. Models use `localized('field')` (Arabic with English fallback). Admin is English-only at `/admin`.
- Admin UI: use the `.adm-*` classes (`adm-card`, `adm-btn adm-btn-primary|secondary|danger`, `adm-input`, `adm-label`, `adm-badge adm-badge-ok|warn|bad|ink|muted`, `adm-table table-stack` with `data-label`) and `<x-admin.stat>`, `<x-admin.row-actions>`, `<x-admin.order-status>`; no raw gray/blue utility styling in `resources/views/admin`. Customer account pages use `<x-account-nav>` on the store layout; saved addresses go through `AddressService` (one default, limit 10), and `App\Support\DeliveryAddress` holds the address rules shared with checkout.
- Roles: owner, product_manager, order_staff (`users.role`, not mass-assignable; customers have no role). Gates: `access-admin`, `manage-catalogue`, `manage-orders`, `view-customers`, `manage-settings`.
- Services hold business logic: CartService, CheckoutService, OrderService, PaymentService, ReviewService. Controllers stay thin.
- Scripts: a Content-Security-Policy blocks code inside pages. Alpine is the CSP build: simple expressions only in Blade; anything longer is an `Alpine.data` component in `resources/js/app.js`, data goes in a `data-` attribute with `Js::encode()` (never `@js()`), confirmations use `data-confirm`. A new external host must be added to `App\Support\ContentSecurityPolicy`.
- Staff second login step: `TwoFactorService`; `RequireSecondStep` covers every route behind `auth`.
- Stock: reserve at order, deduct on Shipped, release on cancel before shipping (`orders.stock_status` guards double handling). Order statuses: Pending Payment, Confirmed, Processing, Shipped, Delivered, Cancelled.
- Payments: gateway-neutral (`PaymentGateway` interface, `FakeGateway` for dev/test only). Webhook `POST /webhooks/payments`. Idempotency through unique DB constraints. Launch is online payment only (2026-12-29); COD stays on for testing until the Owner switches it off (`Setting::cashOnDeliveryEnabled()`), which needs a connected gateway. Always ask `PaymentManager::methods()` how customers can pay; empty = no orders.
- Schema changes edit the baseline migrations and need `migrate:fresh --seed`: only after the owner approves and confirms it is the SportFit dev DB.

## Frontend design (in progress, started 2026-12-12)
- Source designs: two PDFs from the owner (homepage and Strength category page). Logo supplied as PDF, converted to `public/images/sportfit-logo.svg`.
- Brand tokens in `tailwind.config.js`: `brand` #E31E3F (dark #C0152F), `ink` #0B0B0C, `sand` #F2F0EE. Font Montserrat (lang `ar` uses Noto Sans Arabic). Component classes in `resources/css/app.css`: `btn-brand`, `btn-outline`, `heading-display`.
- Header is a dark bar with a text wordmark (SPORT red, FIT white); the full logo is used in the homepage hero. Footer is dark, four columns, contact details from Owner Settings.
- Decided: brands are optional on products (`Brand`, shop filter and sort, 2026-12-27); quotes are off by default (`Setting::quotesEnabled()`); delivery cost always goes through `App\Support\DeliveryFee`; no mobile-specific designs; product, cart, checkout and order pages only get colours and fonts; build wishlist, editable support pages and a quote form.
- Done (code written; the owner verifies in the browser): store layout, homepage, product list page (filters Type/Price/Availability, sort, "Show more" via JSON, `products/_cards`), product card with wishlist heart and Add to cart, wishlist (`WishlistService`), support pages (`pages` table, fixed slugs in `Page::SLUGS`, seeded as drafts, Owner edits at /admin/pages), quote requests (`enquiries.type = quote`, `company` column), category image upload.
- Categories have two levels (2026-12-21): `categories.parent_id`, main categories have none. `Category::storefrontList()` returns active main categories with `children` = active subcategories that have visible products; `Category::storefrontFind($slug)` finds either level; `Category::tree()` for admin selects. A main category page includes its subcategories' products. "Type" filter = category, subcategories nested. Guests tapping a heart go to `wishlist.save` (a GET behind `auth`) so they log in and the product is saved afterwards.
- Support pages are plain text rendered as escaped paragraphs; never output Owner text as raw HTML. Policies (delivery, warranty...) are business content: do not write them for the owner.
- Shared input rules live in `App\Support\Input` (name, address, Kuwait phone, tidy/clean helpers): reuse them for any new form. The contact form accepts international phones; checkout needs a Kuwait number (8 digits, starting 2, 5, 6 or 9).
- Flash messages: pages that do not print their own flash pass `:flash="true"` to `<x-store-layout>`.
- Mobile-first (2026-12-12): design for phones first, enhance at `md` (768) and `lg`. Rules: touch targets >= 44 px (`touch-target`, `min-h-[2.75rem]`), logical classes only (ms/me/start/end, `rtl:` for flips; a test scans storefront views), fixed bottom controls add `pb-safe` / `env(safe-area-inset-bottom)`, images and videos lazy with explicit aspect ratios. `<x-store-layout :bottom-nav="false">` drops the phone tab bar on pages with their own sticky bar (product, checkout). Admin lists use `class="table-stack"` with `data-label` on each `<td>` so they become cards on phones. Alpine components `heroCarousel` and `gallery` live in `resources/js/app.js`. The hero is the first active `HeroBanner` (image, or `video` + poster; one banner only, no carousel); upload limits are in `docker/php/uploads.ini` and nginx.
