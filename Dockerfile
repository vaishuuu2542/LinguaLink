FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install mysqli \
    && a2enmod rewrite

WORKDIR /var/www/html

COPY LinguaLink-GitHub-Ready.zip /tmp/lingualink.zip

RUN rm -rf /var/www/html/* \
    && mkdir -p /tmp/lingualink \
    && unzip -q /tmp/lingualink.zip -d /tmp/lingualink \
    && cp -a /tmp/lingualink/LinguaLink-GitHub-Ready/. /var/www/html/ \
    && mkdir -p /var/www/html/uploads/profile_pictures /var/www/html/uploads/voice_messages \
    && chown -R www-data:www-data /var/www/html/uploads \
    && rm -rf /tmp/lingualink /tmp/lingualink.zip

EXPOSE 80

CMD ["apache2-foreground"]
