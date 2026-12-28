#!/bin/sh
# Container start.
#   web                      nginx + php-fpm (what customers hit)
#   anything else            run as given, e.g. "php artisan queue:work" or "php artisan schedule:work"
# RUN_MIGRATIONS=true runs "migrate --force" once at start; set it on the web service ONLY.
set -e
cd /var/www

# Run PHP as www-data when started as root, so logs and caches are not root-owned.
if [ "$(id -u)" = "0" ]; then AS="su-exec www-data"; else AS=""; fi

$AS php artisan config:cache
$AS php artisan view:cache
# Route caching is an optimisation; if it ever fails, start uncached rather than not at all.
$AS php artisan route:cache || echo "WARNING: route:cache failed; continuing without the route cache"

if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    $AS php artisan migrate --force
fi

if [ "$1" = "web" ]; then
    export PORT="${PORT:-80}"
    # php-fpm worker pool (docker/php/fpm-pool.conf). Set PHP_FPM_MAX_CHILDREN to fit the container's memory.
    export PHP_FPM_MAX_CHILDREN="${PHP_FPM_MAX_CHILDREN:-20}"
    MAX_SPARE=$(( PHP_FPM_MAX_CHILDREN / 2 )); [ "$MAX_SPARE" -lt 1 ] && MAX_SPARE=1
    MIN_SPARE=$(( MAX_SPARE / 2 )); [ "$MIN_SPARE" -lt 1 ] && MIN_SPARE=1
    export PHP_FPM_MAX_SPARE="$MAX_SPARE" PHP_FPM_MIN_SPARE="$MIN_SPARE" PHP_FPM_START_SERVERS="$MIN_SPARE"
    # Railway's health check reaches the container over IPv6. nginx refuses to start if told to
    # listen on IPv6 where the host has none, so add that line only when IPv6 is available.
    if [ -e /proc/net/if_inet6 ]; then LISTEN_IPV6="listen [::]:${PORT};"; else LISTEN_IPV6=""; fi
    export LISTEN_IPV6
    envsubst '${PORT} ${LISTEN_IPV6}' < /etc/nginx/web.conf.template > /etc/nginx/http.d/default.conf
    exec supervisord -c /etc/supervisord.conf
fi

exec $AS "$@"
