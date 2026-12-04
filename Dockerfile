FROM php:8.2-apache

# Ekstensi PHP yang dipakai aplikasi (mysqli) + modul Apache
RUN a2dismod mpm_event \
 && a2dismod mpm_worker \
 && a2enmod mpm_prefork \
 && docker-php-ext-install mysqli \
 && a2enmod headers

# PHP config (mode production + batas upload sesuai aplikasi)
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php-app.ini $PHP_INI_DIR/conf.d/zz-app.ini

# Apache config: matikan eksekusi PHP di folder images, tanpa directory listing
COPY docker/apache-app.conf /etc/apache2/conf-available/app.conf
RUN a2enconf app \
 && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
 && a2enconf servername

WORKDIR /var/www/html
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

# Entrypoint: sesuaikan port Apache dengan $PORT dari Railway
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080
ENTRYPOINT ["entrypoint.sh"]
