#!/bin/sh
set -e

if [ ! -f .env ]; then
    cp .env.example .env
fi

php artisan config:clear >/dev/null 2>&1 || true

if [ "${APP_KEY:-}" = "" ] && ! grep -q '^APP_KEY=base64' .env; then
    php artisan key:generate --force
fi

php artisan migrate --force

exec supervisord -c /etc/supervisor/conf.d/mizan.conf
