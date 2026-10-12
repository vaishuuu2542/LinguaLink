FROM php:8.2-apache

# LinguaLink uses MySQLi for its MySQL/MariaDB database connection.
RUN docker-php-ext-install mysqli \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html/

# Remove blank lines/BOM/whitespace before the opening PHP tag.
# This prevents "headers already sent" errors on PHP pages that call session_start().
RUN find /var/www/html -type f -name '*.php' -exec perl -0pi -e 's/\A(?:\xEF\xBB\xBF)?\s*<\?php/<?php/' {} +

RUN echo "=== CHECKING WEBSITE FILES ===" && ls -la /var/www/html/ && test -f /var/www/html/index.php && echo "=== INDEX.PHP FOUND ==="

# Apache needs write access to runtime upload folders.
RUN mkdir -p /var/www/html/uploads/profile_pictures /var/www/html/uploads/voice_messages \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80

CMD ["apache2-foreground"]
