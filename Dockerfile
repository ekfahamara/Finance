ARG PHP_VERSION=8.4

FROM composer:2 AS composer

# Debian (bukan Alpine): Oracle Instant Client dibuat untuk glibc.
FROM php:${PHP_VERSION}-fpm-bookworm AS base

# Instant Client 21 dipilih karena masih mendukung server Oracle 12c.
# Diambil dari yum.oracle.com (paket RPM Oracle Linux 8), karena
# download.oracle.com diblokir di LAN kantor sedangkan yum.oracle.com tidak.
ARG ORACLE_IC_VERSION=21.24.0.0.0
ARG ORACLE_IC_REPO=https://yum.oracle.com/repo/OracleLinux/OL8/oracle/instantclient21/x86_64/getPackage

ENV ORACLE_HOME=/opt/oracle/instantclient

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        libicu72 \
        libzip4 \
        libpng16-16 \
        libjpeg62-turbo \
        libfreetype6 \
        libonig5 \
        libxml2 \
        libaio1 \
        tzdata \
        curl \
        ca-certificates; \
    rm -rf /var/lib/apt/lists/*

# Paket RPM dibongkar dengan bsdtar, lalu disusun ulang ke tata letak
# "instantclient" biasa: pustaka di ${ORACLE_HOME}, header di ${ORACLE_HOME}/sdk/include.
RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends libarchive-tools; \
    tmp="$(mktemp -d)"; \
    for pkg in basic devel; do \
        curl -fsSL --retry 3 -o "${tmp}/${pkg}.rpm" \
            "${ORACLE_IC_REPO}/oracle-instantclient-${pkg}-${ORACLE_IC_VERSION}-1.el8.x86_64.rpm"; \
        bsdtar -xf "${tmp}/${pkg}.rpm" -C "${tmp}"; \
    done; \
    mkdir -p "${ORACLE_HOME}/sdk"; \
    cp -a "${tmp}"/usr/lib/oracle/21/client64/lib/. "${ORACLE_HOME}/"; \
    cp -a "${tmp}"/usr/include/oracle/21/client64 "${ORACLE_HOME}/sdk/include"; \
    rm -rf "${tmp}"; \
    apt-get purge -y --auto-remove libarchive-tools; \
    rm -rf /var/lib/apt/lists/*; \
    echo "${ORACLE_HOME}" > /etc/ld.so.conf.d/oracle-instantclient.conf; \
    ldconfig; \
    test -f "${ORACLE_HOME}/libclntsh.so"; \
    test -f "${ORACLE_HOME}/sdk/include/oci.h"

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends \
        $PHPIZE_DEPS \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libonig-dev \
        libxml2-dev; \
    docker-php-ext-configure gd --with-freetype --with-jpeg; \
    docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        exif \
        pcntl \
        bcmath \
        gd \
        intl \
        zip \
        opcache; \
    pecl install redis; \
    echo "instantclient,${ORACLE_HOME}" | pecl install oci8; \
    docker-php-ext-enable redis oci8; \
    docker-php-source delete; \
    apt-get purge -y --auto-remove \
        $PHPIZE_DEPS \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
        libonig-dev \
        libxml2-dev; \
    rm -rf /var/lib/apt/lists/* /tmp/pear ~/.pearrc; \
    php -m | grep -qx oci8

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

FROM base AS development

RUN set -eux; \
    apt-get update; \
    apt-get install -y --no-install-recommends $PHPIZE_DEPS; \
    pecl install xdebug; \
    docker-php-ext-enable xdebug; \
    apt-get purge -y --auto-remove $PHPIZE_DEPS; \
    rm -rf /var/lib/apt/lists/* /tmp/pear

COPY docker/php/development.ini /usr/local/etc/php/conf.d/custom.ini

COPY --chmod=755 docker/entrypoint-dev.sh /usr/local/bin/docker-entrypoint-dev.sh

ENTRYPOINT ["docker-entrypoint-dev.sh"]

CMD ["php-fpm"]

FROM base AS vendor

COPY composer.json composer.lock ./
RUN --mount=type=cache,target=/root/.composer/cache,sharing=locked \
    composer install --no-dev --no-scripts --no-interaction --no-progress \
        --prefer-dist --no-autoloader

FROM base AS production

COPY docker/php/production.ini /usr/local/etc/php/conf.d/custom.ini

COPY --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data . .
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/docker-entrypoint.sh

RUN composer dump-autoload --optimize --no-dev --classmap-authoritative

USER www-data

HEALTHCHECK --interval=30s --timeout=3s --start-period=5s --retries=3 \
    CMD php-fpm -t || exit 1

ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["php-fpm"]

FROM nginx:alpine AS nginx-production

COPY --from=production /var/www/html/public /var/www/html/public
COPY docker/nginx/production.conf /etc/nginx/conf.d/default.conf
