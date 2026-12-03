FROM composer:2 AS app
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --no-progress --prefer-dist --optimize-autoloader

FROM php:8.5-apache
WORKDIR /var/www/html
COPY --from=app /app .

# Driver do PostgreSQL.
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

# O Apache serve a pasta public e escuta na porta informada pelo Render.
RUN a2enmod rewrite \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's#<VirtualHost \*:80>#<VirtualHost *:${PORT}>#' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's#^Listen 80$#Listen ${PORT}#' /etc/apache2/ports.conf \
    && chown -R www-data:www-data storage bootstrap/cache

ENV PORT=10000 \
    APP_NAME="IFTO Organiza" \
    APP_ENV=production \
    APP_DEBUG=false \
    APP_URL=https://iftoorganiza-twmr.onrender.com \
    LOG_CHANNEL=stderr \
    CACHE_STORE=file \
    SESSION_DRIVER=array \
    QUEUE_CONNECTION=sync \
    DB_CONNECTION=pgsql \
    DB_SSLMODE=require \
    GOOGLE_CLIENT_ID=36310625840-ohb4jau3ahs079b0f2g10efd8ul5q393.apps.googleusercontent.com

# DB_URL tem a senha do banco: é cadastrada no painel do Render e nunca vai para o Git.
EXPOSE 10000

CMD ["sh", "/var/www/html/docker/start.sh"]
