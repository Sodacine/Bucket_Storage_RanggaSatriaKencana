#!/bin/sh
set -e

mkdir -p /var/www/html/storage
if [ -d /opt/storage-seed ]; then
  cp -rn /opt/storage-seed/. /var/www/html/storage/
fi
chown -R www-data:www-data /var/www/html/storage
chmod -R 775 /var/www/html/storage

P=${PORT:-80}
printf 'Listen %s\n' "$P" > /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${P}>/" /etc/apache2/sites-available/000-default.conf

exec apache2-foreground