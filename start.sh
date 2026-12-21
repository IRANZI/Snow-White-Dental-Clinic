#!/bin/sh
# Run pending SQL migrations then start Apache.
# Every file in database/migrations/ is applied in name order; already-applied ones are tracked
# in a plain text file so they never run twice.

set -e

MIGRATIONS_DIR="/var/www/html/database"
APPLIED_LOG="/var/www/html/storage/applied_migrations.log"

mkdir -p /var/www/html/storage
touch "$APPLIED_LOG"

if [ -n "$DB_HOST" ] && [ -n "$DB_NAME" ] && [ -n "$DB_USER" ]; then
    echo "==> Running pending SQL migrations..."
    for sql_file in "$MIGRATIONS_DIR"/*.sql; do
        [ -f "$sql_file" ] || continue
        filename=$(basename "$sql_file")
        if grep -qxF "$filename" "$APPLIED_LOG" 2>/dev/null; then
            echo "    skipped (already applied): $filename"
            continue
        fi
        echo "    applying: $filename"
        mysql \
            --host="$DB_HOST" \
            --port="${DB_PORT:-3306}" \
            --user="$DB_USER" \
            --password="$DB_PASS" \
            --ssl-ca="${DB_SSL_CA:-/etc/ssl/certs/ca-certificates.crt}" \
            "$DB_NAME" < "$sql_file" && echo "$filename" >> "$APPLIED_LOG"
        echo "    done: $filename"
    done
    echo "==> Migrations complete."
else
    echo "==> Skipping migrations: DB environment variables not set."
fi

exec apache2-foreground
