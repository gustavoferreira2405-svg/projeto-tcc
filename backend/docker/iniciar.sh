#!/bin/sh
set -e

php artisan package:discover --ansi
php artisan migrate --force

empresas=$(php -r '$banco = new PDO("pgsql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); echo $banco->query("select count(*) from empresas")->fetchColumn();')
if [ "$empresas" = "0" ]; then
    php artisan db:seed --force
fi

chown -R www-data:www-data storage bootstrap/cache
exec apache2-foreground
