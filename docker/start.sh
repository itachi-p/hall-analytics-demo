#!/bin/sh
set -e

# Renderはリッスンすべきポートを$PORTで渡してくる（未設定時はローカル実行用に80にフォールバック）。
: "${PORT:=80}"

sed -i "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan migrate --force

exec apache2-foreground
