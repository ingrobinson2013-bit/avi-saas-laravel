<#
.SYNOPSIS
  Restaura el dump `avi_saas.dump` del VPS en Neon PostgreSQL 17 y muestra conteo de filas
  para comparar 1:1 contra `pg_table_counts.txt` del respaldo.

.EXAMPLE
  .\scripts\gcp\restore_to_neon.ps1 -DumpPath .\backups\avi_migration_backup_xxx\avi_saas.dump -NeonDirectUrl "postgresql://..."
#>
param(
    [Parameter(Mandatory=$true)]
    [string]$DumpPath,
    [Parameter(Mandatory=$true)]
    [string]$NeonDirectUrl
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $DumpPath)) {
    Write-Host "ERROR: No se encuentra el archivo dump: $DumpPath" -ForegroundColor Red
    exit 1
}

$pgRestore = Get-Command pg_restore -ErrorAction SilentlyContinue
$psql      = Get-Command psql -ErrorAction SilentlyContinue

if ($pgRestore -and $psql) {
    Write-Host "=== [1/2] Restaurando $DumpPath en Neon PostgreSQL 17 ===" -ForegroundColor Cyan
    pg_restore --dbname="$NeonDirectUrl" --no-owner --no-privileges --clean --if-exists --verbose "$DumpPath"

    Write-Host "=== [2/2] Conteo de filas en Neon (compara contra pg_table_counts.txt) ===" -ForegroundColor Cyan
    psql "$NeonDirectUrl" -c "SELECT schemaname, relname AS table_name, n_live_tup AS approx_rows FROM pg_stat_user_tables ORDER BY relname;"
} elseif (Get-Command docker -ErrorAction SilentlyContinue) {
    Write-Host "pg_restore local no encontrado; usando contenedor temporal postgres:17-alpine..." -ForegroundColor Yellow
    $absDump = (Resolve-Path $DumpPath).Path
    $dumpDir = Split-Path $absDump -Parent
    $dumpFile = Split-Path $absDump -Leaf

    docker run --rm -v "${dumpDir}:/backup:ro" postgres:17-alpine `
        pg_restore --dbname="$NeonDirectUrl" --no-owner --no-privileges --clean --if-exists "/backup/$dumpFile"

    docker run --rm postgres:17-alpine `
        psql "$NeonDirectUrl" -c "SELECT schemaname, relname AS table_name, n_live_tup AS approx_rows FROM pg_stat_user_tables ORDER BY relname;"
} else {
    Write-Host "ERROR: Instala PostgreSQL 17 client (pg_restore/psql) o Docker Desktop, o ejecuta pg_restore directo desde el VPS:" -ForegroundColor Red
    Write-Host "  docker run --rm -v /root/avi_migration_backup_XXX:/b:ro postgres:17-alpine pg_restore --dbname=`"<NEON_DIRECT_URL>`" --no-owner --no-privileges --clean --if-exists /b/avi_saas.dump" -ForegroundColor Yellow
    exit 1
}

Write-Host ""
Write-Host "Nota: usa la URL DIRECTA (sin `-pooler`) de Neon para pg_restore y migraciones." -ForegroundColor Yellow
Write-Host "Luego ejecuta .\scripts\gcp\deploy_cloudrun.ps1 -Environment prod -RunMigrations" -ForegroundColor Cyan
