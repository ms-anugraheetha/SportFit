// Railway Infrastructure as Code for SportFit (replaces the deprecated railway.toml).
// Preview with `railway config plan`, apply with `railway config apply`, from the repo folder.
// Full steps: docs/DEPLOYMENT.md.
//
// One image (Dockerfile.prod) runs three services: web (nginx + php-fpm), worker (queue) and scheduler,
// with Railway PostgreSQL (data) and Redis (sessions, cache, queue).
// Secrets are NOT in this file. They are Railway *shared variables* you type into each environment once:
//   APP_KEY            output of `php artisan key:generate --show` (keep it; changing it logs everyone out)
//   MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS   (Gmail address + app password on staging)
//   AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY, AWS_BUCKET, AWS_ENDPOINT, AWS_URL     (Cloudflare R2)
//   SENTRY_LARAVEL_DSN  the key from Sentry, for error alerts
//   AWS_BACKUP_BUCKET   live site only: a third R2 bucket, public access OFF, for the nightly database copy
//   AWS_PRIVATE_BUCKET  a second R2 bucket with public access OFF, for product import files
import { defineRailway, github, postgres, project, redis, service } from "railway/iac";

// EU West (Amsterdam): the closest Railway region to Kuwait.
const REGION = "europe-west4-drams3a";
const REPO = "ms-anugraheetha/SportFit";

export default defineRailway((ctx) => {
  const production = ctx.isEnvironment("production");
  const branch = "sportfit-kw";

  const db = postgres("postgres", {
    region: REGION,
    volume: { backupSchedules: ["DAILY", "WEEKLY"] },
  });

  // Sessions, cache and the queue. Disposable data: orders and stock live in Postgres.
  const cache = redis("redis", { region: REGION });

  // Variables every app service needs. APP_URL is set per service below.
  const shared = {
    APP_NAME: "SportFit",
    APP_ENV: "production",          // staging behaves exactly like the live site
    APP_DEBUG: "false",
    APP_KEY: ctx.shared.APP_KEY,
    TRUSTED_PROXIES: "*",           // only Railway's edge can reach the app, and it replaces these headers
    LOG_CHANNEL: "stderr",
    LOG_LEVEL: production ? "warning" : "info",

    DB_CONNECTION: "pgsql",
    DB_URL: db.env.DATABASE_URL,

    SESSION_DRIVER: "redis",
    QUEUE_CONNECTION: "redis",
    CACHE_STORE: "redis",
    REDIS_CLIENT: "phpredis",
    REDIS_URL: cache.env.REDIS_URL,

    MAIL_MAILER: "smtp",
    MAIL_HOST: "smtp.gmail.com",
    MAIL_PORT: "587",
    MAIL_USERNAME: ctx.shared.MAIL_USERNAME,
    MAIL_PASSWORD: ctx.shared.MAIL_PASSWORD,
    MAIL_FROM_ADDRESS: ctx.shared.MAIL_FROM_ADDRESS,
    MAIL_FROM_NAME: "SportFit",

    PRODUCT_IMAGE_DISK: "r2",
    AWS_ACCESS_KEY_ID: ctx.shared.AWS_ACCESS_KEY_ID,
    AWS_SECRET_ACCESS_KEY: ctx.shared.AWS_SECRET_ACCESS_KEY,
    AWS_DEFAULT_REGION: "auto",
    AWS_BUCKET: ctx.shared.AWS_BUCKET,
    AWS_ENDPOINT: ctx.shared.AWS_ENDPOINT,
    AWS_URL: ctx.shared.AWS_URL,
    AWS_USE_PATH_STYLE_ENDPOINT: "true",
    // Product import files: the web service saves the upload and the separate worker reads it, so both need R2.
    IMPORT_DISK: "r2-private",
    AWS_PRIVATE_BUCKET: ctx.shared.AWS_PRIVATE_BUCKET,

    // Error alerts. The same key for both sites; the name tells them apart.
    SENTRY_LARAVEL_DSN: ctx.shared.SENTRY_LARAVEL_DSN,
    SENTRY_ENVIRONMENT: production ? "live" : "staging",

    PAYMENT_GATEWAY: "",            // cash on delivery only until a provider is chosen
    SEARCH_INDEXING: production ? "true" : "false",
  };

  const source = github(REPO, { branch });
  const build = { builder: "DOCKERFILE" as const, dockerfilePath: "Dockerfile.prod" };
  const regions = { [REGION]: 1 };

  const web = service("web", {
    source,
    build,
    // The image's default command starts nginx + php-fpm on $PORT.
    // Migrations run once per deploy, before traffic moves; a failure stops the deploy.
    preDeploy: "/entrypoint.sh php artisan migrate --force",
    healthcheck: "/up",
    healthcheckTimeout: 60,
    regions,
    env: {
      ...shared,
      APP_URL: "https://${{RAILWAY_PUBLIC_DOMAIN}}",
      // PHP workers serving requests at once; ~40-60 MB each, so size it to the service's memory.
      PHP_FPM_MAX_CHILDREN: production ? "20" : "10",
    },
  });

  // Emails are built by the worker, so their links must point at the web service's address.
  const appUrl = `https://${web.env.RAILWAY_PUBLIC_DOMAIN}`;

  const worker = service("worker", {
    source,
    build,
    start: "/entrypoint.sh php artisan queue:work --sleep=3 --tries=3 --backoff=10,60,300 --max-time=3600",
    regions,
    env: { ...shared, APP_URL: appUrl },
  });

  // Expires unpaid online-order stock holds (every minute), reconciles payments (every 5 minutes), nightly backup.
  const scheduler = service("scheduler", {
    source,
    build,
    start: "/entrypoint.sh php artisan schedule:work",
    regions,
    env: {
      ...shared,
      APP_URL: appUrl,
      // Nightly database copy to a private R2 bucket, live site only.
      ...(production ? { BACKUP_DISK: "r2-backups", AWS_BACKUP_BUCKET: ctx.shared.AWS_BACKUP_BUCKET } : {}),
    },
  });

  return project("SportFit", {
    environments: ["staging", "production"],
    resources: [db, cache, web, worker, scheduler],
  });
});
