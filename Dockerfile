# syntax=docker/dockerfile:1

# Composerバイナリだけを取得するためのステージ（curlインストーラを使わず公式イメージから拝借する）
FROM composer:2 AS composer

# ---------------------------------------------------------------------------
# php:8.3-apache を単体で使う（PHP-FPM + nginx構成にはしない。プロセス管理が増えて壊れやすくなるため）。
#
# Node/npmビルドステージは意図的に含めていない。このアプリはTailwindをCDN経由で読み込んでおり、
# 実際にルーティングされる画面（/results, /machines, /members, /replay）はどれもViteでビルドした
# アセットに依存していない（@viteを使っているresources/views/welcome.blade.phpはどのルートからも
# 参照されない未使用ファイル）。そのためNodeは不要と判断した。将来Vite管理下のアセットが必要になったら、
# `FROM node:20 AS assets` のビルドステージを追加し、`public/build` だけをこのステージにCOPYすること。
# ---------------------------------------------------------------------------
FROM php:8.3-apache AS app

# --- OS依存パッケージ + PHP拡張 ---------------------------------------------------
RUN apt-get update && apt-get install -y --no-install-recommends \
        libpq-dev \
        libzip-dev \
        libicu-dev \
        unzip \
        git \
    && docker-php-ext-install pdo_pgsql pgsql zip intl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# --- Apache設定 -----------------------------------------------------------------
RUN a2enmod rewrite

# DocumentRootを public/ に変更し、AllowOverride All を設定した独自のVirtualHostに差し替える
COPY docker/000-default.conf /etc/apache2/sites-available/000-default.conf

WORKDIR /var/www/html

# --- Composer ---------------------------------------------------------------------
COPY --from=composer /usr/bin/composer /usr/bin/composer

COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# --- パーミッション ------------------------------------------------------------------
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# --- 起動スクリプト -------------------------------------------------------------------
# Renderが渡す$PORTにApacheのListen/VirtualHostを書き換えてから、
# php artisan migrate --force を実行し、最後にApacheを起動する。
COPY docker/start.sh /usr/local/bin/start.sh
RUN chmod +x /usr/local/bin/start.sh

EXPOSE 80

CMD ["/usr/local/bin/start.sh"]
