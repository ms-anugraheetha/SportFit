# Architecture

- Laravel 13 (PHP 8.4 in Docker), Blade views, Tailwind via Vite, PostgreSQL 17.
- Docker services: app (php-fpm), nginx (port 8000), worker (queue:work), postgres (port 5432). Containers are named sportfit_*.
- Money: integer fils (1 KWD = 1,000). App\Support\Money formats and converts; settings live in config/sportfit.php.
- Languages: storefront routes sit under /{locale} (en|ar). App\Http\Middleware\SetLocale sets the language, fills {locale} in generated URLs and remembers the choice in the session. Admin and webhook routes have no prefix and use English.
- Roles: users.role (App\Enums\Role). Gates in AppServiceProvider; `role:` route middleware for the /admin area.
- Services: CheckoutService (builds a pending order from the cart), PaymentWebhookService (payment confirmation).
- Product images go to Cloudflare R2 (S3-compatible, league/flysystem-aws-s3-v3).

Target modules (see IMPLEMENTATION_STATUS.md): catalogue, cart/checkout, orders, delivery areas, admin panel, notifications, reviews, enquiries, payments.
