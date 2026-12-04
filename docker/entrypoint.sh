#!/bin/sh
set -e

a2dismod mpm_event
a2dismod mpm_worker
a2enmod mpm_prefork

# Railway mengirim port lewat variabel PORT
PORT="${PORT:-8080}"
sed -ri "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Folder upload gambar. Kalau Volume Railway di-mount ke /var/www/html/images,
# foldernya dimiliki root, jadi hak aksesnya diberikan ke www-data (user Apache).
mkdir -p /var/www/html/images
chown -R www-data:www-data /var/www/html/images
chmod 775 /var/www/html/images

apache2ctl -t
exec apache2-foreground
