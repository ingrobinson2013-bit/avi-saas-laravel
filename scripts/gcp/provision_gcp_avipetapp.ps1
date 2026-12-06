<#
.SYNOPSIS
  Aprovisiona el proyecto GCP `avipetapp` (capa Always Free / FinOps).
  Estándar alineado con RN VoltCheck AI: us-central1, Artifact Registry con keepCount=1,
  Service Account de mínimo privilegio y cero VMs extra (no duplica el e2-micro gratuito).
#>
param(
    [string]$ProjectId = "avipetapp",
    [string]$Region    = "us-central1",
    [string]$RepoName  = "avipetapp-docker",
    [string]$SaName    = "avipetapp-run-sa"
)

$ErrorActionPreference = "Continue"
$env:CLOUDSDK_METRICS_ENVIRONMENT = (@($env:CLOUDSDK_METRICS_ENVIRONMENT, 'datacloud.antigravity') | Where-Object { $_ }) -join ' '

function Assert-Ok([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "Fallo comando gcloud en: $Step (exit $LASTEXITCODE)" }
}

$SaEmail = "$SaName@$ProjectId.iam.gserviceaccount.com"
$CleanupPolicy = Join-Path $PSScriptRoot "artifact_cleanup_policy.json"

Write-Host "=== [1/4] Habilitando APIs serverless/FinOps en proyecto '$ProjectId' ===" -ForegroundColor Cyan
gcloud services enable `
    run.googleapis.com `
    artifactregistry.googleapis.com `
    cloudbuild.googleapis.com `
    cloudscheduler.googleapis.com `
    secretmanager.googleapis.com `
    iam.googleapis.com `
    --project=$ProjectId `
    --quiet
Assert-Ok "services enable"

Write-Host "=== [2/4] Verificando repositorio Artifact Registry '$RepoName' ($Region) ===" -ForegroundColor Cyan
$repoExists = (gcloud artifacts repositories list --project=$ProjectId --location=$Region --filter="name~/$RepoName$" --format="value(name)" --quiet 2>$null) -join ""
if ([string]::IsNullOrWhiteSpace($repoExists)) {
    gcloud artifacts repositories create $RepoName `
        --repository-format=docker `
        --location=$Region `
        --project=$ProjectId `
        --description="Imagenes Docker Cloud Run para AviPetApp y AVIPET BioLab (FinOps keepCount=1)" `
        --quiet
    Assert-Ok "artifacts repositories create"
    Write-Host "  Repositorio creado." -ForegroundColor Green
} else {
    Write-Host "  Repositorio ya existe." -ForegroundColor Green
}

Write-Host "  Aplicando politica FinOps de limpieza (keepCount=1)..." -ForegroundColor Yellow
gcloud artifacts repositories set-cleanup-policies $RepoName `
    --project=$ProjectId `
    --location=$Region `
    --policy=$CleanupPolicy `
    --no-dry-run `
    --quiet
Assert-Ok "set-cleanup-policies"

Write-Host "=== [3/4] Creando Service Account de minimo privilegio '$SaEmail' ===" -ForegroundColor Cyan
$saExists = (gcloud iam service-accounts list --project=$ProjectId --filter="email=$SaEmail" --format="value(email)" --quiet 2>$null) -join ""
if ([string]::IsNullOrWhiteSpace($saExists)) {
    gcloud iam service-accounts create $SaName `
        --display-name="AviPetApp Cloud Run Runtime SA" `
        --project=$ProjectId `
        --quiet
    Assert-Ok "service-accounts create"
    Write-Host "  Service Account creado." -ForegroundColor Green
} else {
    Write-Host "  Service Account ya existe." -ForegroundColor Green
}

Write-Host "=== [4/4] Asignando roles IAM minimos ===" -ForegroundColor Cyan
$roles = @(
    "roles/secretmanager.secretAccessor",
    "roles/logging.logWriter",
    "roles/cloudtrace.agent",
    "roles/run.invoker"
)
foreach ($role in $roles) {
    gcloud projects add-iam-policy-binding $ProjectId `
        --member="serviceAccount:$SaEmail" `
        --role=$role `
        --condition=None `
        --quiet | Out-Null
    Assert-Ok "add-iam-policy-binding $role"
    Write-Host "  [OK] $role" -ForegroundColor Green
}

Write-Host ""
Write-Host "Proyecto '$ProjectId' aprovisionado y listo." -ForegroundColor Green
Write-Host "Siguiente paso: cargar secretos (DB_URL de Neon, APP_KEY, AVI_PROXY_SECRET, etc.) y ejecutar deploy_cloudrun.ps1" -ForegroundColor Cyan
