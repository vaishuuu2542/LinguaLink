FROM php:8.2-apache

# LinguaLink uses MySQLi for its MySQL/MariaDB database connection.
RUN docker-php-ext-install mysqli \
    && a2enmod rewrite

WORKDIR /var/www/html
COPY . /var/www/html/

# Remove accidental whitespace/BOM before the opening PHP tag.
# Use whole-file mode so leading blank lines are removed reliably.
RUN find /var/www/html -type f -name '*.php' -exec perl -0777 -pi -e 's/\A(?:\x{FEFF}|[\x20\t\r\n])+<\?php/<?php/' {} +

# Aiven/MySQL 8 enables ONLY_FULL_GROUP_BY. The connection-list derived
# query has no aggregate, so DISTINCT is the correct de-duplication method.
RUN perl -0pi -e 's/SELECT\s+CASE\s+WHEN sender_id = \? THEN receiver_id\s+ELSE sender_id\s+END AS partner_id\s+FROM connection_requests\s+WHERE status = '\''accepted'\''\s+AND \(sender_id = \? OR receiver_id = \?\)\s+GROUP BY\s+CASE\s+WHEN sender_id = \? THEN receiver_id\s+ELSE sender_id\s+END/SELECT DISTINCT CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id FROM connection_requests WHERE status = '\''accepted'\'' AND (sender_id = ? OR receiver_id = ?)/s' /var/www/html/messages.php

# The DISTINCT rewrite removes one SQL placeholder from messages.php.
RUN perl -0pi -e 's/\$stmt->bind_param\(\s*"iiiiii",\s*\$current_user_id,\s*\$current_user_id,\s*\$current_user_id,\s*\$current_user_id,\s*\$current_user_id,\s*\$current_user_id\s*\);/\$stmt->bind_param("iiiii", \$current_user_id, \$current_user_id, \$current_user_id, \$current_user_id, \$current_user_id);/s' /var/www/html/messages.php

RUN echo "=== CHECKING WEBSITE FILES ===" && ls -la /var/www/html/ && test -f /var/www/html/index.php && echo "=== INDEX.PHP FOUND ==="

# Apache needs write access to runtime upload folders.
RUN mkdir -p /var/www/html/uploads/profile_pictures /var/www/html/uploads/voice_messages \
    && chown -R www-data:www-data /var/www/html/uploads

EXPOSE 80

CMD ["apache2-foreground"]
