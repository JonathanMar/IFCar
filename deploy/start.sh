#!/bin/sh
set -e

# Sem banco os dados se perderiam, e sem e-mail ninguém confirmaria a conta nem recuperaria a senha.
if [ "$APP_DEMO" != "1" ]; then
    for name in DATABASE_URL APP_URL SMTP_HOST MAIL_FROM ADMIN_EMAILS; do
        if [ -z "$(printenv "$name")" ]; then
            echo "Defina $name, ou APP_DEMO=1 para a demonstração com dados temporários." >&2
            exit 1
        fi
    done
fi

command=migrate
[ "$APP_DEMO" = "1" ] && command=seed
php /app/bin/console.php "$command"

# O Apache atende como www-data e precisa escrever no SQLite da demonstração.
[ "$APP_DEMO" = "1" ] && chown -R www-data:www-data "$(dirname "$SQLITE_PATH")"

exec apache2-foreground
