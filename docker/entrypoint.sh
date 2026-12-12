#!/bin/sh
set -eu

port="${PORT:-10000}"
case "$port" in
    ''|*[!0-9]*) echo "PORT must be a numeric TCP port" >&2; exit 1 ;;
esac

printf 'Listen 0.0.0.0:%s\n' "$port" > /etc/apache2/ports.conf
sed "s/__PORT__/${port}/g" /etc/apache2/sites-available/000-default.conf > /tmp/monokotil-vhost.conf
mv /tmp/monokotil-vhost.conf /etc/apache2/sites-available/000-default.conf

cd /var/www/html
php artisan storage:link --force

exec "$@"
