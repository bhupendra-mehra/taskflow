FROM php:8.3-cli

# Install Linux packages & PHP extensions (pdo_pgsql is required to talk to PostgreSQL)
RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libzip-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql mbstring zip bcmath \
    && rm -rf /var/lib/apt/lists/*

# Copy Composer (PHP's package manager) into the container
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

# Install PHP dependencies without dev tools (smaller, faster image)
RUN composer install --no-dev --optimize-autoloader --no-interaction

RUN chmod +x /var/www/html/docker-entrypoint.sh

EXPOSE 8000

ENTRYPOINT ["/var/www/html/docker-entrypoint.sh"]