FROM php:8.4-cli-alpine

RUN apk add --no-cache \
        $PHPIZE_DEPS \
        curl-dev \
        git \
        icu-dev \
        libzip-dev \
        linux-headers \
        oniguruma-dev \
        unzip \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        mbstring \
        zip \
    && apk del $PHPIZE_DEPS linux-headers \
    && rm -rf /tmp/pear /var/cache/apk/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN printf "memory_limit=512M\npcov.enabled=1\npcov.directory=/app/src\n" > /usr/local/etc/php/conf.d/99-sdk.ini

WORKDIR /app

CMD ["php", "-v"]
