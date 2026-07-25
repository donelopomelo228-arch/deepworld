FROM php:8.3-apache

RUN apt-get update \
  && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    unzip \
    git \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j"$(nproc)" pdo_mysql gd \
  && a2enmod rewrite headers \
  && sed -ri 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
  && rm -rf /var/lib/apt/lists/*

COPY docker-php-ext.ini /usr/local/etc/php/conf.d/deepworld.ini
COPY entrypoint.sh /usr/local/bin/deepworld-entrypoint.sh
RUN chmod +x /usr/local/bin/deepworld-entrypoint.sh

WORKDIR /var/www/html
ENTRYPOINT ["/bin/bash", "/usr/local/bin/deepworld-entrypoint.sh"]
