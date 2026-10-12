FROM php:8.2-apache

# LinguaLink uses MySQLi for its MySQL/MariaDB database connection.
RUN docker-php-ext-install mysqli \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html/

# Apache needs write access to runtime upload folders.
RUN mkdir -p /var/www/html/uploads/profile_pictures /var/www/html/uploads/voice_messages \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80

CMD ["apache2-foreground"]
