#!/bin/sh
# Seed required settings then start Apache.
set -e

echo "==> Running startup seeder..."
php /var/www/html/seed.php
echo "==> Seeder done."

exec apache2-foreground
