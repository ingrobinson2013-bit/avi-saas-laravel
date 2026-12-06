<#
.SYNOPSIS
  Restaura `avi_saas.dump` (y opcionalmente `import_state.sql` de BioLab/WebPush) en
  la base de datos aislada `avi_saas` (o `avi_saas_staging`) dentro de `voltcheck-pg17-free`
  mediante túnel cifrado Google IAP (NO abre puerto 5432 a internet, NO toca VoltCheck,
  y NO requiere pg_restore ni Docker instalados en Windows).

.EXAMPLE
  .\scripts\gcp\restore_to_gcp_pg17.ps1 -BackupDir .\backups\avi_migration_backup_20261205_210000
  .\scripts\gcp\restore_to_gcp_pg17.ps1 -BackupDir .\backups\avi_migration_backup_20261205_210000 -OnlyJsonState
#>
param(
    [Parameter(Mandatory=$true)]
    [string]$BackupDir,
    [ValidateSet("avi_saas", "avi_saas_staging")]
    [string]$TargetDb = "avi_saas",
    [string]$VmProject = "rn-voltcheck-ai-2026",
    [string]$VmZone    = "us-central1-a",
    [string]$VmName    = "voltcheck-pg17-free",
    [switch]$OnlyJsonState
)

$ErrorActionPreference = "Continue"
$env:CLOUDSDK_METRICS_ENVIRONMENT = (@($env:CLOUDSDK_METRICS_ENVIRONMENT, 'datacloud.antigravity') | Where-Object { $_ }) -join ' '

function Assert-Ok([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "Fallo en: $Step (exit $LASTEXITCODE)" }
}

if (-not (Test-Path $BackupDir)) {
    throw "Directorio de respaldo no encontrado: $BackupDir"
}

$dumpPath = Join-Path $BackupDir "avi_saas.dump"

if (-not $OnlyJsonState) {
    if (-not (Test-Path $dumpPath)) {
        throw "No se encuentra $dumpPath"
    }

    Write-Host "=== [1/3] Subiendo avi_saas.dump a $VmName por tunel cifrado IAP ===" -ForegroundColor Cyan
    gcloud compute scp $dumpPath "${VmName}:/tmp/avi_saas_restore.dump" `
        --project=$VmProject --zone=$VmZone --tunnel-through-iap --quiet
    Assert-Ok "scp dump"

    Write-Host "=== [2/3] Restaurando en base de datos '$TargetDb' (dueno: avi_user, sin tocar voltcheck_production) ===" -ForegroundColor Cyan
    $cmd = @"
set -euo pipefail
sudo -u postgres pg_restore -d ${TargetDb} --no-owner --no-privileges --clean --if-exists /tmp/avi_saas_restore.dump || true
sudo -u postgres psql -d ${TargetDb} -v ON_ERROR_STOP=1 <<'SQL'
ALTER SCHEMA public OWNER TO avi_user;
DO `$`$
DECLARE r RECORD;
BEGIN
  FOR r IN SELECT tablename FROM pg_tables WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER TABLE public.%I OWNER TO avi_user', r.tablename);
  END LOOP;
  FOR r IN SELECT sequencename FROM pg_sequences WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER SEQUENCE public.%I OWNER TO avi_user', r.sequencename);
  END LOOP;
  FOR r IN SELECT viewname FROM pg_views WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER VIEW public.%I OWNER TO avi_user', r.viewname);
  END LOOP;
END `$`$;
GRANT ALL ON ALL TABLES IN SCHEMA public TO avi_user;
GRANT ALL ON ALL SEQUENCES IN SCHEMA public TO avi_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON TABLES TO avi_user;
ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT ALL ON SEQUENCES TO avi_user;
SQL
sudo -u postgres psql -d ${TargetDb} -c "ANALYZE; SELECT relname AS table_name, n_live_tup AS approx_rows FROM pg_stat_user_tables ORDER BY relname;"
rm -f /tmp/avi_saas_restore.dump
"@
    $b64 = [Convert]::ToBase64String([System.Text.Encoding]::UTF8.GetBytes(($cmd -replace "`r","")))
    gcloud compute ssh $VmName --project=$VmProject --zone=$VmZone --tunnel-through-iap --quiet `
        --command="echo $b64 | base64 -d | bash"
    Assert-Ok "pg_restore"
}

$sqlPath = Join-Path $BackupDir "import_state.sql"
if ($OnlyJsonState -or (Test-Path $sqlPath)) {
    if (-not (Test-Path $sqlPath)) {
        Write-Host "  Generando import_state.sql desde JSONs respaldados..." -ForegroundColor Yellow
        & (Join-Path $PSScriptRoot "generate_json_import_sql.ps1") -BackupDir $BackupDir -OutFile $sqlPath
    }
    Write-Host "=== [3/3] Aplicando import_state.sql (pedidos/leads/telemetria BioLab + WebPush) en '$TargetDb' ===" -ForegroundColor Cyan
    gcloud compute scp $sqlPath "${VmName}:/tmp/avi_import_state.sql" `
        --project=$VmProject --zone=$VmZone --tunnel-through-iap --quiet
    Assert-Ok "scp import_state.sql"

    $sqlCmd = @"
set -euo pipefail
sudo -u postgres psql -d ${TargetDb} -v ON_ERROR_STOP=1 -f /tmp/avi_import_state.sql
sudo -u postgres psql -d ${TargetDb} -c "SELECT store_key, pg_size_pretty(pg_column_size(payload)::bigint) AS size, updated_at FROM app_json_stores ORDER BY store_key;"
rm -f /tmp/avi_import_state.sql
"@
    $b64Sql = [Convert]::ToBase64String([System.Text.Encoding]::UTF8.GetBytes(($sqlCmd -replace "`r","")))
    gcloud compute ssh $VmName --project=$VmProject --zone=$VmZone --tunnel-through-iap --quiet `
        --command="echo $b64Sql | base64 -d | bash"
    Assert-Ok "psql import_state.sql"
} else {
    Write-Host "  (Despues de correr migraciones con -RunMigrations, ejecuta este mismo script con -OnlyJsonState para importar BioLab/WebPush.)" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "Restauracion finalizada en '$TargetDb' (100% GCP privado)." -ForegroundColor Green
