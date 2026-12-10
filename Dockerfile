FROM php:8.2-apache

RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

ENV PORT=10000

WORKDIR /var/www/html
COPY . /var/www/html/

# Keep secrets and Git history out of the deployed image.
RUN rm -rf /var/www/html/.git /var/www/html/.env /var/www/html/.env.* \
    && chown -R www-data:www-data /var/www/html

COPY docker-entrypoint.sh /usr/local/bin/hostelconnect-entrypoint
RUN chmod +x /usr/local/bin/hostelconnect-entrypoint

EXPOSE 10000
CMD ["hostelconnect-entrypoint"]
