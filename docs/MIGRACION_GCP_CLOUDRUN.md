# Guía de Migración Sin Caída: VPS Easypanel → 100% Google Cloud (`avipetapp`)

Arquitectura **100% GCP (~$0 USD/mes, sin cuentas externas ni límite de horas)**, en proyecto propio **`avipetapp`** separado de `rn-voltcheck-ai-2026`:

- **App producción y staging:** Google Cloud Run Gen 2 (`avi-app` y `avi-staging`, `us-central1`)
- **Runtime:** Laravel 12 + **FrankenPHP** (servidor Caddy en Go + PHP 8.3 embebido, `Dockerfile.cloudrun`)
- **Base de datos PostgreSQL 17:** bases aisladas `avi_saas` y `avi_saas_staging` (usuario `avi_user` sin `SUPERUSER`, máx. 40 conexiones) dentro de `voltcheck-pg17-free` (`10.128.0.2:5432`, **24 GB libres**, **2 GB swap**)
- **Red privada ($0):** VPC custom `avipetapp-vpc` (`10.42.0.0/24`) ↔ `rn-voltcheck-ai-2026/default` vía **VPC Peering (`ACTIVE`)** + **Direct VPC Egress** + regla firewall `allow-avipetapp-pg17` (solo `10.42.0.0/24 -> tcp:5432`, TLS obligatorio `hostssl`)
- **Respaldos automáticos PG17 ($0):** `pg_dump` cada 6 h → `gs://avipetapp-pg17-backups/pg17/` (retención 14 días, bucket privado) + snapshots diarios de la VM
- **Sesiones, caché y estado BioLab/WebPush:** PostgreSQL (`sessions`, `cache`, `cache_locks`, `app_json_stores`) — **sin Redis**
- **Microservicio IA (`avi-ai`):** eliminado (las 3 reglas de edad se absorbieron en `FastApiClient.php`)
- **Dominios (`avipetapp.com`, `*.avipetapp.com`, `biolab.avipetapp.com` y custom):** Cloudflare Worker `avipetapp-router` (`infra/cloudflare-worker/worker.js`)
- **Crons diarios (3):** Cloud Scheduler (3 jobs gratis) → Cloud Run Jobs (`America/Bogota`)
- **Imágenes / archivos:** Cloudflare R2 (`avi-plan-assets`, sin cambios)

---

## Paso 1 — Respaldar el VPS actual (solo lectura, sin apagar nada)

Desde **PowerShell** en tu PC:

```powershell
mkdir d:\NODIA\avi-saas-laravel\backups -Force
scp .\scripts\gcp\backup_vps_easypanel.sh root@72.60.112.240:/root/
ssh root@72.60.112.240 "sed -i 's/\r$//' /root/backup_vps_easypanel.sh && bash /root/backup_vps_easypanel.sh"
scp root@72.60.112.240:/root/avi_migration_backup_*.tar.gz d:\NODIA\avi-saas-laravel\backups\
```

Descomprime el archivo dentro de `backups\`:

```powershell
tar -xzf .\backups\avi_migration_backup_<FECHA>.tar.gz -C .\backups\
```

> `/backups/` está excluido en `.gitignore` y `.gcloudignore`.

---

## Paso 2 — Restaurar PostgreSQL 17 en GCP (por túnel cifrado IAP)

```powershell
.\scripts\gcp\restore_to_gcp_pg17.ps1 -BackupDir .\backups\avi_migration_backup_<FECHA>
```

*(No requiere `pg_restore` ni Docker en Windows; tampoco abre el puerto `5432` a internet ni toca `voltcheck_production`.)*

---

## Paso 3 — Cargar secretos desde el `.env` respaldado del VPS

```powershell
.\scripts\gcp\set_secrets.ps1 -EnvFile .\backups\avi_migration_backup_<FECHA>\prod_env_backup.env
```

*(Los secretos `avi-db-url-prod`, `avi-db-url-staging` y `avi-proxy-secret` ya están guardados en Secret Manager de `avipetapp`.)*

---

## Paso 4 — Desplegar en Cloud Run + importar estado BioLab/WebPush + 3 crons

```powershell
# Reusa la imagen FrankenPHP ya compilada (`bootstrap`) y ejecuta migraciones
.\scripts\gcp\deploy_cloudrun.ps1 -Environment prod -SkipBuild -ImageTag bootstrap -RunMigrations

# Importa pedidos, leads, telemetría BioLab y llaves WebPush en `app_json_stores`
.\scripts\gcp\restore_to_gcp_pg17.ps1 -BackupDir .\backups\avi_migration_backup_<FECHA> -OnlyJsonState

# Programa los 3 crons diarios gratis (America/Bogota)
.\scripts\gcp\setup_cron_jobs.ps1
```

---

## Paso 5 — Desplegar Cloudflare Worker y cortar tráfico DNS

El MCP oficial de Cloudflare ya está conectado (`avipetapp.com`, zona `3d7ade1a96c02746f1a00097df6483f7`), así que el despliegue de `avipetapp-router` y la activación de las rutas `avipetapp.com/*` y `*.avipetapp.com/*` se ejecutan en segundos sin perder tráfico.

### Validación final antes de cancelar el VPS KVM en Hostinger
- [ ] `https://avipetapp.com/health/deep` → `{"status":"healthy","database":"connected","state_store":"ready"}`
- [ ] `https://avipetapp.com` y `https://avipetapp.com/super-admin`
- [ ] `https://biolab.avipetapp.com/dermo-gut-superboost` y `/biolab/pedidos?pin=2026` (pedidos/leads históricos intactos)
- [ ] `https://vet-pet-patitas.avipetapp.com` (branding, logo y `/clinic-favicon.webp`)
- [ ] **Rollback inmediato:** desactivar las 2 *Worker Routes* en Cloudflare devuelve el tráfico al VPS `72.60.112.240` al instante.
- [ ] **Correo `contacto@avipetapp.com`:** vive en Hostinger Email (`mx1/mx2.hostinger.com`) y Resend, NO en el VPS. Al cancelar, desactivar **únicamente** el plan **VPS KVM** (manteniendo dominio y correo).
- [ ] Tras 48 h estables, rotar las credenciales fallback de Cloudflare R2 en `config/filesystems.php`.
