# Changelog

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
