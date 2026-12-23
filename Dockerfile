# CASP — image unique (PHP 8.3 + Apache), utilisée par les services « web » et « worker »
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
        libzip-dev libpng-dev libjpeg-dev libwebp-dev libfreetype6-dev libicu-dev curl unzip util-linux \
    && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd intl opcache \
    && a2enmod rewrite headers expires deflate remoteip \
    && a2dissite 000-default \
    && rm -rf /var/lib/apt/lists/*
# (mbstring, sodium, openssl, curl, simplexml, fileinfo sont déjà inclus dans l'image PHP officielle)

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-casp.ini
COPY docker/apache-casp.conf /etc/apache2/sites-available/casp.conf
RUN a2ensite casp

WORKDIR /var/www/casp
COPY . /var/www/casp
COPY docker/entrypoint.sh docker/worker-loop.sh /usr/local/bin/
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh /usr/local/bin/worker-loop.sh \
    && chmod +x /usr/local/bin/entrypoint.sh /usr/local/bin/worker-loop.sh \
    && rm -f config/config.php storage/install.lock public/cache/*.json \
    && chown -R www-data:www-data /var/www/casp

ENV CASP_ROLE=web
EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=60s --retries=3 CMD curl -fsS http://localhost/health || exit 1
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
