FROM php:8.2-apache

WORKDIR /var/www/html

COPY . /var/www/html/

RUN mkdir -p /var/www/html/storage \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage

EXPOSE 80

CMD ["sh", "-c", "P=${PORT:-80}; printf 'Listen %s\n' \"$P\" > /etc/apache2/ports.conf; sed -i \"s/<VirtualHost \\*:[0-9]*>/<VirtualHost *:${P}>/\" /etc/apache2/sites-available/000-default.conf; exec apache2-foreground"]
