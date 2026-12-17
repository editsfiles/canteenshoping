#!/bin/sh
set -eu

APACHE_PORT="${PORT:-80}"
case "$APACHE_PORT" in
  ''|*[!0-9]*) echo "PORT must be a numeric TCP port." >&2; exit 1 ;;
esac

# The web container must use a separately managed database with credentials.
if [ -z "${DATABASE_URL:-}" ] && { [ -z "${DB_HOST:-}" ] || [ -z "${DB_USER:-}" ] || [ -z "${DB_PASSWORD:-}" ]; }; then
  echo "Database configuration is missing. Set DATABASE_URL or DB_HOST, DB_USER and DB_PASSWORD." >&2
  exit 1
fi

sed -i "s/Listen [0-9]*/Listen ${APACHE_PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${APACHE_PORT}>/g" /etc/apache2/sites-available/000-default.conf

exec "$@"
