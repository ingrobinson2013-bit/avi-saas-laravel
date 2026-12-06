<#
.SYNOPSIS
  Compila y despliega AviPetApp (prod: avi-app | staging: avi-staging) en Google Cloud Run Gen 2
  usando FrankenPHP (Go/Caddy + PHP 8.3), Secret Manager, verificacion anti-canary y limpieza FinOps.

.EXAMPLE
  .\scripts\gcp\deploy_cloudrun.ps1 -Environment staging -RunMigrations
  .\scripts\gcp\deploy_cloudrun.ps1 -Environment prod -RunMigrations
#>
param(
    [ValidateSet("prod", "staging")]
    [string]$Environment = "staging",
    [string]$ProjectId   = "avipetapp",
    [string]$Region      = "us-central1",
    [string]$RepoName    = "avipetapp-docker",
    [switch]$SkipBuild,
    [switch]$RunMigrations,
    [string]$ImageTag    = ""
)

$ErrorActionPreference = "Continue"
$env:CLOUDSDK_METRICS_ENVIRONMENT = (@($env:CLOUDSDK_METRICS_ENVIRONMENT, 'datacloud.antigravity') | Where-Object { $_ }) -join ' '

function Assert-Ok([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "Fallo comando en: $Step (exit $LASTEXITCODE)" }
}

$RepoRoot  = (Resolve-Path (Join-Path $PSScriptRoot "..\..")).Path
$Service   = if ($Environment -eq "prod") { "avi-app" } else { "avi-staging" }
$MigrateJob = if ($Environment -eq "prod") { "avi-migrate-prod" } else { "avi-migrate-staging" }
$SaEmail   = "avipetapp-run-sa@$ProjectId.iam.gserviceaccount.com"
$AppUrl    = if ($Environment -eq "prod") { "https://avipetapp.com" } else { "https://staging.avipetapp.com" }

if ([string]::IsNullOrWhiteSpace($ImageTag)) {
    $gitSha = (git -C $RepoRoot rev-parse --short HEAD 2>$null)
    if ([string]::IsNullOrWhiteSpace($gitSha)) { $gitSha = "manual" }
    $ImageTag = "$(Get-Date -Format 'yyyyMMdd-HHmm')-$gitSha"
}

$RepoUri  = "$Region-docker.pkg.dev/$ProjectId/$RepoName/$Service"
$ImageUri = "${RepoUri}:${ImageTag}"

# Verificar secretos requeridos en Secret Manager
$dbSecretName = if ($Environment -eq "prod") { "avi-db-url-prod" } else { "avi-db-url-staging" }
$requiredSecrets = @("avi-app-key", $dbSecretName, "avi-proxy-secret")
$existingSecrets = @(
    (gcloud secrets list --project=$ProjectId --format="value(name)" --quiet 2>$null) -split "`r?`n" |
    Where-Object { $_ -ne "" } |
    ForEach-Object { ($_ -split '/')[-1].Trim() }
)

$missing = $requiredSecrets | Where-Object { $existingSecrets -notcontains $_ }
if ($missing.Count -gt 0) {
    Write-Host "ERROR: Faltan secretos en GCP Secret Manager ($ProjectId): $($missing -join ', ')" -ForegroundColor Red
    Write-Host "Ejecuta primero: .\scripts\gcp\set_secrets.ps1" -ForegroundColor Yellow
    exit 1
}

# Armar mapping dinamico de secretos opcionales presentes en Secret Manager
$secretBindings = @(
    "APP_KEY=avi-app-key:latest",
    "DB_URL=${dbSecretName}:latest",
    "AVI_PROXY_SECRET=avi-proxy-secret:latest"
)
$optionalMap = @{
    "avi-gemini-api-key"     = "GEMINI_API_KEY"
    "avi-mail-password"      = "MAIL_PASSWORD"
    "avi-r2-access-key"      = "CLOUDFLARE_R2_ACCESS_KEY_ID"
    "avi-r2-secret-key"      = "CLOUDFLARE_R2_SECRET_ACCESS_KEY"
    "avi-meta-capi-token"    = "META_CAPI_ACCESS_TOKEN"
    "avi-bold-identity-key"  = "BOLD_IDENTITY_KEY"
    "avi-bold-secret-key"    = "BOLD_SECRET_KEY"
    "avi-google-search-key"  = "GOOGLE_SEARCH_API_KEY"
    "avi-whatsapp-token"     = "WHATSAPP_TOKEN"
    "avi-telegram-bot-token" = "TELEGRAM_BOT_TOKEN"
}
foreach ($sec in $optionalMap.Keys) {
    if ($existingSecrets -contains $sec) {
        $secretBindings += "$($optionalMap[$sec])=${sec}:latest"
    }
}
$secretsArg = $secretBindings -join ","

$envVars = "^|^" + (@(
    "APP_NAME=AviPetApp",
    "APP_ENV=production",
    "APP_DEBUG=false",
    "APP_URL=$AppUrl",
    "APP_BASE_DOMAIN=avipetapp.com",
    "LOG_CHANNEL=stderr",
    "LOG_LEVEL=warning",
    "DB_CONNECTION=pgsql",
    "DB_SSLMODE=require",
    "DB_EMULATE_PREPARES=false",
    "SESSION_DRIVER=database",
    "SESSION_SECURE_COOKIE=true",
    "CACHE_STORE=database",
    "QUEUE_CONNECTION=sync",
    "FILESYSTEM_DISK=r2",
    "GEMINI_MODEL=gemini-3.8-flash",
    "FASTAPI_AI_URL=disabled",
    "MAIL_MAILER=smtp",
    "MAIL_HOST=smtp.resend.com",
    "MAIL_PORT=587",
    "MAIL_USERNAME=resend",
    "MAIL_ENCRYPTION=tls",
    "MAIL_FROM_ADDRESS=contacto@avipetapp.com",
    "MAIL_FROM_NAME=AviPetApp",
    "ADMIN_NOTIFY_EMAILS=contacto@avipetapp.com,ingrobinson2013@gmail.com",
    "RUN_MIGRATIONS_ON_BOOT=false"
) -join "|")

# 1. Build en Cloud Build (2,500 min/mes gratis)
if (-not $SkipBuild) {
    Write-Host "=== [1/5] Compilando imagen FrankenPHP en Cloud Build: $ImageUri ===" -ForegroundColor Cyan
    Push-Location $RepoRoot
    try {
        gcloud builds submit `
            --project=$ProjectId `
            --region=$Region `
            --config=cloudbuild.cloudrun.yaml `
            --substitutions="_IMAGE=$ImageUri" `
            --quiet .
        Assert-Ok "builds submit"
    } finally {
        Pop-Location
    }
} else {
    Write-Host "=== [1/5] SkipBuild activo — usando imagen: $ImageUri ===" -ForegroundColor Yellow
}

# 2. Migraciones seguras mediante Cloud Run Job (opcional con -RunMigrations)
if ($RunMigrations) {
    Write-Host "=== [2/5] Ejecutando migraciones via Cloud Run Job '$MigrateJob' ===" -ForegroundColor Cyan
    gcloud run jobs deploy $MigrateJob `
        --project=$ProjectId `
        --region=$Region `
        --image=$ImageUri `
        --service-account=$SaEmail `
        --network=avipetapp-vpc `
        --subnet=avipetapp-subnet-usc1 `
        --vpc-egress=private-ranges-only `
        --memory=512Mi `
        --cpu=1 `
        --task-timeout=300s `
        --max-retries=0 `
        --args="php,/var/www/html/artisan,migrate,--force,--no-interaction" `
        --set-env-vars="$envVars" `
        --set-secrets="$secretsArg" `
        --quiet
    Assert-Ok "run jobs deploy $MigrateJob"

    gcloud run jobs execute $MigrateJob `
        --project=$ProjectId `
        --region=$Region `
        --wait `
        --quiet
    Assert-Ok "run jobs execute $MigrateJob"
} else {
    Write-Host "=== [2/5] Migraciones omitidas (pasa -RunMigrations para ejecutarlas) ===" -ForegroundColor DarkGray
}

# 3. Despliegue Cloud Run Gen 2 (Direct VPC Egress a PG17 10.128.0.2, min=0, cpu-throttling)
Write-Host "=== [3/5] Desplegando servicio Cloud Run Gen 2 '$Service' ===" -ForegroundColor Cyan
gcloud run deploy $Service `
    --project=$ProjectId `
    --region=$Region `
    --image=$ImageUri `
    --platform=managed `
    --execution-environment=gen2 `
    --service-account=$SaEmail `
    --network=avipetapp-vpc `
    --subnet=avipetapp-subnet-usc1 `
    --vpc-egress=private-ranges-only `
    --allow-unauthenticated `
    --port=8080 `
    --memory=512Mi `
    --cpu=1 `
    --cpu-throttling `
    --concurrency=40 `
    --timeout=60 `
    --min-instances=0 `
    --max-instances=3 `
    --set-env-vars="$envVars" `
    --set-secrets="$secretsArg" `
    --quiet
Assert-Ok "run deploy $Service"

# 4. Verificacion anti-trampa Canary (100% trafico a ultima revision)
Write-Host "=== [4/5] Verificando enrutamiento de trafico (100% latest) ===" -ForegroundColor Cyan
$latestRev = gcloud run services describe $Service --project=$ProjectId --region=$Region --format="value(status.latestReadyRevisionName)" --quiet
$trafficRev = gcloud run services describe $Service --project=$ProjectId --region=$Region --format="value(status.traffic[0].revisionName)" --quiet
$trafficPct = gcloud run services describe $Service --project=$ProjectId --region=$Region --format="value(status.traffic[0].percent)" --quiet
if ($trafficRev -ne $latestRev -or $trafficPct -ne "100") {
    Write-Host "  Promoviendo 100% trafico hacia $latestRev..." -ForegroundColor Yellow
    gcloud run services update-traffic $Service `
        --project=$ProjectId `
        --region=$Region `
        --to-revisions="$latestRev=100" `
        --clear-tags `
        --quiet
} else {
    Write-Host "  Trafico confirmado: 100% -> $latestRev" -ForegroundColor Green
}

# 5. Limpieza FinOps de imagenes antiguas en Artifact Registry (mantiene solo la ultima)
Write-Host "=== [5/5] Limpieza FinOps Artifact Registry + Smoke test ===" -ForegroundColor Cyan
$oldDigests = gcloud artifacts docker images list $RepoUri --include-tags --sort-by="~UPDATE_TIME" --format="value(version)" --quiet 2>$null
if ($oldDigests) {
    $digestList = @($oldDigests -split "`r?`n" | Where-Object { $_ -ne "" })
    if ($digestList.Count -gt 1) {
        for ($i = 1; $i -lt $digestList.Count; $i++) {
            $d = $digestList[$i]
            Write-Host "  Eliminando imagen previa: $RepoUri@$d" -ForegroundColor Yellow
            gcloud artifacts docker images delete "$RepoUri@$d" --delete-tags --quiet 2>$null
        }
    }
}

$serviceUrl = gcloud run services describe $Service --project=$ProjectId --region=$Region --format="value(status.url)" --quiet
Write-Host "  URL Cloud Run : $serviceUrl" -ForegroundColor Cyan
$h1 = curl.exe -s -w " [HTTP %{http_code}]" "$serviceUrl/health"
Write-Host "  GET /health      => $h1" -ForegroundColor Green
$h2 = curl.exe -s -w " [HTTP %{http_code}]" "$serviceUrl/health/deep"
Write-Host "  GET /health/deep => $h2" -ForegroundColor Green
