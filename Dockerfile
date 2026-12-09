FROM php:8.2-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends default-mysql-client \
 && apt-get clean \
 && docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && printf 'upload_max_filesize = 12M\npost_max_size = 14M\nmax_execution_time = 120\n' > /usr/local/etc/php/conf.d/arsip.ini \
 && sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:8080>/' /etc/apache2/sites-available/000-default.conf \
 && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
 && rm -f /var/www/html/index.html

COPY . /var/www/html/
COPY docker/entrypoint.sh /usr/local/bin/arsip-entrypoint

RUN chmod +x /usr/local/bin/arsip-entrypoint \
 && mkdir -p /var/www/html/uploads \
 && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 8080
CMD ["arsip-entrypoint"]
