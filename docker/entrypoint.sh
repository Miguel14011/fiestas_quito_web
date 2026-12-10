#!/bin/sh
# Arranque del contenedor en Render: prepara la configuración, migra la base
# y, solo en el primer arranque, siembra los datos de demostración.
set -e
cd /var/www/html

# APP_KEY: Render genera un secreto aleatorio (generateValue). Laravel necesita
# exactamente 32 bytes, así que se deriva una clave estable con SHA-256.
if [ -z "$APP_KEY" ]; then
    echo "ERROR: falta la variable APP_KEY" >&2
    exit 1
fi
case "$APP_KEY" in
    base64:*) ;;
    *) APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
       export APP_KEY ;;
esac

# URL pública que asigna Render (si no se definió APP_URL a mano).
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

php artisan migrate --force

if [ "${SEED_DEMO_DATA:-true}" = "true" ]; then
    php artisan app:seed-if-empty
fi

# Los beneficios de temporadas cerradas pasan a VENCIDO (también ocurre al abrir
# "Mis beneficios" y el reporte, así que no hace falta un cron en Render).
php artisan benefits:expire || true

exec "$@"
