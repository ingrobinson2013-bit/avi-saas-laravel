<#
.SYNOPSIS
  Carga los secretos de aplicacion de AviPetApp en GCP Secret Manager (`avipetapp`).
  NOTA: `avi-db-url-prod`, `avi-db-url-staging` y `avi-proxy-secret` ya fueron generados
  automaticamente para la conexion privada VPC Peering hacia `10.128.0.2:5432`.
  Usa este script para cargar `APP_KEY` y llaves externas del `.env` del VPS (o pasa `-EnvFile`).

.EXAMPLE
  .\scripts\gcp\set_secrets.ps1 -EnvFile .\backups\avi_migration_backup_xxx\prod_env_backup.env
  .\scripts\gcp\set_secrets.ps1
#>
param(
    [string]$ProjectId = "avipetapp",
    [string]$EnvFile   = ""
)

$ErrorActionPreference = "Continue"
$env:CLOUDSDK_METRICS_ENVIRONMENT = (@($env:CLOUDSDK_METRICS_ENVIRONMENT, 'datacloud.antigravity') | Where-Object { $_ }) -join ' '

function Assert-Ok([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "Fallo comando gcloud en: $Step (exit $LASTEXITCODE)" }
}

function Set-GcpSecret {
    param([string]$Name, [string]$Value)
    if ([string]::IsNullOrWhiteSpace($Value)) {
        Write-Host "  - Omitido (vacio): $Name" -ForegroundColor DarkGray
        return
    }
    $exists = (gcloud secrets list --project=$ProjectId --filter="name~/$Name$" --format="value(name)" --quiet 2>$null) -join ""
    if ([string]::IsNullOrWhiteSpace($exists)) {
        gcloud secrets create $Name --replication-policy="automatic" --project=$ProjectId --quiet | Out-Null
        Assert-Ok "secrets create $Name"
    }
    $tmp = [System.IO.Path]::GetTempFileName()
    try {
        [System.IO.File]::WriteAllText($tmp, $Value.Trim(), (New-Object System.Text.UTF8Encoding $false))
        gcloud secrets versions add $Name --data-file=$tmp --project=$ProjectId --quiet | Out-Null
        Assert-Ok "secrets versions add $Name"
        Write-Host "  [OK] Secreto actualizado: $Name" -ForegroundColor Green
    } finally {
        Remove-Item $tmp -Force -ErrorAction SilentlyContinue
    }
}

$map = @(
    @{ Env = "APP_KEY";                         Secret = "avi-app-key" },
    @{ Env = "GEMINI_API_KEY";                  Secret = "avi-gemini-api-key" },
    @{ Env = "MAIL_PASSWORD";                   Secret = "avi-mail-password" },
    @{ Env = "CLOUDFLARE_R2_ACCESS_KEY_ID";     Secret = "avi-r2-access-key" },
    @{ Env = "CLOUDFLARE_R2_SECRET_ACCESS_KEY"; Secret = "avi-r2-secret-key" },
    @{ Env = "META_CAPI_ACCESS_TOKEN";          Secret = "avi-meta-capi-token" },
    @{ Env = "BOLD_IDENTITY_KEY";               Secret = "avi-bold-identity-key" },
    @{ Env = "BOLD_SECRET_KEY";                 Secret = "avi-bold-secret-key" },
    @{ Env = "GOOGLE_SEARCH_API_KEY";           Secret = "avi-google-search-key" },
    @{ Env = "WHATSAPP_TOKEN";                  Secret = "avi-whatsapp-token" },
    @{ Env = "TELEGRAM_BOT_TOKEN";              Secret = "avi-telegram-bot-token" }
)

if (-not [string]::IsNullOrWhiteSpace($EnvFile)) {
    if (-not (Test-Path $EnvFile)) { throw "Archivo no encontrado: $EnvFile" }
    Write-Host "=== Importando secretos desde $EnvFile a Secret Manager ($ProjectId) ===" -ForegroundColor Cyan
    $parsed = @{}
    foreach ($line in Get-Content $EnvFile) {
        if ($line -match '^([A-Z0-9_]+)=(.*)$') {
            $k = $Matches[1]
            $v = $Matches[2].Trim().Trim('"').Trim("'")
            $parsed[$k] = $v
        }
    }
    foreach ($item in $map) {
        $val = $parsed[$item.Env]
        Set-GcpSecret -Name $item.Secret -Value $val
    }
    Write-Host "Importacion completada (no se imprimieron valores en pantalla)." -ForegroundColor Green
    exit 0
}

Write-Host "=== Carga interactiva de secretos en GCP Secret Manager ($ProjectId) ===" -ForegroundColor Cyan
Write-Host "Deja en blanco y presiona Enter para omitir cualquier secreto opcional." -ForegroundColor Yellow
foreach ($item in $map) {
    $val = Read-Host "$($item.Env) -> $($item.Secret)"
    Set-GcpSecret -Name $item.Secret -Value $val
}
