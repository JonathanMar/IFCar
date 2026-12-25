#!/bin/sh
set -e

if [ -z "$DATABASE_URL" ] && [ "$APP_DEMO" != "1" ]; then
    echo "Defina DATABASE_URL, ou APP_DEMO=1 para a demonstração com dados temporários." >&2
    exit 1
fi

command=migrate
[ "$APP_DEMO" = "1" ] && command=seed
php /app/bin/console.php "$command"

# O Apache atende como www-data e precisa escrever no SQLite da demonstração.
[ -z "$DATABASE_URL" ] && chown -R www-data:www-data "$(dirname "$SQLITE_PATH")"

exec apache2-foreground
