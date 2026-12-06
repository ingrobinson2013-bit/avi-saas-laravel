<?php

namespace App\Console\Commands;

use App\Services\PersistentJsonStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ImportLegacyJsonStateCommand extends Command
{
    protected $signature = 'avi:import-json-state
        {--dir= : Directorio con archivos *.json exportados del VPS (por defecto storage/app/private)}
        {--dry-run : Muestra qué se importaría sin escribir en PostgreSQL}
        {--overwrite : Reemplaza el contenido existente en lugar de fusionar sin duplicados}';

    protected $description = 'Importa archivos JSON legacy del VPS (BioLab y WebPush) a PostgreSQL (app_json_stores / biolab_finance_settings).';

    public function handle(): int
    {
        $dir = rtrim((string) ($this->option('dir') ?: storage_path('app/private')), '/\\');
        $dryRun = (bool) $this->option('dry-run');
        $overwrite = (bool) $this->option('overwrite');

        if (!is_dir($dir)) {
            $this->error("Directorio no encontrado: {$dir}");
            return self::FAILURE;
        }

        if (!Schema::hasTable('app_json_stores')) {
            $this->error("La tabla 'app_json_stores' no existe. Ejecuta primero: php artisan migrate --force");
            return self::FAILURE;
        }

        $this->info("Escaneando respaldos JSON en: {$dir}" . ($dryRun ? ' [DRY-RUN]' : ''));

        $this->importList(
            file: "{$dir}/biolab_orders.json",
            storeKey: 'biolab_orders_cache',
            uniqueField: 'order_code',
            label: 'Pedidos BioLab',
            dryRun: $dryRun,
            overwrite: $overwrite
        );

        $this->importList(
            file: "{$dir}/biolab_leads.json",
            storeKey: 'biolab_leads_cache',
            uniqueField: 'customer_phone',
            label: 'Carritos abandonados / Leads BioLab',
            dryRun: $dryRun,
            overwrite: $overwrite,
            maxItems: 500
        );

        $this->importTelemetry("{$dir}/biolab_telemetry.json", $dryRun, $overwrite);
        $this->importVapid("{$dir}/biolab_vapid.json", $dryRun, $overwrite);

        $this->importList(
            file: "{$dir}/biolab_push_subscriptions.json",
            storeKey: 'biolab_push_subscriptions_v1',
            uniqueField: 'endpoint',
            label: 'Suscripciones WebPush',
            dryRun: $dryRun,
            overwrite: $overwrite,
            maxItems: 20
        );

        $this->importFinanceConfig("{$dir}/biolab_finance_config.json", $dryRun, $overwrite);

        $this->newLine();
        $this->info($dryRun ? 'Simulación finalizada (sin cambios).' : 'Importación completada exitosamente.');

        return self::SUCCESS;
    }

    private function readJson(string $file): ?array
    {
        if (!is_file($file)) {
            $this->line("  - Omitido (no existe): " . basename($file));
            return null;
        }

        $decoded = json_decode((string) file_get_contents($file), true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            $this->warn("  ! JSON inválido en " . basename($file) . ': ' . json_last_error_msg());
            return null;
        }

        return $decoded;
    }

    private function importList(
        string $file,
        string $storeKey,
        string $uniqueField,
        string $label,
        bool $dryRun,
        bool $overwrite,
        ?int $maxItems = null
    ): void {
        $incoming = $this->readJson($file);
        if ($incoming === null) {
            return;
        }

        $existing = $overwrite ? [] : PersistentJsonStore::get($storeKey, null, []);
        $seen = [];
        $merged = [];

        foreach (array_merge($existing, $incoming) as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = (string) ($item[$uniqueField] ?? '');
            if ($id !== '') {
                if (isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;
            }
            $merged[] = $item;
        }

        if ($maxItems !== null && count($merged) > $maxItems) {
            $merged = array_slice($merged, 0, $maxItems);
        }

        $this->line("  + {$label}: archivo=" . count($incoming) . ", existentes=" . count($existing) . ", final=" . count($merged));
        if (!$dryRun) {
            PersistentJsonStore::put($storeKey, $merged);
        }
    }

    private function importTelemetry(string $file, bool $dryRun, bool $overwrite): void
    {
        $incoming = $this->readJson($file);
        if ($incoming === null) {
            return;
        }

        $existing = $overwrite ? [] : PersistentJsonStore::get('biolab_telemetry_sessions', null, []);
        $merged = array_merge($incoming, $existing);
        if (count($merged) > 500) {
            $merged = array_slice($merged, -500, 500, true);
        }

        $this->line('  + Telemetría BioLab: archivo=' . count($incoming) . ', final=' . count($merged));
        if (!$dryRun) {
            PersistentJsonStore::put('biolab_telemetry_sessions', $merged);
        }
    }

    private function importVapid(string $file, bool $dryRun, bool $overwrite): void
    {
        $incoming = $this->readJson($file);
        if ($incoming === null) {
            return;
        }

        if (empty($incoming['publicKey']) || empty($incoming['privatePem'])) {
            $this->warn('  ! biolab_vapid.json no contiene publicKey/privatePem válidos.');
            return;
        }

        $existing = PersistentJsonStore::get('biolab_vapid_keys_v1', null, []);
        if (!$overwrite && !empty($existing['publicKey']) && !empty($existing['privatePem'])) {
            $this->line('  = Llaves VAPID: ya existen en BD (usa --overwrite para reemplazar).');
            return;
        }

        $this->line('  + Llaves VAPID WebPush: listas para importar.');
        if (!$dryRun) {
            PersistentJsonStore::put('biolab_vapid_keys_v1', $incoming);
        }
    }

    private function importFinanceConfig(string $file, bool $dryRun, bool $overwrite): void
    {
        $incoming = $this->readJson($file);
        if ($incoming === null) {
            return;
        }

        if (!Schema::hasTable('biolab_finance_settings')) {
            $this->warn("  ! Tabla 'biolab_finance_settings' no existe; se omite biolab_finance_config.json.");
            return;
        }

        $exists = DB::table('biolab_finance_settings')->where('setting_key', 'dermo_gut_250g')->exists();
        if ($exists && !$overwrite) {
            $this->line('  = Config financiera BioLab: ya existe en BD (usa --overwrite para reemplazar).');
            return;
        }

        $this->line('  + Config financiera BioLab (dermo_gut_250g): lista para importar.');
        if (!$dryRun) {
            DB::table('biolab_finance_settings')->updateOrInsert(
                ['setting_key' => 'dermo_gut_250g'],
                [
                    'payload' => json_encode($incoming, JSON_UNESCAPED_UNICODE),
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
