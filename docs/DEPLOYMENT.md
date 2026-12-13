# Deployment (written 2026-12-13, NOT yet run end to end)

Status: the files below are written and reviewed by reading only. No image has been built from them and no staging deploy has been done (no Docker or PHP in the assistant's sandbox). Treat the first staging deploy as the test.

## One image, three roles
`Dockerfile.prod` builds one image. What it runs depends on the start command:

| Role | Start command | Notes |
|---|---|---|
| web | default (`web`) | nginx + php-fpm under supervisor, listens on `$PORT` (default 80), health check `/up`. Set `RUN_MIGRATIONS=true` here only. |
| worker | `/entrypoint.sh php artisan queue:work --sleep=3 --tries=3 --max-time=3600` | sends the queued emails |
| scheduler | `/entrypoint.sh php artisan schedule:work` | expires unpaid online-order stock holds (every minute) and reconciles pending payments (every 5 minutes) |

The entrypoint caches config, views and routes at start (route caching falls back to uncached with a warning), runs the command as `www-data`, and migrates only when `RUN_MIGRATIONS=true`.

## Railway
1. Create three services from this repo, all built with `Dockerfile.prod` (`railway.toml` already says so). Add the PostgreSQL plugin and map its variables to `DB_*` (see the comments removed from the old file: `DB_CONNECTION=pgsql`, `DB_HOST=${{PGHOST}}`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
2. **web**: keep the default start. Variables: everything below plus `RUN_MIGRATIONS=true`.
3. **worker** and **scheduler**: set the start commands from the table above in each service's Settings. Same variables as web, but no `RUN_MIGRATIONS`.
4. Variables (all services): `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` (generate once, keep it), `APP_URL`, `LOG_CHANNEL=stderr`, `DB_*`, `SESSION_DRIVER=database`, `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, mail settings, `PRODUCT_IMAGE_DISK`, and leave `PAYMENT_GATEWAY` empty until a provider is wired. `.env.example` lists the names.
5. First Owner (once, from a shell in the web service): `php artisan sportfit:create-owner you@yourdomain.com`. It asks for the password (12+ characters) and refuses to run if an Owner already exists. The local seed account (`owner@sportfit.test`) is never created outside `APP_ENV=local`.

## VPS
`docker compose -f docker-compose.prod.yml up -d --build` runs web, worker, scheduler and PostgreSQL. The worker and scheduler wait for the web container to be healthy, which is after it has migrated. Create the first Owner with `... exec web php artisan sportfit:create-owner you@example.com`.

## Before the first real order
- **Uploaded images:** the container disk is wiped on every deploy. On a VPS the compose file keeps them in an `uploads` volume. On Railway, either attach a volume at `/var/www/storage/app/public` or (preferred) configure Cloudflare R2 and set `PRODUCT_IMAGE_DISK=r2`. Hero videos use the same disk.
- A real mail provider (the default is `MAIL_MAILER=log`, which sends nothing).
- A database backup schedule and one restore test.
- The remaining business content listed in `RELEASE_CANDIDATE.md`.

## What to check on the first staging deploy
1. The image builds. 2. `/up` returns 200 and the Railway health check goes green. 3. The home page loads at `/en` and `/ar` with CSS (the `/build/` files). 4. `sportfit:create-owner` works and you can sign in at `/admin`. 5. The worker log shows jobs being processed after a COD test order, and the confirmation email arrives. 6. The scheduler log shows `payments:expire-holds` running every minute. 7. Upload a product image, redeploy, and confirm the image is still there.
