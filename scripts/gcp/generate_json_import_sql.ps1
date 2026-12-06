<#
.SYNOPSIS
  Convierte los JSON respaldados del VPS (BioLab y WebPush) en un archivo SQL idempotente
  (`import_state.sql`) listo para ejecutar en Neon SQL Editor o `psql`, sin necesitar PHP local.
  Prioriza `json_cache/` (estado vivo de Redis) y usa `json_files/` como respaldo.

.EXAMPLE
  .\scripts\gcp\generate_json_import_sql.ps1 -BackupDir .\backups\avi_migration_backup_20261205_200000
#>
param(
    [Parameter(Mandatory=$true)]
    [string]$BackupDir,
    [string]$OutFile = ""
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $BackupDir)) {
    throw "No se encuentra el directorio de respaldo: $BackupDir"
}

if ([string]::IsNullOrWhiteSpace($OutFile)) {
    $OutFile = Join-Path $BackupDir "import_state.sql"
}

$map = @(
    @{ File = "biolab_orders.json";             Key = "biolab_orders_cache";          Table = "app_json_stores" },
    @{ File = "biolab_leads.json";              Key = "biolab_leads_cache";           Table = "app_json_stores" },
    @{ File = "biolab_telemetry.json";          Key = "biolab_telemetry_sessions";    Table = "app_json_stores" },
    @{ File = "biolab_vapid.json";              Key = "biolab_vapid_keys_v1";         Table = "app_json_stores" },
    @{ File = "biolab_push_subscriptions.json"; Key = "biolab_push_subscriptions_v1"; Table = "app_json_stores" },
    @{ File = "biolab_finance_config.json";     Key = "dermo_gut_250g";               Table = "biolab_finance_settings" }
)

$lines = [System.Collections.Generic.List[string]]::new()
$lines.Add("-- Generado automaticamente para migracion AviPetApp -> Neon PostgreSQL 17")
$lines.Add("-- Ejecutar DESPUES de correr las migraciones Laravel (php artisan migrate --force)")
$lines.Add("BEGIN;")
$lines.Add("")

$count = 0
foreach ($entry in $map) {
    $cachePath = Join-Path (Join-Path $BackupDir "json_cache") $entry.File
    $filePath  = Join-Path (Join-Path $BackupDir "json_files") $entry.File
    $src = if (Test-Path $cachePath) { $cachePath } elseif (Test-Path $filePath) { $filePath } else { $null }

    if (-not $src) {
        Write-Host "  - Omitido (no existe en backup): $($entry.File)" -ForegroundColor DarkGray
        continue
    }

    $raw = [System.IO.File]::ReadAllText($src, [System.Text.Encoding]::UTF8).Trim()
    if ([string]::IsNullOrWhiteSpace($raw)) { continue }

    # Validar JSON antes de emitir SQL
    $null = $raw | ConvertFrom-Json

    # Elegir delimitador dollar-quoting seguro que no aparezca dentro del JSON
    $tag = "avi_mig_json"
    $n = 1
    while ($raw.Contains("`$$tag`$")) {
        $tag = "avi_mig_json_$n"
        $n++
    }
    $delim = "`$$tag`$"

    if ($entry.Table -eq "app_json_stores") {
        $lines.Add("INSERT INTO app_json_stores (store_key, payload, created_at, updated_at)")
        $lines.Add("VALUES ('$($entry.Key)', ${delim}${raw}${delim}::jsonb, NOW(), NOW())")
        $lines.Add("ON CONFLICT (store_key) DO UPDATE SET payload = EXCLUDED.payload, updated_at = NOW();")
        $lines.Add("")
    } else {
        $lines.Add("INSERT INTO biolab_finance_settings (setting_key, payload, created_at, updated_at)")
        $lines.Add("VALUES ('$($entry.Key)', ${delim}${raw}${delim}::json, NOW(), NOW())")
        $lines.Add("ON CONFLICT (setting_key) DO UPDATE SET payload = EXCLUDED.payload, updated_at = NOW();")
        $lines.Add("")
    }

    $sourceKind = if ($src -eq $cachePath) { "cache/redis" } else { "archivo local" }
    Write-Host "  [OK] $($entry.File) ($sourceKind) -> $($entry.Table) [$($entry.Key)]" -ForegroundColor Green
    $count++
}

$lines.Add("COMMIT;")
[System.IO.File]::WriteAllText($OutFile, ($lines -join "`n"), (New-Object System.Text.UTF8Encoding $false))

Write-Host ""
Write-Host "SQL generado ($count registros): $OutFile" -ForegroundColor Cyan
Write-Host "Aplicalo en Neon SQL Editor o con: psql `"<NEON_DIRECT_URL>`" -f `"$OutFile`"" -ForegroundColor Yellow
