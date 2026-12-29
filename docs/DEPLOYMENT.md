# Deployment (written 2026-12-13, Railway section rewritten 2026-12-19; NOT yet run end to end)

Status: the files below are written and reviewed by reading only. No image has been built from them and no staging deploy has been done (no Docker or PHP in the assistant's sandbox). Treat the first staging deploy as the test.

## One image, three roles
`Dockerfile.prod` builds one image. What it runs depends on the start command:

| Role | Start command | Notes |
|---|---|---|
| web | default (`web`) | nginx + php-fpm under supervisor, listens on `$PORT` (default 80), health check `/up`. Set `RUN_MIGRATIONS=true` here only. |
| worker | `/entrypoint.sh php artisan queue:work --sleep=3 --tries=3 --backoff=10,60,300 --max-time=3600` | sends the queued emails |
| scheduler | `/entrypoint.sh php artisan schedule:work` | expires unpaid online-order stock holds (every minute) and reconciles pending payments (every 5 minutes) |

The entrypoint caches config, views and routes at start (route caching falls back to uncached with a warning), runs the command as `www-data`, and migrates only when `RUN_MIGRATIONS=true`.

## Railway (staging first, then production)
Railway is configured as code in `.railway/railway.ts` (Railway Infrastructure as Code, TypeScript). The old `railway.toml` was removed on 2026-12-19: Railway deprecated it, new services do not read it, and existing ones stop reading it on 2027-01-01. A shared file would also have put the `/up` health check on the worker and scheduler, which serve no HTTP.

What the file defines, for both the `staging` and `production` environments, in EU West (Amsterdam):
- `postgres`: Railway PostgreSQL with daily and weekly backups.
- `redis`: Railway Redis for sessions, cache and the queue (`REDIS_URL`). Disposable: orders and stock live in Postgres.
- `web`: `Dockerfile.prod` from branch `sportfit-kw`, default start (nginx + php-fpm on `$PORT`), health check `/up`, pre-deploy `php artisan migrate --force` (runs once per deploy; a failure stops the deploy before traffic moves).
- `worker` and `scheduler`: the same image with the start commands from the table above, no health check.
- Variables: `APP_ENV=production` in both environments, `DB_URL` from Postgres, Redis for session/queue/cache, `PHP_FPM_MAX_CHILDREN` on web (10 staging, 20 production; ~40-60 MB per worker), Gmail SMTP, `PRODUCT_IMAGE_DISK=r2`, empty `PAYMENT_GATEWAY`, and `SEARCH_INDEXING=false` on staging (every response gets `X-Robots-Tag: noindex, nofollow`). `RUN_MIGRATIONS` is not used on Railway.

Secrets are never in the file. Set these once per environment as **shared variables** in the Railway dashboard (Project settings > Shared variables) before the first apply:
`APP_KEY` (from `php artisan key:generate --show`; keep it), `MAIL_USERNAME`, `MAIL_PASSWORD` (Gmail app password), `MAIL_FROM_ADDRESS`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT` (`https://<account-id>.r2.cloudflarestorage.com`), `AWS_URL` (the bucket's public URL). `AWS_PRIVATE_BUCKET`: a second R2 bucket with public access off, for product import files (the web service saves the upload and the worker, a separate container, reads it; `IMPORT_DISK=r2-private` is set in the file). The R2 token must be allowed to read and write both buckets.

Steps:
0. **Whose Railway account:** the site runs in the client's Railway account, not the one linked to the developer's GitHub. In that account, connect GitHub (Account settings > GitHub) with access to the SportFit repository so Railway can build branch `sportfit-kw` and redeploy on push. If that is not possible, `railway up` from the repo folder uploads the code instead (no automatic redeploys).
1. Install the Railway CLI (5.42.1 or newer) and run `railway login`. Create an empty project named SportFit with a `staging` environment, connect GitHub so Railway can read the repo, and run `railway link` in the repo folder.
2. Add the shared variables above in the staging environment.
3. `cd .railway && npm install && npm run check` (type-checks the file), then from the repo folder: `railway config plan` and, if it shows the four resources, `railway config apply`.
4. On the web service, generate a public Railway domain (Settings > Networking). `APP_URL` follows it automatically. After adding your own domain, check that `APP_URL` shows it: in production every link and redirect is built from `APP_URL`.
5. Starting data, once, from a shell in the web service: `php artisan db:seed --force`. It creates the Kuwait delivery areas (fees start at 0.000; the business sets them), the support pages as hidden drafts, and the category tree with stock photos. It skips anything that already exists, and the local Owner account and demo products are never created outside `APP_ENV=local`. Run it once: a later re-run brings back any seeded area, page or category the owner has deleted since. Without it, checkout has no delivery areas.
6. First Owner, once, from a shell in the web service: `php artisan sportfit:create-owner you@yourdomain.com`. It asks for the password (12+ characters) and refuses if an Owner already exists. The local seed account (`owner@sportfit.test`) is never created outside `APP_ENV=local`.

Railway's Infrastructure as Code is marked beta. If `railway config plan` rejects the file, the fallback is the dashboard: the same services, commands, health check (web only) and variables as above.

## Second login step for staff
Always on when `APP_ENV=production` (staging and live). Everyone sets it up at their first login after the deploy, so log in soon after deploying: until an account is connected to a phone, its password alone is enough to connect one.

- Keep `APP_KEY` the same. If it changes, the saved keys cannot be read and staff must connect their app again.
- The only Owner lost the phone and the backup codes: in a shell on the web service run `php artisan sportfit:reset-two-factor owner@example.com`, then log in and connect the new phone.
- Before handing the site over, the new Owner needs their own staff account with their own phone. Do not share one login.

## Browser rule (Content-Security-Policy)
On by default. The browser refuses scripts, photos, fonts and form targets that are not on the list in `App\Support\ContentSecurityPolicy`.

- Photo storage is taken from `AWS_URL`, so changing the image address needs no code.
- **Connecting a payment provider:** while `PAYMENT_GATEWAY` is set and `PAYMENT_PAGE_HOSTS` is empty, checkout may continue to any https page, so it works at once. Then set `PAYMENT_PAGE_HOSTS` to the provider's page addresses (space separated) and test a payment. Some banks add a step on their own address; if a payment stops there, clear the variable again. A provider whose form sits inside our page also needs its script and frame addresses added in the code.
- Analytics, chat or map scripts need the same.
- If something is blocked by mistake, the browser console names it. `CSP_ENABLED=false` on the web service, then a redeploy, switches the rule off until it is fixed.

## Error alerts (Sentry)
Off until the key is set. The person who will fix problems should own the account: the free plan has one user, and alerts go to that user's email.

1. Create a free account at sentry.io and a project of type **Laravel**. Choose the EU data region if it is offered, and skip Sentry's own install steps: the code is already in place.
2. Copy the key (Project settings > Client Keys > DSN).
3. In Railway, add `SENTRY_LARAVEL_DSN` (the key) and `SENTRY_ENVIRONMENT` (`staging` or `live`) to `web`, `worker` and `scheduler`, then redeploy all three.
4. Test: in a shell on the web service run `php artisan sentry:test`. An email should arrive within a few minutes.
5. Background work: the "background-work" monitor appears in Sentry under Crons within 5 minutes. It alerts after two missed signals, about 15 minutes. The free plan has one such monitor; signals from staging and live appear as two environments of it.
6. Site down: in Sentry, add an uptime monitor for `https://<live address>/en`. The free plan has one, so use it for the live site.

What is sent: the error, the place in the code, the page address and the database statement. Never forms, cookies, headers, IP addresses or database values (`config/sentry.php`, `App\Support\ErrorReport`). The same error is sent at most 20 times an hour, so an outage cannot use up the month's free alerts.

## Backups
Three layers for the live site. The first two live inside Railway and can disappear with the project; the third is outside it.

1. **Point-in-time recovery** (Railway: Postgres > Backups > Enable PITR): back to any moment in about the last 4 weeks. Covers only the time after it is enabled.
2. **Daily, weekly and monthly backups** (same tab). A database created before the Pro plan needs these switched on by hand.
3. **Nightly copy in Cloudflare R2** (`sportfit:backup-database`, run by the scheduler at 4 AM Kuwait time, retried at 5 and 6 AM, newest 30 kept).

Set up the nightly copy:
1. In Cloudflare R2, create a bucket such as `sportfit-backups`. Keep public access off: the files hold customer details. Use a separate bucket for each environment.
2. The R2 token the site already uses must be allowed to read and write this bucket too.
3. On `scheduler` only, set `BACKUP_DISK=r2-backups` and `AWS_BACKUP_BUCKET=<bucket name>`, then redeploy it.
4. In a shell on `scheduler`, run `php artisan sportfit:backup-database`. It should say `Stored database/sportfit-<date>.dump`, and the file should appear in the bucket.
5. Failures go to Sentry, so set up the error alerts too. Sentry emails about a new problem, not about every repeat, so mark it resolved once fixed.

Restore a nightly copy (always into a new, empty database, never over the running one):
1. Download the file from the bucket in the Cloudflare dashboard.
2. Add a new Postgres service in Railway and copy its `DATABASE_PUBLIC_URL`. Never post it anywhere: it contains the password.
3. On a computer with Docker, in the folder with the file:
   `docker run --rm -v "${PWD}:/backup" postgres:19 pg_restore --no-owner --no-acl --exit-on-error -d "<DATABASE_PUBLIC_URL>" /backup/sportfit-<date>.dump`
4. Point `DB_URL` on `web`, `worker` and `scheduler` at the new database and redeploy. Check products and recent orders before deleting anything. Orders placed after the copy was made are not in it.

Product photos are not in these copies; they are only in the R2 images bucket.

## Load test
Run `loadtest/evening.js` against staging before launch and after big changes (command at the top of the file). Never against production.

## VPS
`docker compose -f docker-compose.prod.yml up -d --build` runs web, worker, scheduler and PostgreSQL. The worker and scheduler wait for the web container to be healthy, which is after it has migrated. Create the first Owner with `... exec web php artisan sportfit:create-owner you@example.com`.

`APP_URL` must be the exact address customers use (`https://yourdomain.com`): in production every link and redirect is built from it. Leave `TRUSTED_PROXIES` empty when visitors reach the server directly. If a proxy such as Cloudflare or Caddy sits in front, set it to that proxy's IP address, never `*`. An older `.env` copied from the template still says `*`; clear it.

## Before the first real order
- **Uploaded images:** the container disk is wiped on every deploy. On a VPS the compose file keeps them in an `uploads` volume. On Railway, Cloudflare R2 is configured (`PRODUCT_IMAGE_DISK=r2` in `.railway/railway.ts`). Hero videos use the same disk.
- **Email: Gmail with Railway Pro (decided 2026-12-28).** Railway blocks SMTP below the Pro plan. To switch email on: upgrade the Railway workspace to Pro; turn on 2-Step Verification for the Gmail account and create an app password; set the variables below on `web`, `worker` and `scheduler`; then redeploy all three (Railway opens SMTP only after a redeploy).
  - `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`, `MAIL_USERNAME` (the full Gmail address), `MAIL_PASSWORD` (the app password), `MAIL_FROM_ADDRESS` (the same address), `MAIL_FROM_NAME=SportFit`. The app default `MAIL_MAILER=log` sends nothing.
  - Test with a password reset and a cash on delivery order. Failed emails are listed by `php artisan queue:failed`.
  - Daily limit: 500 emails for a personal Gmail, 2,000 for Google Workspace (500 during its trial). A cash on delivery order sends about 5, so roughly 100 or 400 orders a day. Over the limit, Gmail can refuse to send for up to 24 hours, and queued emails fail after 3 tries.
- Backups switched on and one restore practised (see "Backups").
- The remaining business content listed in `RELEASE_CANDIDATE.md`.

## What to check on the first staging deploy
1. The image builds. 2. `/up` returns 200 and the Railway health check goes green. 3. The home page loads at `/en` and `/ar` with CSS (the `/build/` files); staging responses carry `X-Robots-Tag: noindex, nofollow`. 4. `sportfit:create-owner` works and you can sign in at `/admin`. 5. The worker log shows jobs being processed after a COD test order, and the confirmation email arrives. 6. The scheduler log shows `payments:expire-holds` running every minute. 7. Upload a product image, redeploy, and confirm the image is still there.
