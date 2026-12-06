<#
.SYNOPSIS
  Crea los 3 Cloud Run Jobs + 3 Cloud Scheduler jobs diarios (100% gratis en Always Free)
  que reemplazan `routes/console.php` en zona horaria America/Bogota.
#>
param(
    [string]$ProjectId = "avipetapp",
    [string]$Region    = "us-central1",
    [string]$Service   = "avi-app"
)

$ErrorActionPreference = "Continue"
$env:CLOUDSDK_METRICS_ENVIRONMENT = (@($env:CLOUDSDK_METRICS_ENVIRONMENT, 'datacloud.antigravity') | Where-Object { $_ }) -join ' '

function Assert-Ok([string]$Step) {
    if ($LASTEXITCODE -ne 0) { throw "Fallo comando gcloud en: $Step (exit $LASTEXITCODE)" }
}

$SaEmail = "avipetapp-run-sa@$ProjectId.iam.gserviceaccount.com"
$ImageUri = gcloud run services describe $Service --project=$ProjectId --region=$Region --format="value(spec.template.spec.containers[0].image)" --quiet

if ([string]::IsNullOrWhiteSpace($ImageUri)) {
    Write-Host "ERROR: Despliega primero '$Service' con deploy_cloudrun.ps1." -ForegroundColor Red
    exit 1
}

$existingSecrets = @(
    (gcloud secrets list --project=$ProjectId --format="value(name)" --quiet 2>$null) -split "`r?`n" |
    Where-Object { $_ -ne "" } |
    ForEach-Object { ($_ -split '/')[-1].Trim() }
)
$secretBindings = @("APP_KEY=avi-app-key:latest", "DB_URL=avi-db-url-prod:latest", "AVI_PROXY_SECRET=avi-proxy-secret:latest")
foreach ($pair in @(
    @("avi-gemini-api-key","GEMINI_API_KEY"),
    @("avi-mail-password","MAIL_PASSWORD"),
    @("avi-google-search-key","GOOGLE_SEARCH_API_KEY"),
    @("avi-r2-access-key","CLOUDFLARE_R2_ACCESS_KEY_ID"),
    @("avi-r2-secret-key","CLOUDFLARE_R2_SECRET_ACCESS_KEY"),
    @("avi-whatsapp-token","WHATSAPP_TOKEN")
)) {
    if ($existingSecrets -contains $pair[0]) { $secretBindings += "$($pair[1])=$($pair[0]):latest" }
}
$secretsArg = $secretBindings -join ","

$envVars = "APP_NAME=AviPetApp,APP_ENV=production,APP_DEBUG=false,APP_URL=https://avipetapp.com,APP_BASE_DOMAIN=avipetapp.com,LOG_CHANNEL=stderr,DB_CONNECTION=pgsql,DB_SSLMODE=require,DB_EMULATE_PREPARES=false,SESSION_DRIVER=database,CACHE_STORE=database,QUEUE_CONNECTION=sync,FASTAPI_AI_URL=disabled,MAIL_MAILER=smtp,MAIL_HOST=smtp.resend.com,MAIL_PORT=587,MAIL_USERNAME=resend,MAIL_ENCRYPTION=tls,MAIL_FROM_ADDRESS=contacto@avipetapp.com"

$jobs = @(
    @{
        Name     = "avi-cron-expiring"
        Schedule = "0 6 * * *"
        Timeout  = "600s"
        Args     = "php,/var/www/html/artisan,avi:check-expiring-subscriptions,--days=7"
        Desc     = "Auditoria diaria de suscripciones proximas a vencer (6:00 AM Bogota)"
    },
    @{
        Name     = "avi-cron-reminders"
        Schedule = "30 8 * * *"
        Timeout  = "600s"
        Args     = "php,/var/www/html/artisan,avi:send-preventive-reminders"
        Desc     = "Alertas preventivas de vacunas y desparasitaciones (8:30 AM Bogota)"
    },
    @{
        Name     = "avi-cron-prospectos"
        Schedule = "0 9 * * *"
        Timeout  = "1200s"
        Args     = "php,/var/www/html/artisan,avi:prospectos-scan-and-send,--limit=50,--scan"
        Desc     = "Prospeccion automatica B2B veterinarias (9:00 AM Bogota)"
    }
)

foreach ($j in $jobs) {
    Write-Host "=== Configurando Job '$($j.Name)' ($($j.Schedule) America/Bogota) ===" -ForegroundColor Cyan
    gcloud run jobs deploy $j.Name `
        --project=$ProjectId `
        --region=$Region `
        --image=$ImageUri `
        --service-account=$SaEmail `
        --network=avipetapp-vpc `
        --subnet=avipetapp-subnet-usc1 `
        --vpc-egress=private-ranges-only `
        --memory=512Mi `
        --cpu=1 `
        --task-timeout=$($j.Timeout) `
        --max-retries=0 `
        --args=$($j.Args) `
        --set-env-vars="$envVars" `
        --set-secrets="$secretsArg" `
        --quiet
    Assert-Ok "run jobs deploy $($j.Name)"

    $schedUri = "https://$Region-run.googleapis.com/apis/run.googleapis.com/v1/namespaces/$ProjectId/jobs/$($j.Name):run"
    $exists = (gcloud scheduler jobs list --project=$ProjectId --location=$Region --filter="name~/$($j.Name)-sched$" --format="value(name)" --quiet 2>$null) -join ""

    if ([string]::IsNullOrWhiteSpace($exists)) {
        gcloud scheduler jobs create http "$($j.Name)-sched" `
            --project=$ProjectId `
            --location=$Region `
            --schedule="$($j.Schedule)" `
            --time-zone="America/Bogota" `
            --uri="$schedUri" `
            --http-method=POST `
            --oauth-service-account-email=$SaEmail `
            --description="$($j.Desc)" `
            --quiet
        Assert-Ok "scheduler create $($j.Name)-sched"
    } else {
        gcloud scheduler jobs update http "$($j.Name)-sched" `
            --project=$ProjectId `
            --location=$Region `
            --schedule="$($j.Schedule)" `
            --time-zone="America/Bogota" `
            --uri="$schedUri" `
            --http-method=POST `
            --oauth-service-account-email=$SaEmail `
            --description="$($j.Desc)" `
            --quiet
        Assert-Ok "scheduler update $($j.Name)-sched"
    }
    Write-Host "  [OK] $($j.Name)-sched listo." -ForegroundColor Green
}

Write-Host ""
Write-Host "Los 3 crons diarios quedaron programados (dentro del tope de 3 jobs gratis de Cloud Scheduler)." -ForegroundColor Green
