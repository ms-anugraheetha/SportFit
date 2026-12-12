# Implementation status (2026-12-12)

## Done
- Project runs locally in Docker; migrations run clean on a fresh SportFit database.
- Renamed from Rasova; tax removed from code, migrations and schema.
- Product list (filter, search, sort, pagination), product page with variants, cart, login/register/profile (Laravel Breeze).
- Step 3 storefront (code written, awaiting local run): homepage + banner admin, guest/user cart with merge, product page picker, store layout. Needs `migrate:fresh --seed`.
- Step 2 admin panel (code written, awaiting local run and tests): categories, products, variation attributes, variations with SKU/price/stock, image upload with limit, low-stock/out-of-stock markers, English+Arabic fields, trigram search, demo seeder. Needs a local `migrate:fresh --seed` and `storage:link`.
- Step 1 foundation: KWD in fils with 3 decimals; COD default; roles and gates; /en and /ar with RTL and a language switch; admin area is English-only. Needs a local `migrate:fresh` (baseline migrations changed).

## Conflicts with decisions (still to fix)
- Stock is checked, not reserved, at checkout, and is deducted on payment webhook (decision: reserve at checkout, deduct on Shipped).
- Checkout itself is not built; cart no longer requires login (Step 3).
- Order status default is 'pending' (decision: status list in DECISIONS.md).

## Not built
- Order admin screens; remaining Arabic translations (business to review the Arabic UI strings); invoices; enquiries; review moderation and Verified Buyer; idempotency keys and tests; storefront homepage; Redis queue/cache.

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
- Open: invoice layout/format still to be confirmed with the business (logo, wording, Arabic version); a real PDF download would need a PDF library; Arabic strings need business review.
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
- Known limits: no postal-code field (Kuwait addresses use area, block, street, building); brands strip excluded by decision; product page layout and cart/order pages only received colours and fonts; guest heart uses a GET that adds to the wishlist (harmless, but a state-changing GET); the "Type" filter is the category list; public/build must be rebuilt (`npm run build`) after pulling these changes.
