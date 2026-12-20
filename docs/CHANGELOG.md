# Changelog

## 2026-12-20 (shopper rate limits, approved by the owner)

- Add-to-cart and checkout limits now count per shopper (logged-in customer, else browser session) instead of per IP address: Kuwaiti mobile networks put many customers behind one shared IP. Same per-shopper numbers as before (60 adds and 10 checkouts a minute); a per-IP ceiling (600 and 100) stays as a backstop against bots that drop cookies. Named limiters `add-to-cart` and `checkout` in `AppServiceProvider`; numbers in `config/sportfit.php` (`rate_limits`). Tests: `ShopperRateLimitTest`.

## 2026-12-19 (peak-hours readiness, approved plan; not yet run on the owner's machine)

- **Indexes** (migration `2026_12_19_100000`, run `php artisan migrate`, no reset): storefront lookups (variations by product/active/price, images, reviews, products by category and listing order, carts by user and guest session, cart items, orders by user, order items by variation). Duplicate foreign keys from the original baseline (`x_fkey` + `x_fkey1`) dropped on PostgreSQL, one of each kept. Measured with 1,206 products: price sorting ~177 ms to ~26 ms per request. Test: `StorefrontIndexesTest`.
- **Redis** for sessions, cache and the queue (the approved "Redis queue/cache" decision): `redis` service in `docker-compose.yml`, `docker-compose.prod.yml` and `.railway/railway.ts`; phpredis in both Dockerfiles; `.env.example` defaults to Redis. Tests keep in-memory drivers.
- **Storefront cache** (`App\Support\StorefrontCache`): shop settings, footer support pages and categories (1 hour backstop), homepage banner and shelves (5 minutes, as cards carry stock labels). Keys are versioned; any successful admin change flushes them (`FlushStorefrontCache` on the admin routes), so edits show at once. Product page, cart and checkout stock are never cached. `cache.serializable_classes` now allows our storefront models only (Laravel 13 refuses objects by default; found when testing against Redis). Tests: `StorefrontCacheTest`.
- **PHP workers** (production image): php-fpm pool `docker/php/fpm-pool.conf`, `PHP_FPM_MAX_CHILDREN` default 20 (was php-fpm's 5), spare servers derived in the entrypoint, worker recycling every 500 requests, 5-second slow log. Railway: 10 on staging, 20 on production.
- **Load test** `loadtest/evening.js` (k6 in Docker): ramps to 50 shoppers over 10 minutes; pass mark p95 under 500 ms and under 1% failures.

## 2026-12-19 (Railway staging setup)

- Railway is configured as code in `.railway/railway.ts` (Railway Infrastructure as Code) with its own `package.json`, kept out of the app build and the Docker image. It defines Postgres (daily and weekly backups), web, worker and scheduler in EU West (Amsterdam) for the `staging` and `production` environments. Health check `/up` on web only; migrations run as web's pre-deploy command; `DB_URL` comes from Postgres; secrets are Railway shared variables, never in the repo.
- `railway.toml` removed: Railway deprecated it (new services ignore it; existing ones stop reading it on 2027-01-01), and as one shared file it would have put the web health check on the worker and scheduler.
- New `SEARCH_INDEXING` setting (default true). When false (staging) every response carries `X-Robots-Tag: noindex, nofollow`. Tests in `SecurityHeadersTest`.
- `docs/DEPLOYMENT.md` Railway section rewritten to match. Owner approved the plan on 2026-12-19 (R2 for images, Gmail SMTP for staging email).

<<<<<<< HEAD
## 2026-12-13 (production boot fixes, branch sportfit-prod-boot; nothing built or run yet)

- `.dockerignore` now excludes `.env`, `.env.*`, tests and local caches, so a local build can no longer copy dev secrets into the image.
- `Dockerfile.prod`: one image runs nginx + php-fpm (role `web`) or any artisan command; the vendor stage no longer runs composer scripts that need `artisan` (`--no-scripts --ignore-platform-reqs`); the freshly built `vendor/` and `public/build` are copied after the app code so stale local copies cannot win.
- `docker/entrypoint.sh`: runs as `www-data`; migrates only when `RUN_MIGRATIONS=true` (web service only, no longer on every container including the worker); route caching falls back to uncached instead of crashing the container.
- Removed the broken `php artisan health:check` (the command never existed); the web container is checked on `/up`.
- `docker-compose.prod.yml`: services web, worker, scheduler (new; nothing ran `schedule:run` in production before) and postgres; uploads volume until R2; separate nginx service and `app_public` volume removed.
- `railway.toml`: no `startCommand` (php-fpm alone cannot answer Railway's HTTP health check); worker and scheduler start commands documented.
- New `php artisan sportfit:create-owner` (prompt-only, refuses when an Owner exists) so production has a way to create the first Owner. Test: `CreateOwnerCommandTest`, not run yet.
- New `docs/DEPLOYMENT.md`.
- Smoke test found and fixed: nginx failed to start with a duplicate `gzip_vary` (Alpine's default config already sets it); the gzip settings now live inside the `server` block.
=======
## 2026-12-17 (verification run and security package update)

- First full verification run by machine: PHP 8.4 in Docker with GD and pdo_pgsql. All 249 tests pass on SQLite (the phpunit default) and on PostgreSQL 17; `migrate:fresh --seed` runs cleanly on a scratch PostgreSQL 17 database (not the owner's dev database). Vite production build passes; `npm audit --omit=dev` finds 0 vulnerabilities.
- `composer update` within the existing `composer.json` limits (no constraint changed): Laravel 13.21.1 to 13.48.0, Symfony 8.1 to 8.2, Guzzle 7 to 8 (pulled in by the framework), CommonMark 2.10, Carbon 3.15, phpdotenv 5.8, PHPUnit 12.5.50 and others. `composer audit` went from 90+ advisories (including SQL injection in Laravel's PostgreSQL grammar) to none. All 249 tests pass on SQLite and PostgreSQL after the update.
- Only `composer.lock` changed. Run `docker compose exec app composer install` after pulling (or rebuild the app image).
>>>>>>> 8961869d9b4a06c2ee907a92a5ee889de404cb8f

## 2026-12-13 (footer logo, not committed)

- The storefront footer shows the SportFit logo image instead of the SPORTFIT text.

## 2026-12-13 (temporary category pictures, not committed)

- Homepage category cards show a bundled temporary picture in the style of the approved design (illustrated equipment on warm grey: treadmill, rack, dumbbells, mat, kettlebell, bench, machines) at `public/images/categories/<slug>.svg` (`default.svg` for any other category) until a photo is uploaded in admin; uploaded photos keep the white-text overlay. An uploaded photo always wins. No upload flow change. Test: `CategoryPlaceholderImageTest`. Not run by me.

## 2026-12-13 (variations on the New product form, not committed)

- The New product page now has a Variations section: one or more rows, each with a value per attribute (Weight, Colour, ...), SKU, price (KWD), stock, low-stock alert and Active. "Add another variation" adds rows; a completely blank row is ignored. Everything is validated first and saved in one transaction with the product, so a bad row saves nothing. Editing a saved product is unchanged.
- The shared rules live in `App\Support\VariantFields`, used by both this form and the existing variation form on the edit page. `_variant_fields` takes a `$base`/`$row` so the same fields serve both.
- Tests: `ProductCreateVariationsTest`. Not run by me.

## 2026-12-13 (dashboard visual pass, not committed)

- Layout now follows the agreed hierarchy: KPI cards, then the revenue-and-orders chart beside order status, then top-selling products beside revenue by category, then Needs attention, inventory, customers, activity. Needs attention moved below the charts; nothing was removed.
- `x-admin.line-chart` is now a multi-series chart: revenue as an area line on the left axis, orders as a second line on its own right axis, an optional dashed previous-period revenue line, a legend, and a tooltip that lists every series. Previous period is drawn for hourly and daily views only (it lines up bucket by bucket); weekly and monthly views say so.
- Top sellers are a ranked list with the product's primary thumbnail (one extra query for all thumbnails), units sold, revenue (Owner only) and a bar relative to the best seller. New `x-admin.product-rank`. Revenue by category keeps the bar list with each category's share.
- KPI cards have a fixed minimum height and a soft shadow; the donut stacks its legend below so it fits a one-third column.
- Accent colour is the existing SportFit brand red, not a new orange; categories are single-level (no parent column), so there is no nesting to aggregate; admin stays English-only (locked decision). No schema change.
- Tests added to `DashboardTest` (previous window, overlay by grouping, thumbnails, section order). Not run by me.

## 2026-12-13 (dashboard charts, not committed)

- Charts are server-rendered inline SVG plus a little Alpine; no chart library or other dependency was added. Data comes from the existing `SalesReport` / `InventoryReport` query classes, so every chart follows the same revenue rules and the same period filter as the figures above it.
- New components: `x-admin.line-chart` (responsive, HTML axis labels so they stay readable on phones, tooltip on hover/touch/arrow keys, hidden data table), `x-admin.donut-chart` (order status, with a legend carrying counts and percentages), `x-admin.chart-error`. `x-admin.bar-list` gained optional links and now draws revenue by category and top sellers. `x-admin.bar-chart` is no longer used (safe to delete the file).
- Revenue and orders are line charts with Daily / Weekly / Monthly grouping (`?group=day|week|month`) for the 30-day and 12-month periods; 7 days is daily and Today is hourly. Grouping only changes the buckets: the window, totals and comparisons are unchanged, and the bucket sums equal the period total. Weeks start on `WEEK_STARTS_ON`; first/last weeks and months can be partial and say so.
- Loading state: period and grouping links dim the charts with a "Loading charts" notice until the page arrives. Error state: if a chart's query fails it is logged and replaced by an error with a retry link while the rest of the dashboard still loads. Empty states unchanged.
- Tests added to `DashboardTest` (groupings, weekly buckets on Sunday and Monday starts, every grouping summing to the same revenue, chart rendering, empty states in every period and grouping, failing-chart error state, role gates). Written but NOT yet run by me: no PHP in my sandbox. Run `docker compose exec app php artisan test` and rebuild assets (`docker compose exec app npm run build`).

## 2026-12-13 (dashboard: business overview, not committed)

- Dashboard rebuilt on query classes in `app/Services/Dashboard` (`SalesReport`, `ActionCenter`, `InventoryReport`, `CustomerReport`, `ActivityFeed`) and `app/Support/Dashboard/DateRange`; the controller only chooses what each role may see. New components: `x-admin.metric`, `x-admin.bar-chart` (SVG with a hidden data table for screen readers), `x-admin.bar-list`, `x-admin.change`.
- Period selector (today, 7 days, 30 days, 12 months) drives trends, status mix, category sales, best sellers, unsold products and customers. Headline cards are always today / this week / this month.
- Migration `2026_12_13_090000` adds reporting indexes (run `php artisan migrate`, no reset). Config: `WEEK_STARTS_ON` (default 0 = Sunday), `STALE_ORDER_HOURS` (default 24).
- Fix: order status history rows never stored their time (`created_at` was not fillable); new rows now do. Older rows stay without a time.
- Behaviour I chose, needing the owner's approval (see DECISIONS.md "Dashboard"): money figures are Owner-only; "needs processing" is Confirmed only (it used to include Pending Payment); week starts Sunday.
- Tests: `tests/Feature/Admin/DashboardTest.php` (written, not run).

## 2026-12-12 (optional product details)

- New `product_specs` table (migration `2026_12_12_230000`; run `php artisan migrate`, no reset needed): optional name/value rows per product with Arabic versions, up to 30. Admin edits them in a "Details (optional)" block of the product form (add/remove rows, name suggestions from existing names). Saved with the product in one transaction; blank rows are skipped, a half-filled row is rejected.
- Shown on the product page as a "Specifications" list (Arabic falls back to English). They do not affect price or stock: options the customer picks stay as Variations. Tests: `ProductSpecTest` (written, not run).

## 2026-12-12 (admin panel and account/profile frontend; not committed)

- Admin design system: `.adm-*` component layer in `resources/css/app.css` (cards, buttons, inputs, badges, tables, alerts, menu items). Admin layout rebuilt: ink sidebar with grouped, permission-aware navigation (built from the existing gates), active state, mobile top bar and drawer, user block with logout, page header with an `actions` slot.
- New components: `x-admin.stat` (KPI card), `x-admin.row-actions` (keyboard-accessible row menu), `x-admin.order-status` (status badge), `x-account-nav`; palette-styled pagination view (`vendor/pagination/tailwind`).
- Dashboard: "Needs attention" KPIs, orders today / this month (cancelled excluded, shop timezone), recent orders and latest enquiries, catalogue KPIs. Each block still follows its gate. Read-only queries only; no revenue figure (no agreed definition).
- Every admin module restyled to the same system (orders, products incl. variations and images, categories, attributes, customers, enquiries, reviews, banners, pages, delivery areas, settings). Filter bars are now cards with labels and a Clear link; Edit/Delete moved into the row menu. Routes, forms, validation, confirms and authorization are unchanged.
- Customer account: profile is now an account page on the storefront layout (overview figures, personal details, recent orders, delivery address, wishlist link, password, delete account with modal). Orders and wishlist pages share the account navigation. `/dashboard` renders on the storefront layout. Shared form components (`text-input`, labels, buttons) use the brand palette.
- Delivery address is read-only and comes from the last order, as it fills checkout (DECISIONS: no saved-addresses feature). No address book was built.
- New strings in `lang/en.json` and `lang/ar.json` (Arabic needs native review). Tests: `tests/Feature/AdminProfileUiTest.php`.

## 2026-12-12 (mobile-first pass; not committed, awaiting manual check)
- Hero background: a dark, warm-lit gym picture (`public/images/hero/gym-hero.webp` 2000x1000 about 19 KB, `gym-hero-mobile.webp` 900x1200 about 12 KB) is used when the active banner has no image of its own; a banner's own desktop/mobile image replaces it. Full-width `object-cover`, a darker gradient for text, first image `fetchpriority=high`. The background lives in `partials/hero-media.blade.php`, so switching to video later is turning on `HERO_VIDEO`. **The two stock images are generated placeholders (illustrated rack, bench and barbell), not photographs.** Replace them, or upload a real photo as the banner image in Admin > Homepage banners.
- Update: the homepage banner is a picture for now. Video is built but switched off (`HERO_VIDEO=true` in `.env` turns on the admin video fields and playback). The new hero video columns stay in the schema.
- Shell: `viewport-fit=cover`; compact 56px header (menu, wordmark, search, cart; account and wishlist move to the menu and tab bar on phones); accessible slide-in menu (opens from the start edge, so from the right in Arabic; focus moves in and back, Escape and backdrop close it, page behind is inert and does not scroll); fixed phone tab bar (Home, Shop, Wishlist, Cart, Account) that respects the home-bar safe area. The tab bar is replaced by a sticky bar on the product page and the checkout (`<x-store-layout :bottom-nav="false">`).
- Touch: icon buttons, filter chips, variant buttons, steppers and form fields are at least 44 px; text inputs are 16 px on phones (no iOS zoom). Product-card heart is a 44 px target with a 36 px visual.
- Homepage hero shows one banner (the active one with the lowest sort order; no carousel, owner decision). It can be an image or a muted looping video with the desktop image as its poster and an optional lighter phone video. The video loops silently, pauses in a hidden tab, and does not autoplay or download with reduced motion or data-saver (poster shown instead). No active banner still shows the default heading. The full logo moved to a small corner mark on tablet and up.
- Admin > Homepage banners: video and phone video upload (MP4/WebM, 20 MB, `config('sportfit.hero_video_max_kb')`), "remove video", Type column; files are deleted on replace, remove and delete.
- Upload limits: new `docker/php/uploads.ini` (24 MB upload, 28 MB post) copied by both Dockerfiles; nginx `client_max_body_size` raised to 30M. **The dev image must be rebuilt (`docker compose build app`) for PHP to pick this up.**
- Schema (baseline migration edited, needs `migrate:fresh --seed`): `hero_banners.video`, `hero_banners.video_mobile`.
- Homepage: categories are a swipe row on phones (grid from tablet); featured tabs scroll sideways; tighter spacing and type scale.
- Product list: filters open as a bottom sheet on phones (Filters button with active count, Apply and Clear in the sheet, Esc and backdrop close); chips with dropdowns from tablet up; sort stays in the toolbar. The page needs JavaScript for filters on phones (sort and search still work without).
- Product page: swipeable gallery with counter and sideways thumbnails; sticky bottom bar on phones (price, option, quantity stepper, Add to Cart) submitting the same form (`form="add-to-cart"`).
- Cart: stacked cards with 44 px actions and a total plus Checkout bar that stays above the tab bar. Checkout: single column; total and Place order bar fixed at the bottom on phones; summary stays beside the form from tablet up.
- Orders, track, wishlist, support pages, sign-in pages: spacing, full-width buttons, safe areas.
- Admin: phone top bar with a drawer menu; orders, products, customers, enquiries, categories, support pages, attributes and banners lists turn into labelled cards on phones (`.table-stack` + `data-label`), tablet and up keep tables; filter bars stack; modal respects the bottom safe area.
- Arabic: only logical classes (ms/me/start/end, `rtl:` flips for arrows and slide-in direction); a test scans storefront views for physical left/right classes. 19 new strings added to `lang/*.json` (Arabic wording needs native review).
- Tests added (not yet run, no PHP in the build sandbox): `MobileResponsiveTest`. Vite production build passes.

## 2026-12-12 (step 6: online payments, gateway-neutral)
- Payment layer that does not depend on a provider: a `PaymentGateway` interface (create payment page, verify webhook, look up status), a `PaymentManager`, and a development-only `fake` driver (ignored in production). With `PAYMENT_GATEWAY` empty the shop is cash-on-delivery only, exactly as before. A real driver (MyFatoorah, Tap, KNET...) is one new class once the business chooses a provider.
- Online checkout (only when a gateway is configured): the customer picks "Pay online"; the order is created as Pending Payment, stock is reserved for 30 minutes (`PAYMENT_HOLD_MINUTES`), and the customer is sent to the gateway. Customer and staff emails are sent only once payment is confirmed.
- Every gateway result (webhook, customer return, reconcile job) goes through one place and is applied exactly once: each event id is stored under a unique constraint, a payment is confirmed once, repeats and second events change nothing and send no second email.
- Webhook `POST /webhooks/payments` (signature checked, no CSRF, throttled). Genuine repeats answer 200; bad signatures 400; no gateway configured 404.
- Safety cases: wrong amount is not confirmed and staff are emailed; payment arriving after the hold expired keeps the order cancelled, stock stays released, and staff are emailed to refund or re-create it; failed payments can be retried from the order page while the hold runs.
- Holds: `payments:expire-holds` (every minute) asks the gateway one last time, then cancels unpaid online orders and releases the stock; `payments:reconcile` (every 5 minutes) picks up payments whose webhook never arrived. A new `scheduler` container in docker-compose runs them. The order page also checks the gateway when the customer comes back.
- Admin: unpaid online orders can only be cancelled; "Mark cash received" is for cash-on-delivery orders only; the order page shows payment method, gateway and hold deadline.
- Schema (baseline migration edited, needs `migrate:fresh`): `orders.hold_expires_at`.
- Tests: option hidden without gateway, hold and redirect, webhook idempotency and signatures, amount mismatch, retry, expiry and stock release, missed webhook, late payment, order-page check, admin guard, commands, fake driver blocked in production.

## 2026-12-12 (step 5: orders admin, reviews, enquiries, invoices)
- Admin orders (Owner and Order Staff): list with search (order number, name, email, phone), status and date filters; order page with items, totals, customer and address, payment, full status history (who changed it) and a status form that offers only valid next steps. Shipping can carry a tracking number; every change emails the customer. "Mark cash received" works once, after delivery. Cancelling, returns and refunds remain manual.
- Customers (Owner and Order Staff): read-only list and detail with their orders; staff accounts are not listed.
- Dashboard: counts for new orders, ready to ship, reviews waiting, new enquiries.
- Reviews: anyone can submit (name, email, 1-5 stars, text, up to 3 JPG/PNG photos of 2 MB). Every review is held until Owner/Order Staff approve it. "Verified Buyer" = the reviewer's email matches a delivered order containing that product; it is re-checked at approval. Approved reviews and the average rating show on the product page, product cards and homepage shelves (stars hidden when a product has no reviews). Deleting a review removes its photos.
- Enquiries: public Contact page (general enquiry or callback request, with the product captured from a product page), spam honeypot and throttle; admin inbox with status New/Contacted/Closed and notes; staff are emailed on arrival (same address as new-order emails). No automated quotations.
- Invoices: printable invoice page (use the browser's Print / Save as PDF) for staff from the order page and for customers from their private order link. Number = order number, no tax, KWD, cash on delivery. Shop name, address, phone and email come from Owner Settings. No logo yet; no PDF library added.
- Schema (baseline migrations edited / new, needs `migrate:fresh`): `reviews` gained `reviewer_name` and `reviewer_email`; new `enquiries` table.
- Tests: order admin, status flow and stock, cash received, customers, reviews and moderation, Verified Buyer, ratings, enquiries, invoices, settings.

## 2026-12-12 (step 4: checkout)
- Checkout page for guests and logged-in users: name, phone (Kuwait, 8 digits), email (required), delivery area, block, street, house/building, landmark, notes. Cash on delivery only; the payment block is ready for a gateway in Step 6. Logged-in users get their last order's details pre-filled (replaces saved addresses; the `addresses` table stays unused).
- Delivery areas: new `areas` table seeded with a draft list of Kuwait governorates and areas (fees all 0.000, Arabic names included). Owner-only screens to edit each fee, switch areas on/off, add/delete, and set one fee for a whole governorate. Replaces the old shipping rules. No free-delivery threshold and no minimum order.
- Orders: stock is reserved with row locks when the order is placed and deducted only when it is marked Shipped; cancelling before shipping releases the reservation. Available stock = on-hand minus reserved (storefront, cart and admin all use it). Statuses: Pending Payment, Confirmed, Processing, Shipped, Delivered, Cancelled (forward-only; cancel only before Shipped). COD orders start Confirmed. Every change is stored in the status history.
- Double-submit safe: each checkout form carries an idempotency key with a unique database constraint; the same key always returns the same order.
- Order pages: confirmation/status page through a private link, guest lookup by order number + email (throttled, generic miss message), "My orders" for logged-in users.
- Emails (queued): customer confirmation, customer status change (in the order's language), staff new-order email. Staff address is an Owner setting; if empty, the Owner's login email.
- New Owner-only Settings screen (staff order email, max images per product).
- Removed: Razorpay webhook controller/service/route/config and env keys, shipping rules, OversellException.
- Schema (baseline migrations edited, needs `migrate:fresh`): orders gained `email`, `locale`, `access_token`, `idempotency_key`, `currency`, `shipping_block`, `stock_status`, `area_id` (guest_email/guest_phone removed); product_variants gained `reserved_quantity`; new `areas` table.
- Tests: checkout (guest/user), idempotency, oversell, reservation/release/deduction, status rules, emails, tracking lookup, area admin.
- Not yet: admin screens for staff to change order status (Step 5; `OrderService::changeStatus` is ready).

## 2026-12-12 (step 3: storefront)
- Cart works for guests (30-day cookie token) and users; guest cart merges into the account cart on login/register, capped at stock. Cart never reserves stock (reservation is Step 4). Items that become unavailable are flagged; header shows an item count.
- Homepage: hero banner, category grid and Featured / New Arrivals / Best Sellers shelves (empty shelves hidden).
- Owner-only admin screen for homepage banners (English + Arabic text, desktop and mobile image, link, order, on/off). Banner table gained Arabic columns and sort order (baseline migration edited, needs `migrate:fresh`).
- Product page: image gallery, variation picker with live price and stock, quantity, related products. Listing and homepage share one product card.
- New storefront layout with header (language switch, cart, account) and footer (contact details are a placeholder).
- Order lines now always store an English variation label.
- Checkout button is disabled until Step 4.
- Tests: guest cart, merge, stock limits, ownership, homepage and banners.

## 2026-12-12 (step 2: admin panel)
- Admin layout (English, role-aware menu) and dashboard with catalogue counts, low-stock and out-of-stock numbers.
- Categories: English + Arabic name/description, sort order, active/hidden; cannot delete a category that has products.
- Products: searchable, filterable (category, low/out of stock), paginated list; add/edit with English + Arabic text, slug, flags (available, hidden, featured, best seller, new arrival).
- Variations: admin-managed attributes (Weight, Colour, Size...) with Arabic values; each variation has its own SKU, price (typed in KWD, saved as fils), stock and low-stock level; one value per attribute.
- Images: upload (JPG/PNG/WebP, 2 MB each), delete, reorder, choose main; limit 8 per product (setting `max_product_images`); stored on the local `public` disk, switchable to Cloudflare R2 through `PRODUCT_IMAGE_DISK`.
- Storefront: hidden products are not shown; Arabic text with English fallback; product images; "Out of Stock" labels; variation labels in cart and orders.
- Schema (baseline migrations edited, needs `migrate:fresh`): `name_ar`/`description_ar` columns; removed pickle-shop fields (ingredients, shelf life, storage, seasonal) and variant `weight`; `order_items.weight` is now `variant_label`; new attribute tables; trigram search indexes on PostgreSQL.
- Removed the pickle demo seeders; added a local-only demo catalogue seeder.
- Access: Owner and Product Manager manage the catalogue; Order Staff get 403.
- Tests: category, product, variation, attribute, image and storefront tests added.

## 2026-12-12 (step 1: foundation)
- Currency: prices are whole fils (1 KWD = 1,000 fils), shown with 3 decimals through App\Support\Money; rupee symbol removed; payments currency defaults to KWD.
- Cash on delivery is the default payment method (no gateway fields).
- Roles: users.role (owner / product_manager / order_staff) replaces is_admin; gates; `role:` middleware; placeholder English-only /admin page; local Owner seeder.
- Language: storefront under /en and /ar, locale middleware, RTL layout and Arabic font, language switch, lang/en.json and lang/ar.json (Arabic UI strings need business review).
- Fixed: all baseline migrations created `id` without auto-increment (now `$table->id()`); registration and profile used a missing `name` column (now first_name / last_name).
- Replaced the Laravel welcome page with a SportFit placeholder; removed "Our Pickles" wording.
- Tests: Money, locale and admin-access tests added; existing Breeze tests updated for /en prefixes.

## 2026-12-12 (setup)
- Cloned the repo and got it running in Docker.
- Fixed composer.lock (missing league/flysystem-aws-s3-v3) and the duplicate gateway columns migration.
- Renamed Rasova to SportFit in config, compose files and README; order number prefix SPF-.
- Removed tax / GST support (model, tables, columns, checkout logic).
- Added project docs and CLAUDE.md.

## 2026-12-12 (frontend design, part 1)
- New brand look: red/black/sand colours, Montserrat, dark header with search and icons, dark footer with shop contact details, logo SVG, reusable button and heading classes.
- Homepage redesigned: hero with logo, category cards (image or fallback tile), two promo banners, featured products with category tabs, trust row. `Category::image_url` accessor added.
- Arabic and English strings added for the new labels (Arabic needs business review).

## 2026-12-12 (frontend design, part 2: remaining storefront work)
- Product list page: breadcrumb, title and count, category description, Type / Price / Availability filters, sort (newest, price both ways, name both ways), "Show more" (loads the next page as JSON; the link still works without JavaScript), Arabic plural count.
- New product card: wishlist heart, rating, price, Add to Cart for single-variation products or Choose options, Out of Stock label.
- Wishlist: heart on cards, My wishlist page, header heart with count, guests are sent to log in and the product is saved afterwards. `WishlistService`, unique constraints on wishlists and wishlist_items.
- Support pages: Delivery, Installation, Warranty, FAQs, About. English + Arabic text editable by the Owner (Admin > Support pages), seeded as empty drafts, shown in the footer only when published. Arabic columns added to `pages`.
- Get a quote: `quote` enquiry type with company name; staff inbox and email show it; linked from the header (Commercial), footer and homepage.
- Category image upload in the admin category form (replace, remove, 2 MB, JPG/PNG/WebP).
- Validation: new `App\Support\Input` rules (names, address lines, Kuwait phone, tidy/clean helpers) used by checkout, contact/quote, registration and profile; HTML attributes (required, pattern, maxlength, autocomplete, inputmode) on the forms. Checkout phone must be a Kuwait number starting 2, 5, 6 or 9. Emails are lower-cased at checkout.
- Fixes: order number is checked for clashes before saving; `[x-cloak]` CSS was missing, so hidden panels could flash; guest/auth/admin layouts now load Montserrat and the SportFit logo; language switch readable on light and dark backgrounds.
- Accessibility: skip link, visible focus ring, aria-labels on icon buttons, aria-live for the product count, role=alert on error boxes.
- Schema edited in baseline migrations (needs `migrate:fresh --seed`): pages.title_ar/content_ar, enquiries.company, unique wishlist rows.
- Tests added: ProductListingTest, WishlistTest, SupportPagesTest, QuoteRequestTest, Admin/CategoryImageTest, InputValidationTest. NOT YET RUN (no PHP in the assistant's sandbox); the owner runs the suite.
