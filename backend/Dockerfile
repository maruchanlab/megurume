FROM php:8.3-cli

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip libzip-dev default-mysql-client \
    && docker-php-ext-install pdo_mysql zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# 店舗写真と料理写真をまとめて送信できるようにする。
RUN printf '%s\n' 'upload_max_filesize=20M' 'post_max_size=32M' > "$PHP_INI_DIR/conf.d/zz-megurume-uploads.ini"
