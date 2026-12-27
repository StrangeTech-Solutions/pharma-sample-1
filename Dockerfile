FROM php:8.3-apache
RUN apt-get update && apt-get install -y --no-install-recommends libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libonig-dev libzip-dev unzip git \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install gd pdo_mysql mbstring zip \
 && a2enmod rewrite \
 && sed -i 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
 && printf '<Directory /var/www/html/public>\nAllowOverride All\nOptions -Indexes +FollowSymLinks\n</Directory>\n' > /etc/apache2/conf-enabled/pharmacy.conf \
 && printf 'upload_max_filesize=5M\npost_max_size=10M\ndisplay_errors=Off\n' > /usr/local/etc/php/conf.d/pharmacy.ini
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY . .
RUN mkdir -p storage/app/private storage/framework/views storage/framework/cache/data storage/framework/sessions storage/logs bootstrap/cache \
 && composer install --no-dev --prefer-dist --no-interaction --no-scripts --optimize-autoloader \
 && chown -R www-data:www-data storage bootstrap/cache
