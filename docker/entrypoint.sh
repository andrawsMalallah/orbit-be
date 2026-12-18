#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

echo "Caching config..."
php artisan config:cache

echo "Caching routes..."
php artisan route:cache

# Database changes are not applied here on purpose (owner's choice): they are applied by hand,
# with the owner's OK, so a deploy never changes the live database on its own.

PORT="${PORT:-8000}"
sed "s/__PORT__/${PORT}/" docker/nginx.conf > /tmp/nginx.conf

# Lets requests that are still running finish when Render stops or replaces the server.
stop_servers() {
    kill -QUIT "$nginx_pid" "$php_fpm_pid" 2>/dev/null || true
    wait
    exit 0
}

echo "Starting PHP-FPM..."
php-fpm &
php_fpm_pid=$!

# Nginx would answer with errors until PHP-FPM is ready.
for _ in {1..50}; do
    [ -S /tmp/php-fpm.sock ] && break
    sleep 0.1
done

echo "Starting Nginx on port ${PORT}..."
nginx -c /tmp/nginx.conf -g 'daemon off;' &
nginx_pid=$!

trap stop_servers TERM INT QUIT

# One can't work without the other. If either stops, exit so Render starts a fresh server.
wait -n "$php_fpm_pid" "$nginx_pid" || true
echo "Nginx or PHP-FPM stopped unexpectedly." >&2
exit 1
