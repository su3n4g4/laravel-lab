# app / worker / scheduler が共通で使うイメージ。
# 役割の違いは compose.yaml の command だけで表す。
FROM composer:2 AS composer

FROM php:8.5-fpm

# git と unzip は Composer がパッケージを展開するために使う。
# procps は ps でプロセスを観察するため、libfcgi-bin は PHP-FPM のHealthcheckのために入れる。
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip procps libfcgi-bin \
    && rm -rf /var/lib/apt/lists/*

# pcntl は queue:work のシグナル処理とタイムアウトに必要。
RUN pecl install redis-6.4.0 \
    && docker-php-ext-enable redis \
    && docker-php-ext-install pdo_mysql pcntl

# composer:2 (Alpine) は直接使わず、バイナリだけを取り込む。理由は docs/environment.md を参照。
COPY --from=composer /usr/bin/composer /usr/local/bin/composer

# ホスト側の利用者と同じUID/GIDで動かし、マウントしたソースの所有者をそろえる。
ARG UID=1000
ARG GID=1000
RUN groupadd --gid "${GID}" --non-unique app \
    && useradd --uid "${UID}" --gid "${GID}" --non-unique --create-home app

COPY php.ini /usr/local/etc/php/conf.d/zz-lab.ini
COPY fpm.conf /usr/local/etc/php-fpm.d/zz-lab.conf

USER app
WORKDIR /var/www/html
