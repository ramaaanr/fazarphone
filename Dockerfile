FROM php:8.4-apache

ENV TZ=Asia/Jakarta

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        tzdata \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd mysqli \
    && a2enmod rewrite \
    && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && rm -rf /var/lib/apt/lists/*

RUN { \
    echo 'date.timezone=Asia/Jakarta'; \
    echo 'file_uploads=On'; \
    echo 'upload_max_filesize=10M'; \
    echo 'post_max_size=12M'; \
    echo 'memory_limit=256M'; \
} > /usr/local/etc/php/conf.d/fazarphone.ini

WORKDIR /var/www/html

# The build context is the repository root; only the web application is copied.
COPY --chown=root:root app/ /var/www/html/

# Uploaded hadiah images must remain writable by Apache/PHP.
RUN mkdir -p /var/www/html/assets/img/hadiah \
    && chown -R www-data:www-data /var/www/html/assets/img/hadiah \
    && chmod 0755 /var/www/html/assets/img/hadiah

EXPOSE 80
