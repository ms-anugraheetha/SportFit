# Implementation status (2026-12-12)

## Done
- Project runs locally in Docker; migrations run clean on a fresh SportFit database.
- Renamed from Rasova; tax removed from code, migrations and schema.
- Product list (filter, search, sort, pagination), product page with variants, cart, login/register/profile (Laravel Breeze).
- Step 1 foundation: KWD in fils with 3 decimals; COD default; roles and gates; /en and /ar with RTL and a language switch; admin area is English-only. Needs a local `migrate:fresh` (baseline migrations changed).

## Conflicts with decisions (still to fix)
- Stock is checked, not reserved, at checkout, and is deducted on payment webhook (decision: reserve at checkout, deduct on Shipped).
- Razorpay webhook and stub still present (decision: gateway later).
- Cart requires login (decision: guest checkout allowed).
- Order status default is 'pending' (decision: status list in DECISIONS.md).
- Rasova pickle sample products remain in RealProductSeeder and RelationshipTestSeeder.

## Not built
- Checkout page and route; admin screens; remaining Arabic translations (business to review the Arabic UI strings); admin-managed variation attributes; image limit; delivery areas and fees; order emails and staff notifications; invoices; enquiries; review moderation and Verified Buyer; idempotency keys and tests; storefront homepage; Redis queue/cache.

## Build order (approved 2026-12-12)
1. Foundation: KWD and COD, roles, en/ar routes with RTL. DONE
2. Admin panel: products, variations, images (R2), categories, stock.
3. Storefront: homepage, product pages, cart for guests and users.
4. Checkout: delivery areas and fees, stock reservation, COD, order statuses, emails.
5. Order handling in admin, reviews, enquiries, invoices.
6. Online payments once a gateway is chosen, with idempotency tests throughout.
