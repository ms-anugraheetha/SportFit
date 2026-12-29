# Implementation status (2026-12-24)

## Login limits, second login step and browser rule (2026-12-29, approved by the owner)
- Done: see the three CHANGELOG entries. Checked in a headless browser with the rule on: the shop at 1280 and 390 px, English and Arabic, checkout, account pages and the admin pages, with no blocked files or script errors. Injected test scripts were refused.
- Not yet checked: a real phone app, Railway, photos from the real R2 bucket, Safari and Firefox.
- Needs from the owner: merge, `docker compose exec app composer install`, `php artisan migrate`, `npm install`, `npm run build`; deploy to staging and connect the Owner's phone app straight away; check one new Arabic message (too many login attempts).

## Nightly database copy (2026-12-29, approved by the owner)
- Done: see CHANGELOG. A real copy of the seeded database (PostgreSQL 17) was stored on a stand-in for R2 and restored into an empty database: same rows, indexes and constraints, and the shop ran on it.
- Not yet checked: Cloudflare R2 itself and Railway.
- Needs from the owner: merge, a private R2 bucket, two variables on `scheduler`, a redeploy, one manual run, and a restore practice before launch (steps in `DEPLOYMENT.md`, "Backups").

## Cash on delivery switch (2026-12-29, approved by the owner)
- Done: Owner-only switch, on for testing (see CHANGELOG). Launch is online payment only.
- Needs from the owner: merge after the online payment safety fixes, choose a payment provider and apply, check two new Arabic messages. Switch cash on delivery off once online payment works.

## Online payment safety (2026-12-29, approved by the owner)
- Done: four payment problems (see CHANGELOG). Tested with the fake gateway only, because no provider has been chosen.
- Needs from the owner: merge after the cart and stock fixes, and choose a payment provider.

## Cart and stock fixes (2026-12-29, approved by the owner)
- Done: five cart, checkout and stock problems (see CHANGELOG). Also checked with many requests at once on PostgreSQL 16, and in a headless browser at 390 px.
- Needs from the owner: merge, deploy to staging, check the new Arabic message.

## Language button hover colour (2026-12-29, owner request)
- Done: red on hover like the other header buttons (see CHANGELOG). Checked in a headless browser at 390 and 1440 px, English and Arabic.
- Needs from the owner: merge, deploy to staging.

## Error pages, search basics and error alerts (2026-12-29, plan approved by the owner)
- Done: branded error pages (see CHANGELOG). Checked in a headless browser at 390 and 1440 px, English and Arabic, with the database missing and in maintenance mode.
- Done: search engine basics (see CHANGELOG). Not yet checked with Google's own tools, which need the public site.
- Done: error alerts through Sentry (see CHANGELOG). Tested without a real Sentry account, so the first real email is still to be checked on staging.
- Needs from the owner for the alerts: `docker compose exec app composer install`, a free Sentry account and its key in Railway (steps in `DEPLOYMENT.md`).
- At launch: add sportfitkw.com to Google Search Console and submit `/sitemap.xml`. Needs access to the domain's DNS settings.
- Needs from the owner: merge, deploy to staging, and have the business check the Arabic wording and the home page description.

## Arabic footer phone number (2026-12-28, merge approved by the owner)
- Done: the number sits on the right with the other contact details on Arabic pages (see CHANGELOG). Checked in a headless browser at 390 px, Arabic and English.
- Needs from the owner: deploy to staging.

## Email sending (2026-12-28, Gmail with Railway Pro chosen by the owner)
- Done: decision and setup steps written down (see `DEPLOYMENT.md`, "Before the first real order"). No code change needed.
- Needs from the owner: Railway Pro, a Gmail app password, the mail variables on `web`, `worker` and `scheduler`, a redeploy, and a test email.

## Security review fixes (2026-12-28, approved by the owner, waiting for merge)
- Done: password needed to change a login email, staff cannot delete their own account, hidden data removed from review photos, Verified Buyer only for logged-in buyers, four PHP packages updated (see CHANGELOG).
- Needs from the owner: merge, `docker compose exec app composer install` (new package versions), `docker compose restart worker`, deploy to staging, check the new Arabic labels.

## Support button panel (2026-12-28, merge approved by the owner)
- Done: headset icon on the button, and a dark panel with "Contact details" and "Send a message" tabs (see CHANGELOG). Full test suite in the assistant's sandbox (PHP 8.3, SQLite). Checked in a headless browser at 320, 390 and 1440 px, in Arabic at 390 px, and with a keyboard. Not tried on a real iPhone.
- Needs from the owner: deploy to staging, and enter the phone, email and WhatsApp number in Admin > Settings.

## Contact page redesign (2026-12-28, merge approved by the owner)
- Done: two fold-out sections, the support panel's Continue opens the form (see CHANGELOG). Checked in a headless browser at 390 and 1440 px, English and Arabic.
- Needs from the owner: deploy to staging, enter the phone, WhatsApp number and email in Admin > Settings, and check the Arabic wording.

## Support menu with two options (2026-12-28, on branch `claude/project-thread-0sle8v`, awaiting the owner's check)
- Done: two-option menu, contact details box on the contact page (see CHANGELOG). Full test suite in the assistant's sandbox (PHP 8.3, SQLite). Checked in a headless browser at 320, 390 and 1440 px, and in Arabic at 390 px.
- Needs from the owner: merge into `sportfit-kw`, deploy to staging, and enter the phone, email, address and WhatsApp number in Admin > Settings.

## No mention of gym setup (2026-12-28, on branch `claude/project-thread-bsbba1`, awaiting the owner's check)
- Done: contact page intro reworded in English and Arabic (see CHANGELOG).
- Needs from the owner: merge into `sportfit-kw`, deploy to staging.

## Language button on phones (2026-12-28, on branch `claude/project-thread-3dgw28`, awaiting the owner's check)
- Done: language name instead of the globe in the phone header (see CHANGELOG). Full test suite on PHP 8.4 (SQLite): 408 passed, 1 skipped (a PostgreSQL-only check). Header checked in a headless browser from 320 to 1280 px, English and Arabic, guest and staff.
- Needs from the owner: merge into `sportfit-kw`, deploy to staging.

## Homepage selling points redesign (2026-12-28, merged into `sportfit-kw`)
- Done: see CHANGELOG. Full test suite on PHP 8.4 (SQLite); checked in a headless browser from 320 to 1440 px, English and Arabic.
- Needs from the owner: deploy to staging.

## Admin link in the desktop header (2026-12-28, merged into `sportfit-kw`)
- Done: "Admin" button for staff in the shop's desktop header (see CHANGELOG). Full test suite on PHP 8.4 (SQLite): 407 passed, 1 skipped (a PostgreSQL-only check). Header checked in a headless browser from phone to desktop widths, English and Arabic.
- Needs from the owner: deploy to staging.

## Success messages redesign (2026-12-28, on branch `claude/project-thread-5fkga4`, awaiting the owner's check)
- Done: no green message boxes left in admin or shop (see CHANGELOG). Full test suite run on PHP 8.4 (SQLite); pages checked in a headless browser on phone and desktop, English and Arabic.
- Needs from the owner: merge into `sportfit-kw`, deploy to staging.

## Staff accounts (2026-12-28, on branch `claude/project-thread-bd6vaq`, awaiting the owner's check)
- Done: Owner-only Staff page, emailed link or temporary password, access switch (see CHANGELOG). Full test suite on PHP 8.4 (SQLite): 404 passed, 1 skipped (a PostgreSQL-only check). Migration checked on PostgreSQL 16; pages checked in a headless browser on phone and desktop sizes. Real email delivery not tested.
- Needs from the owner: merge into `sportfit-kw`, `php artisan migrate` (adds one column), check in the browser. The emailed link needs the email provider.

## Client's launch changes (2026-12-27, merged into `sportfit-kw`, on staging since 2026-12-28)
- Done: quotes switch (off), free delivery amount, brands (admin, product form, import, shop filter and sort), skeleton loading. Full test suite on PHP 8.4: 393 passed, 1 skipped (a PostgreSQL-only check). Migration and rollback checked on PostgreSQL 17; pages checked in a headless browser on phone and desktop sizes, English and Arabic.
- 2026-12-28: homepage home gym panel hidden together with the commercial one (same quotes switch); not on staging until the next deploy.
- Needs from the business: the free delivery amount in KWD, the brand of each product, a review of the Arabic wording.

## First staging deploy (2026-12-26, online)
- Railway Trial, set up in the dashboard and deployed with `railway up` for `web`, `worker` and `scheduler` (the client's account has no access to the GitHub repository, so a push does not update staging). The health check first failed on IPv6; the fix in `docker/entrypoint.sh` works on staging.
- Emails are written to the log on staging (`MAIL_MAILER=log`): Railway blocks SMTP below the Pro plan.

## Combined for the first staging deploy (2026-12-24, approved by the owner; deploy planned for 2026-12-25)
- Login and account pages, guest or login choice at checkout, account security and saved addresses are combined and tested together. Not committed or pushed until the owner has run the tests and given an OK.
- Needs the owner: `docker compose exec app php artisan migrate` (adds two columns and an index to `addresses`, no reset), `docker compose exec app npm run build`, `docker compose restart worker`, `docker compose exec app php artisan test`.

## Guest or login choice at checkout (2026-12-24, approved by the owner)
- Done: choice page between cart and checkout for guests; login and register return to checkout or save the wishlist product (see CHANGELOG).
- Needs the owner: include in the staging deploy, `npm run build`, run the tests, check the two Arabic labels.

## Password and account security (2026-12-24, plan approved by the owner)
- Done: password rules, verification email with a reminder, bilingual queued account emails, reset fixes, other devices logged out after a password change, form limits per customer instead of per connection (see CHANGELOG).
- Needs the owner: include in the staging deploy, `npm run build`, restart the worker, run the tests, check the Arabic labels. Real delivery needs the email provider decision.

## Login and account pages redesign (2026-12-24)
- Done: one new look for login, register, password and verify email pages (see CHANGELOG). Login look approved; the other pages wait for the owner's OK on the previews.
- Needs the owner: include in the staging deploy, `npm run build`, run the tests, check the Arabic labels.

## Staging fixes (2026-12-23, approved by the owner; review before push)
- Done: bulk import files on a shared private R2 disk for Railway, openspout 5.16.2 and commonmark 2.11.1 (composer audit clean), email retry backoff, nginx headers on static files, deployment guide (seed step, private bucket, client's Railway account, SMTP block). Tests run in the assistant's sandbox (PHP 8.6, SQLite): 311 passed, 1 skipped; the other 20 need the GD extension (image upload tests) that the sandbox lacks, so the owner's run is the full check.
- Needs the owner: `composer install` (new package versions), run the full test suite, then try an Excel import.
- Needs before staging: a second R2 bucket with public access off and its name in the `AWS_PRIVATE_BUCKET` shared variable; the email provider decision (Railway blocks SMTP below the Pro plan); `php artisan db:seed --force` once after the first deploy.
- Still open (not approved yet): Content-Security-Policy. (Error pages, SEO basics and error alerts were approved on 2026-12-29, see above.)


## Security review fixes (2026-12-24, approved by the owner, before staging)
- Done: reset links always use `APP_URL`, forwarded headers trusted only from `TRUSTED_PROXIES`, npm packages updated. Full suite run in the assistant's sandbox (PHP 8.3 with Symfony 7.4, SQLite): 334 passed, 1 skipped. Vite build passes.
- Needs the owner: `docker compose exec app npm install`, `npm run build`, and the test suite. After the staging deploy, check that `APP_URL` is the address the site opens on.
- The "Verified Buyer" badge no longer trusts the email typed in the review form (fixed 2026-12-28, see above).

## Support button (2026-12-24, approved by the owner)
- Done: button and menu on shop pages, hidden on checkout, WhatsApp number in Settings. Full suite in the assistant's sandbox (PHP 8.3, SQLite), together with the login, guest checkout, account security and saved addresses changes: 377 passed, 1 skipped. Checked in a headless browser at 320, 390 and 1440 px, and in Arabic at 390 px.
- Needs the owner: `npm run build`, run the tests, enter the WhatsApp number and shop phone in Admin > Settings, check the four Arabic labels.

## Subcategories (2026-12-21, plan approved by the owner)
- Done: `categories.parent_id` (additive migration), admin categories tree and parent box, grouped product form and filter, import/export with "Main > Sub", dashboard revenue switch (main / sub / products), shop subcategory rows, nested Type filter, breadcrumbs, `CategoryTreeSeeder` with the owner's 16 subcategories, starter and demo products moved into them, stock photos for the subcategories and the 6 demo products. Tests written (see CHANGELOG); run in the assistant's sandbox (PHP 8.3, SQLite): 323 tests, 318 passed, 1 skipped, 4 failed, all 4 in the hero video tests (the copy had no `public/videos` files, and `test_hero_is_a_picture_while_video_is_switched_off` expects video off while `HERO_VIDEO` now defaults to on). Not checked in a browser; Vite build not run.
- Needs the owner: `docker compose exec app php artisan migrate`, then `php artisan db:seed` (or `--class=CategoryTreeSeeder` and `--class=StarterCatalogueSeeder`) to add the subcategories and move the starter products, `npm run build`, run the tests.
- Needs the business: Arabic names for the subcategories, their own photos if wanted (Admin > Categories), and photos for any products they added by hand.

## Admin product management and bulk import (2026-12-20)
- Done and tested in the assistant's sandbox (PHP 8.4, SQLite): product overview, status filters, quick and bulk visibility actions, restore, SEO fields; image previews, replace, drag reorder, alt text; CSV/Excel import with templates, mapping, preview, upsert by SKU, queued run, summary and error report; product export. 35 new tests; full suite 301 passed, 1 skipped; Vite build passes. Screens checked in a headless browser at 1280 px and 390 px.
- Needs the owner: `docker compose exec app composer install`, `php artisan migrate` (new tables only), `npm run build`, run the tests, then try an import with the Excel template. The queue worker and scheduler must be running (imports run on the worker; old imports are pruned daily).
- Not tested here: PostgreSQL (the import uses no Postgres-only SQL), drag and drop in a real touch browser, very large files on the Windows bind mount.
- Not built by decision: image import from file links, Arabic admin screens (admin stays English; Arabic product content is supported in forms, import and export).

## Starter products (2026-12-20)
- Done: `StarterCatalogueSeeder` adds 16 cardio and strength products with photos, demo prices, stock and descriptions. Run `docker compose exec app php artisan db:seed --class=StarterCatalogueSeeder` (adds only, no reset).
- Needs the business: real prices, stock, descriptions, specifications and Arabic text for these products before launch.

## Peak-hours readiness (2026-12-19, plan approved by the owner)
- Done and tested in the assistant's sandbox (PHP 8.4, PostgreSQL 17, Redis 8): indexes and duplicate-FK cleanup, Redis sessions/cache/queue, storefront cache with admin flush, php-fpm pool, k6 script (a short 5-shopper run passed with p95 47 ms on `php artisan serve`). Full suite passes on SQLite and PostgreSQL.
- Needs the owner: `docker compose build` and `up -d` (Redis, phpredis), switch `.env` to Redis, `php artisan migrate`, then the load test before and after. Local numbers on Windows bind mounts are a before/after comparison only; staging gives the real ones.
- Owner verified on 2026-12-20 on their machine: 262 tests pass; k6 evening test before/after: page p95 69.7 to 58.0 ms, median 49.2 to 37.0 ms, 0% failures (about 8,400 requests each). Local numbers; staging gives the real ones.
- Resolved 2026-12-20: add-to-cart and checkout limits count per shopper, not per IP (see CHANGELOG).

## Railway staging (2026-12-19)
- Written and tested locally: `.railway/railway.ts` (type-checked and evaluated for both environments), noindex setting with tests, deployment guide. Full test suite passes on SQLite and PostgreSQL.
- Not yet run on Railway: the first `railway config apply` and deploy is the test. Railway's Infrastructure as Code is beta; the dashboard is the fallback.
- Needs the owner: Railway account and project, CLI login, R2 bucket and token, Gmail app password, shared variables, first Owner account.

## Verification (2026-12-17)
- All 249 automated tests ran and passed on SQLite and on PostgreSQL 17, including the suites that had never been run (mobile, admin/account, security headers, dashboard and charts, variations on the New product form, category placeholders). `migrate:fresh --seed` is clean on PostgreSQL 17. Vite build passes.
- PHP packages updated to clear `composer audit` (lockfile only); tests re-run after the update and pass.
- Still manual: browser checks at phone/tablet/desktop sizes in English and Arabic, and the owner's own `migrate:fresh --seed` on the SportFit dev database.
- Dashboard business rules in DECISIONS.md still need the owner's approval.

## Done
- Project runs locally in Docker; migrations run clean on a fresh SportFit database.
- Renamed from Rasova; tax removed from code, migrations and schema.
- Product list (filter, search, sort, pagination), product page with variants, cart, login/register/profile (Laravel Breeze).
- Step 3 storefront (code written, awaiting local run): homepage + banner admin, guest/user cart with merge, product page picker, store layout. Needs `migrate:fresh --seed`.
- Production boot fixes (branch sportfit-prod-boot): written, NOT built or run. The boot blockers (secrets in image, healthcheck, scheduler, first Owner, migrations) now have code; the first staging deploy is the test. See docs/DEPLOYMENT.md. `CreateOwnerCommandTest` not run yet.
- Verified by tests (2026-12-13 run passed): variations can be entered on the New product form; temporary category pictures on the homepage (until real photos are uploaded). Since 2026-12-20 Cardio, Strength, Free Weights and Accessories show bundled Unsplash photos (credits in docs/IMAGE_CREDITS.md); tests not yet run.
- Step 2 admin panel (code written, awaiting local run and tests): categories, products, variation attributes, variations with SKU/price/stock, image upload with limit, low-stock/out-of-stock markers, English+Arabic fields, trigram search, demo seeder. Needs a local `migrate:fresh --seed` and `storage:link`.
- Step 1 foundation: KWD in fils with 3 decimals; COD default; roles and gates; /en and /ar with RTL and a language switch; admin area is English-only. Needs a local `migrate:fresh` (baseline migrations changed).

## Resolved since (Steps 4 to 6)
- Stock is reserved at checkout (COD immediately, online for 30 minutes) and deducted once on Shipped; COD orders start Confirmed; checkout, order admin, invoices, enquiries, reviews, idempotency keys and payment idempotency are built (see the step sections below).
- Still not built: real payment-gateway driver (no provider chosen), refunds (manual by decision), Arabic invoice. Redis queue/cache: built 2026-12-19.

## Build order (approved 2026-12-12)
1. Foundation: KWD and COD, roles, en/ar routes with RTL. DONE
2. Admin panel: products, variations, images (R2), categories, stock. CODE WRITTEN, pending local test run. Cloudflare R2 is wired later (switch PRODUCT_IMAGE_DISK).
3. Storefront: homepage, product pages, cart for guests and users. CODE WRITTEN, pending local test run.
4. Checkout: delivery areas and fees, stock reservation, COD, order statuses, emails.
5. Order handling in admin, reviews, enquiries, invoices.
6. Online payments once a gateway is chosen, with idempotency tests throughout.

## Step 4: Checkout (code written, awaiting first test run)
- Done: delivery areas + Owner screens, checkout, stock reservation/deduction, order statuses, order pages, tracking lookup, queued emails, Owner settings, Razorpay and shipping-rule removal, tests.
- Business must: verify the draft area list, set real delivery fees, review Arabic strings, replace footer placeholders.
- Next: Step 5 (admin order screens, reviews, enquiries, invoices); Step 6 (gateway, 30-minute holds, idempotency across payments/webhooks).

## Step 5: Orders admin, reviews, enquiries, invoices (code written, awaiting first test run)
- Done: admin order screens and status changes, customers, review submission + moderation + Verified Buyer + ratings, enquiries/callbacks inbox, printable invoices, shop-details settings, tests.
- Open: invoice layout/format (redesigned 2026-12-28) still to be confirmed with the business (wording, Arabic version); a real PDF download would need a PDF library; Arabic strings need business review.
- Next: Step 6 (online payments once a gateway is chosen, 30-minute stock holds, reconcile job, idempotency tests for payments and webhooks).

## Step 6: Online payments (code written, awaiting first test run)
- Done: gateway interface + fake driver, online checkout path (off until configured), 30-minute holds with expiry job, idempotent webhook/return/reconcile handling, staff alerts for late or mismatched payments, tests.
- Needs the business: choose a provider (MyFatoorah, Tap, KNET...), then add its driver, set `PAYMENT_GATEWAY` and the provider's keys, register the webhook URL `/webhooks/payments`, and test with the provider's sandbox before launch. The scheduler container must run in production (or a cron for `php artisan schedule:run`).
- Not built: refunds (manual, as decided); real provider driver.

## Frontend design (code complete, awaiting owner verification)
- Written: header, footer, brand tokens, homepage, product list page with filters/sort/show more, product card, wishlist, support pages (admin + storefront), quote form, category image upload, shared input validation, Arabic strings, accessibility basics.
- NOT verified by running: PHP tests could not be run in the assistant's environment. Only the Vite production build and structural checks (bracket/Blade balance, route names, JSON) were run.
- Needs `migrate:fresh --seed` (owner approval; SportFit dev DB only) because baseline migrations changed.
- Open / blocked on the business: support page text (policies are the owner's to write), real category images, Kuwait area list and fees, Arabic wording review, footer contact details (Owner Settings), invoice layout and Arabic invoice, payment gateway choice and driver, deployment plan (hosting, email provider, scheduler, Cloudflare R2).
- Known limits: no postal-code field (Kuwait addresses use area, block, street, building); product page layout and cart/order pages only received colours and fonts; guest heart uses a GET that adds to the wishlist (harmless, but a state-changing GET); the "Type" filter is the category list; public/build must be rebuilt (`npm run build`) after pulling these changes.

## Admin and account frontend (code written 2026-12-12, awaiting manual verification, not committed)
- Done: admin design system and layout, permission-aware sidebar, dashboard widgets, all admin modules restyled, row-action menus, pagination view, storefront account area (profile, orders, wishlist navigation, read-only delivery address), `AdminProfileUiTest`.
- Not built on purpose: revenue KPI (no agreed definition).
- Needs you: `docker compose exec app npm run build`, run the test suite, check at 375 / 768 / 1280 px in English and Arabic.
- Unused Breeze `layouts/app` and `layouts/navigation` remain in the repo; nothing renders them now.

## Saved addresses (built 2026-12-23, not committed)
- Done: "My addresses" account page, address cards and "Save this address" at checkout, additive migration, `SavedAddressTest`.
- Needs from the owner, before the staging deploy: `php artisan migrate` (no reset), `npm run build`, `php artisan test`, then review the Arabic wording.

## Mobile-first pass (code written 2026-12-12, awaiting manual verification, not committed)
- Done: responsive shell (header, menu, tab bar, safe areas), single hero video/image and its admin fields, filter bottom sheet, product sticky bar and gallery, cart and checkout bars, admin drawer and card tables, Arabic logical-direction audit, `MobileResponsiveTest`.
- Needs from the owner: rebuild the app image (upload limits), `npm run build`, `migrate:fresh --seed` (new hero video columns; needs the owner's go-ahead on the SportFit dev database), run `php artisan test`, then the manual checklist given with the pass report.
- Not verified by a machine: real layout at 360/390/430/768/1024/desktop, video playback on iOS Safari and Android Chrome, RTL appearance, safe areas on a notched phone. No PHP was available when this was written, so PHP and tests have not been run.
- Known limits: product list filters on phones need JavaScript; hero videos should be short, silent and compressed (no server-side transcoding); admin invoices, order detail and product edit forms were checked for overflow only by reading the markup.
- Hero video (2026-12-20): built-in stock clip in `public/videos/` plays when the banner has no picture or video of its own, no play/pause button (owner's choice); video on by default. Needs from the owner: `npm run build`, restart nginx, `php artisan test --filter=HeroStockVideoTest`, then check the homepage on a phone and desktop (clip plays, loops smoothly, Arabic layout).

## Admin dashboard (2026-12-13, not committed)
- Simplified 2026-12-28 (owner request): To do, Sales, Best sellers, Sales by category, Latest orders. This replaces the layout described below; `CustomerReport`, `ActivityFeed`, `InventoryReport::unsold`, `SalesReport::statusMix` and the chart groupings are kept but no longer shown. Awaiting the owner's review.
- Implemented: KPI cards, comparisons, action centre, inventory and customer insights, recent activity, and charts (revenue and orders line charts with day/week/month grouping, order-status donut, revenue by category, top sellers) with loading, empty and error states.
- Automated tests: `DashboardTest` last run (before the chart work): 3 of 19 failed, all three since fixed in code and not yet re-run. Chart tests are written, not yet run.
- Manual verification pending: look at the dashboard on a phone and desktop for every period and grouping; Postgres weekly/monthly grouping (tests run on SQLite).
- Needs owner approval: the dashboard business rules in DECISIONS.md ("Dashboard").
- Not implemented: inventory valuation (no cost price), refunds, audit trail writer.
