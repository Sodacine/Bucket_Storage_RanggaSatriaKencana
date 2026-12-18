FROM php:8.2-apache

WORKDIR /var/www/html

COPY . /var/www/html/
RUN cp -r /var/www/html/storage /opt/storage-seed

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/docker-entrypoint.sh"]
