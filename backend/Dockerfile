FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev default-mysql-client \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

# 店舗写真1枚と料理写真5枚を、各5 MiBまでまとめて送信できるようにする。
RUN printf '%s\n' 'upload_max_filesize=6M' 'post_max_size=32M' \
    > "$PHP_INI_DIR/conf.d/uploads.ini"

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
