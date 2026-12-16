#!/bin/sh
set -eu
: "${APP_KEY:?Set a persistent Laravel APP_KEY}"
: "${APP_URL:?Set the HTTPS service URL}"
: "${DB_URL:?Set the persistent database connection URL}"
case "${DB_CONNECTION:-}" in
    mysql|pgsql) ;;
    *) echo 'Set DB_CONNECTION to mysql or pgsql' >&2; exit 1 ;;
esac
port=${PORT:-10000}
sed -i "s/^Listen 80$/Listen $port/" /etc/apache2/ports.conf
sed -i "s/\*:80>/*:$port>/" /etc/apache2/sites-available/000-default.conf
php artisan migrate --force
if [ "${SEED_ON_DEPLOY:-false}" = true ]; then
    : "${ADMIN_PASSWORD:?Set a private initial admin password}"
    php artisan db:seed --force
fi
exec apache2-foreground
