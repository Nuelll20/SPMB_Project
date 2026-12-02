FROM php:8.2-apache

# Install system dependencies (default-mysql-client wajib untuk memuat database/schema/mysql-schema.sql saat migrate)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libonig-dev \
    libxml2-dev \
    default-mysql-client \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        mbstring \
        bcmath \
        xml \
        zip \
        opcache \
    && mkdir -p /etc/mysql/conf.d /etc/mysql/mariadb.conf.d \
    && printf "[client]\nssl-verify-server-cert=0\n\n[client-mariadb]\nssl-verify-server-cert=0\n" > /etc/mysql/conf.d/99-client-ssl.cnf \
    && printf "[client]\nssl-verify-server-cert=0\n\n[client-mariadb]\nssl-verify-server-cert=0\n" > /etc/mysql/mariadb.conf.d/99-client-ssl.cnf \
    && printf "[client]\nssl-verify-server-cert=0\n" > /root/.my.cnf \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules (pastikan hanya mpm_prefork yang aktif) & set DocumentRoot ke /var/www/html/public
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2dismod mpm_event mpm_worker || true \
    && rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.* \
    && a2enmod mpm_prefork rewrite headers \
    && sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri -e 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && apache2ctl configtest

# PHP production config (upload limit memadai untuk multi-anak + OPcache)
COPY docker/php.ini /usr/local/etc/php/conf.d/99-production.ini

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy dependency manifests first for better Docker layer caching
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-scripts \
    --prefer-dist \
    --optimize-autoloader

# Copy application source
COPY . .

# Run Composer scripts & optimize autoloader
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative \
    && php artisan package:discover --ansi

# Prepare entrypoint (normalize CRLF -> LF agar aman jika di-commit dari Windows)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh

# Default port (Railway/Render akan mengisi env PORT secara dinamis)
ENV PORT=8080
EXPOSE 8080

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
