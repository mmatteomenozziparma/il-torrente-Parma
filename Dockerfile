# Immagine di produzione: PHP-FPM + Nginx in un solo container, utente non root.
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev

FROM php:8.3-fpm-alpine
RUN apk add --no-cache nginx supervisor icu-libs libzip sqlite-libs libpng \
 && apk add --no-cache --virtual .build icu-dev libzip-dev sqlite-dev libpng-dev $PHPIZE_DEPS \
 && docker-php-ext-install -j"$(nproc)" intl zip pdo_mysql pdo_sqlite opcache gd bcmath \
 && apk del .build

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-torrente.ini
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint

WORKDIR /var/www/html
COPY --from=vendor --chown=www-data:www-data /app /var/www/html
RUN rm -f .env && chmod +x /usr/local/bin/entrypoint \
 && mkdir -p storage/framework/{cache,sessions,views} storage/logs bootstrap/cache /run/nginx \
 && chown -R www-data:www-data storage bootstrap/cache /run/nginx /var/lib/nginx /var/log/nginx

EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=5s CMD wget -qO- http://127.0.0.1:8080/up || exit 1
ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["supervisord", "-c", "/etc/supervisord.conf"]
