FROM php:8.2-apache

# Встановлення системних залежностей
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/*

# Встановлення розширень PHP для роботи з базами даних, Horizon та BCMath
# ДОДАНО 'bcmath' у кінець списку:
RUN docker-php-ext-install pdo pdo_mysql pcntl bcmath

# Встановлення розширення redis для PHP
RUN pecl install redis && docker-php-ext-enable redis

# Встановлення Xdebug для локального дебагу та coverage
RUN pecl install xdebug && docker-php-ext-enable xdebug

# Встановлення Composer з офіційного образу
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Налаштування Apache
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Startup hook for bind-mounted Laravel directories
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Робоча директорія
WORKDIR /var/www/html

# Встановлення прав доступу
RUN chown -R www-data:www-data /var/www/html

ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]
