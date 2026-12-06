#!/bin/sh
set -eu

# Garantizar estructura escribible en Cloud Run (filesystem en memoria /tmp y storage)
mkdir -p \
    /tmp/caddy-config \
    /tmp/caddy-data \
    /var/www/html/storage/logs \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/app/public \
    /var/www/html/storage/app/private/livewire-tmp \
    /var/www/html/storage/app/livewire-tmp \
    /var/www/html/bootstrap/cache

chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache 2>/dev/null || true

# Si el contenedor se ejecuta como Cloud Run Job (ej. php artisan ...), correr el comando y salir
if [ "$#" -gt 0 ]; then
    exec "$@"
fi

# En web normal, pre-compilar caché de configuración en arranque (todas las env() ya pasan por config/*.php)
php /var/www/html/artisan config:cache --no-interaction >&2 || true

# Evitar `migrate` en cada cold start (usar Cloud Run Job en deploy).
# Activar RUN_MIGRATIONS_ON_BOOT=true solo si se requiere explícitamente.
if [ "${RUN_MIGRATIONS_ON_BOOT:-false}" = "true" ]; then
    echo "[entrypoint] Ejecutando migraciones Laravel..." >&2
    php /var/www/html/artisan migrate --force --no-interaction
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile
