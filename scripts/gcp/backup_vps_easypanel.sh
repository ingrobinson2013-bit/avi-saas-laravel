#!/usr/bin/env bash
# ==============================================================================
# Respaldo SOLO LECTURA del VPS Easypanel (avi-saas) previo a migración a GCP.
# NO reinicia contenedores, NO detiene servicios, NO borra datos.
#
# Uso en el VPS (ssh root@72.60.112.240):
#   bash backup_vps_easypanel.sh
# Luego descargar a tu PC local (PowerShell):
#   scp root@72.60.112.240:/root/avi_migration_backup_*.tar.gz d:\NODIA\avi-saas-laravel\backups\
# ==============================================================================
set -euo pipefail

STAMP="$(date +%Y%m%d_%H%M%S)"
OUT_DIR="/root/avi_migration_backup_${STAMP}"
ARCHIVE="/root/avi_migration_backup_${STAMP}.tar.gz"
mkdir -p "${OUT_DIR}/json_files" "${OUT_DIR}/json_cache"

echo "=== [1/5] Detectando contenedores de avi-saas en Docker ==="
DB_CONTAINER="$(docker ps --format '{{.Names}}' | grep -E 'avi[-_]saas.*avi[-_]db|^avi-db$' | head -n1 || true)"
APP_CONTAINER="$(docker ps --format '{{.Names}}' | grep -E 'avi[-_]saas.*avi[-_]app|^avi-app$' | head -n1 || true)"

if [[ -z "${DB_CONTAINER}" ]]; then
  echo "ERROR: No se encontró contenedor PostgreSQL (avi-db). Contenedores activos:"
  docker ps --format 'table {{.Names}}\t{{.Image}}\t{{.Status}}'
  exit 1
fi
echo "  DB  : ${DB_CONTAINER}"
echo "  APP : ${APP_CONTAINER:-'(no detectado)'}"

echo "=== [2/5] Exportando base de datos PostgreSQL 17 ==="
PG_USER="$(docker exec "${DB_CONTAINER}" sh -c 'echo "${POSTGRES_USER:-postgres}"')"
PG_DB=""
if [[ -n "${APP_CONTAINER}" ]]; then
  PG_DB="$(docker exec "${APP_CONTAINER}" sh -c 'echo "${DB_DATABASE:-}"' 2>/dev/null || true)"
fi
PG_DB="${PG_DB:-$(docker exec "${DB_CONTAINER}" sh -c 'echo "${POSTGRES_DB:-avi_saas}"')}"
echo "  Usuario: ${PG_USER} | Base: ${PG_DB}"

docker exec "${DB_CONTAINER}" pg_dump -U "${PG_USER}" -d "${PG_DB}" -Fc --no-owner --no-privileges \
  > "${OUT_DIR}/avi_saas.dump"
docker exec "${DB_CONTAINER}" pg_dump -U "${PG_USER}" -d "${PG_DB}" --no-owner --no-privileges \
  | gzip -9 > "${OUT_DIR}/avi_saas.sql.gz"

echo "  Conteo de filas por tabla (para validar paridad 1:1 en Neon):"
docker exec "${DB_CONTAINER}" psql -U "${PG_USER}" -d "${PG_DB}" -c "
  SELECT schemaname, relname AS table_name, n_live_tup AS approx_rows
  FROM pg_stat_user_tables
  ORDER BY relname;
" | tee "${OUT_DIR}/pg_table_counts.txt"

if [[ -n "${APP_CONTAINER}" ]]; then
  echo "=== [3/5] Exportando JSONs locales (BioLab y WebPush) desde avi-app ==="
  for f in biolab_orders.json biolab_leads.json biolab_telemetry.json biolab_finance_config.json biolab_vapid.json biolab_push_subscriptions.json; do
    if docker exec "${APP_CONTAINER}" test -f "/var/www/html/storage/app/private/${f}"; then
      docker cp "${APP_CONTAINER}:/var/www/html/storage/app/private/${f}" "${OUT_DIR}/json_files/${f}"
      echo "  [OK] archivo: ${f}"
    fi
  done

  echo "=== [4/5] Exportando estado vivo de Cache/Redis vía Laravel (prioritario si es más reciente) ==="
  docker exec "${APP_CONTAINER}" php -r '
    require "/var/www/html/vendor/autoload.php";
    $app = require "/var/www/html/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $map = [
      "biolab_orders_cache" => "biolab_orders.json",
      "biolab_leads_cache" => "biolab_leads.json",
      "biolab_telemetry_sessions" => "biolab_telemetry.json",
      "biolab_finance_config_v1" => "biolab_finance_config.json",
      "biolab_vapid_keys_v1" => "biolab_vapid.json",
      "biolab_push_subscriptions_v1" => "biolab_push_subscriptions.json",
    ];
    @mkdir("/tmp/avi_cache_export", 0700, true);
    foreach ($map as $key => $file) {
      $val = Illuminate\Support\Facades\Cache::get($key);
      if (is_array($val) && !empty($val)) {
        file_put_contents("/tmp/avi_cache_export/" . $file, json_encode($val, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        echo "  [CACHE OK] {$key} -> {$file} (items=" . count($val) . ")\n";
      }
    }
  ' || echo "  [WARN] No se pudo leer Cache vía PHP; se conservan archivos de json_files/."

  docker cp "${APP_CONTAINER}:/tmp/avi_cache_export/." "${OUT_DIR}/json_cache/" 2>/dev/null || true
  docker exec "${APP_CONTAINER}" rm -rf /tmp/avi_cache_export 2>/dev/null || true

  echo "=== [5/5] Verificando archivos en storage/app/public y variables de entorno ==="
  docker exec "${APP_CONTAINER}" find /var/www/html/storage/app/public -type f > "${OUT_DIR}/public_storage_files.txt" 2>/dev/null || true
  PUB_COUNT="$(wc -l < "${OUT_DIR}/public_storage_files.txt" | tr -d ' ')"
  echo "  Archivos en storage/app/public: ${PUB_COUNT}"
  if [[ "${PUB_COUNT}" -gt 0 ]]; then
    docker exec "${APP_CONTAINER}" tar -czf - -C /var/www/html/storage/app public > "${OUT_DIR}/storage_public.tar.gz"
  fi

  # Guardar variables de entorno del contenedor (CONFIDENCIAL — chmod 600, nunca subir a Git)
  docker exec "${APP_CONTAINER}" env | sort > "${OUT_DIR}/prod_env_backup.env"
  chmod 600 "${OUT_DIR}/prod_env_backup.env"
  cut -d= -f1 "${OUT_DIR}/prod_env_backup.env" > "${OUT_DIR}/prod_env_keys.txt"
fi

chmod 700 "${OUT_DIR}"
tar -czf "${ARCHIVE}" -C /root "avi_migration_backup_${STAMP}"
chmod 600 "${ARCHIVE}"

echo ""
echo "========================================================================="
echo " RESPALDO COMPLETADO (VPS intacto, sin reinicios):"
echo "   Archivo : ${ARCHIVE}"
echo "   Tamaño  : $(du -h "${ARCHIVE}" | cut -f1)"
echo ""
echo " Descárgalo desde PowerShell en tu PC:"
echo "   mkdir d:\\NODIA\\avi-saas-laravel\\backups -Force"
echo "   scp root@72.60.112.240:${ARCHIVE} d:\\NODIA\\avi-saas-laravel\\backups\\"
echo "========================================================================="
