FROM docker.io/library/php:8.3.37-fpm-trixie@sha256:f4156d29d5d5926242b563ae311a493b2718154d3030335564a3078638a9793c AS extensions

# The official build already provides curl, mbstring, fileinfo, sodium, and OPcache.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libpng-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" bcmath gd intl mysqli pdo_mysql zip

FROM docker.io/library/debian:trixie-20261123-slim@sha256:8aa5a7bf5a1955bddbe7d74fcdd0b91ab30e74362a8b73af672b0481b35b44a0

# These libraries satisfy the PHP executables and extensions copied below.
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        libargon2-1 \
        libcurl4t64 \
        libfreetype6 \
        libicu76 \
        libjpeg62-turbo \
        libonig5 \
        libpng16-16t64 \
        libreadline8t64 \
        libsodium23 \
        libsqlite3-0 \
        libssl3t64 \
        libxml2 \
        libzip5 \
        zlib1g \
    && rm -rf /var/lib/apt/lists/*

COPY --from=extensions /usr/local/bin/php /usr/local/bin/docker-php-entrypoint /usr/local/bin/
COPY --from=extensions /usr/local/sbin/php-fpm /usr/local/sbin/php-fpm
COPY --from=extensions /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=extensions /usr/local/etc/php/php.ini-production /usr/local/etc/php/php.ini
COPY --from=extensions /usr/local/etc/php/conf.d/docker-php-ext-*.ini /usr/local/etc/php/conf.d/
COPY php.ini /usr/local/etc/php/conf.d/50-runtime.ini
COPY php-fpm.conf /usr/local/etc/php-fpm.conf
COPY www.conf /usr/local/etc/php-fpm.d/www.conf

ENV PHP_INI_DIR=/usr/local/etc/php
WORKDIR /var/www/html
USER www-data
EXPOSE 9000
STOPSIGNAL SIGQUIT
ENTRYPOINT ["docker-php-entrypoint"]
CMD ["php-fpm"]
