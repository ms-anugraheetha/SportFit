# Release-candidate status (2026-12-12)

This is NOT production-ready. It is a release candidate waiting for the owner's manual QA.

## Status matrix
Legend: IMPL = implemented, AUTO = automated tests actually ran and passed, MAN = manual verification pending, BLOCKED, NONE = not implemented.

| Area | IMPL | AUTO | MAN | Notes |
|---|---|---|---|---|
| Catalogue admin, variants, images | yes | passed 2026-12-12 (190/191 run; the one failure was fixed afterwards) | pending | |
| Storefront, cart, wishlist, reviews, enquiries | yes | same run | pending | |
| Checkout, COD, stock reservation, order admin, invoices | yes | same run | pending | |
| Online payment layer (fake driver) | yes | same run | pending | No real gateway: BLOCKED on provider choice |
| Mobile-first pass, hero image/video | yes | `MobileResponsiveTest` written, NOT run | pending | |
| Admin and account frontend | yes | `AdminProfileUiTest` written, NOT run | pending | |
| Security headers, new throttles, banner URL fix | yes | `SecurityHeadersTest` written, NOT run | pending | |
| Saved addresses | yes | `SavedAddressTest` passed 2026-12-23 (sandbox) | pending | Included in the first staging deploy |
| Real gateway driver, refunds via gateway | NONE | n/a | n/a | Needs provider |
| Redis queue/cache, storefront cache, indexes, php-fpm pool | yes | passed 2026-12-19 (sandbox) | pending | Load test on staging still to run |
| Content-Security-Policy | yes | `ContentSecurityPolicyTest` passed 2026-12-29 (sandbox) | pending | Add the payment provider's addresses when it is connected |

Why "NOT run": the assistant's sandbox has no PHP or Docker. Only the Vite build, JSON validity, Blade directive and div balance, and `npm audit` were run by machine.

## Hardening added in this checkpoint
- `SecurityHeaders` middleware: nosniff, frame, referrer, permissions policy; HSTS in production over HTTPS; `no-store` on order, account, profile and admin pages.
- Session cookie `secure` defaults to true when `APP_ENV=production`.
- Throttles on register, forgot/reset password and add-to-cart (login already limited by Breeze).
- Banner `button_url` no longer accepts protocol-relative `//host` links.

## Security findings (open)
- `npm audit`: 0 vulnerabilities in production dependencies; 6 in dev tooling (vite, nanoid, postcss-selector-parser, shell-quote, source-map-js, launch-editor), all fixable by `npm audit fix`. They affect the dev server and build only, not the running site. Not applied here because the lockfile change needs a build check on your side.
- `composer audit`: clean as of 2026-12-17 after the package update (it had 90+ advisories before).
- Wishlist `save` is a state-changing GET (CSRF-able, low impact: adds one product to the visitor's own wishlist).
- Checkout idempotency keys are client-supplied UUIDs; an attacker would need another person's key to read their order page. Low risk.
- Webhook endpoint has no CSRF by design and relies on the HMAC signature (`hash_equals`); the fake gateway is refused in production.
- Seeded Owner `owner@sportfit.test` / `password` is local only: make sure it is never seeded in production.

## Performance notes
- Search uses PostgreSQL trigram indexes; storefront lookups indexed (2026-12-19). Redis holds sessions, cache and queue. k6 load test in `loadtest/`; not yet run on staging.
- Query counts (N+1) were not measured with a profiler; the product-card wishlist lookup is scoped once per request.

## Deployment blockers
(Update 2026-12-13: the boot path was rewritten on branch sportfit-prod-boot: single web image, scheduler service, first-Owner command, migrations once per deploy, healthcheck fixed. Written but not built or run; see docs/DEPLOYMENT.md.)

1. Payment provider chosen, driver written, sandbox-tested; webhook URL registered.
2. Hosting decided; scheduler (`schedule:run`) and queue worker running; production `.env` set (APP_DEBUG=false, APP_KEY, DB, mail provider, R2 keys, `PRODUCT_IMAGE_DISK`).
3. Business content: Kuwait area fees, support pages, footer contact details, invoice layout, Arabic review, real photos.
4. Owner approval for `migrate:fresh --seed` on the dev DB (hero video columns), and a production migration plan with backups.
5. Manual QA, then a restore test of a database backup.

## Exact local verification
1. `docker compose build app && docker compose up -d`
2. `docker compose exec app composer audit`
3. `docker compose exec app php artisan migrate:fresh --seed` (SportFit dev DB only; you confirm)
4. `docker compose exec app npm run build`, then Ctrl+F5.
5. `docker compose exec app php artisan test` and send me any failures.
6. Walk the manual checklists from the mobile-first and admin/account reports (375, 768, 1280 px; English and Arabic).
