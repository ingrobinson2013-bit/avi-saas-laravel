<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Almacén durable JSON respaldado por PostgreSQL (tabla `app_json_stores`).
 *
 * Garantiza persistencia en contenedores efímeros (Google Cloud Run) y evita
 * pérdida de pedidos, leads, telemetría o llaves WebPush ante `cache:clear`
 * o reinicios de instancia. Mantiene hidratación automática desde Cache y
 * archivos JSON legacy en `storage/app/private` durante la transición del VPS.
 */
class PersistentJsonStore
{
    private const TABLE = 'app_json_stores';

    private static ?bool $tableReady = null;

    public static function get(string $key, ?string $legacyFile = null, array $default = []): array
    {
        // 1. Fuente primaria durable: PostgreSQL `app_json_stores`
        if (self::hasTable()) {
            try {
                $raw = DB::table(self::TABLE)->where('store_key', $key)->value('payload');
                if ($raw !== null) {
                    if (is_array($raw)) {
                        return $raw;
                    }
                    if (is_string($raw) && $raw !== '') {
                        $decoded = json_decode($raw, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            return $decoded;
                        }
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("PersistentJsonStore: error leyendo '{$key}' en BD: " . $e->getMessage());
            }
        }

        // 2. Fallback / auto-hidratación desde Cache (útil en transición desde Redis)
        try {
            $cached = Cache::get($key);
            if (is_array($cached) && !empty($cached)) {
                self::writeDatabase($key, $cached);
                return $cached;
            }
        } catch (\Throwable $e) {
            Log::warning("PersistentJsonStore: error leyendo '{$key}' en Cache: " . $e->getMessage());
        }

        // 3. Fallback / auto-hidratación desde disco local legacy (VPS)
        if ($legacyFile !== null) {
            try {
                if (Storage::disk('local')->exists($legacyFile)) {
                    $decoded = json_decode((string) Storage::disk('local')->get($legacyFile), true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && !empty($decoded)) {
                        self::writeDatabase($key, $decoded);
                        self::writeCache($key, $decoded);
                        return $decoded;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning("PersistentJsonStore: error leyendo legacy '{$legacyFile}': " . $e->getMessage());
            }
        }

        return $default;
    }

    public static function put(string $key, array $value, ?string $legacyFile = null, bool $pretty = false): bool
    {
        $savedToDb = self::writeDatabase($key, $value);
        self::writeCache($key, $value);

        // Escribir archivo local solo si la BD aún no tiene la tabla o si se solicita explícitamente
        if ($legacyFile !== null && (!$savedToDb || (bool) config('app.write_legacy_json_files', false))) {
            try {
                $flags = JSON_UNESCAPED_UNICODE | ($pretty ? JSON_PRETTY_PRINT : 0);
                Storage::disk('local')->put($legacyFile, (string) json_encode($value, $flags));
            } catch (\Throwable $e) {
                Log::warning("PersistentJsonStore: error escribiendo fallback '{$legacyFile}': " . $e->getMessage());
            }
        }

        return $savedToDb;
    }

    public static function resetTableCheckCache(): void
    {
        self::$tableReady = null;
    }

    private static function hasTable(): bool
    {
        if (self::$tableReady === true) {
            return true;
        }

        try {
            $exists = Schema::hasTable(self::TABLE);
            if ($exists) {
                self::$tableReady = true;
            }
            return $exists;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private static function writeDatabase(string $key, array $value): bool
    {
        if (!self::hasTable()) {
            return false;
        }

        try {
            $encoded = json_encode($value, JSON_UNESCAPED_UNICODE);
            if ($encoded === false) {
                return false;
            }

            $now = now();
            DB::table(self::TABLE)->upsert(
                [[
                    'store_key' => $key,
                    'payload' => $encoded,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['store_key'],
                ['payload', 'updated_at']
            );

            return true;
        } catch (\Throwable $e) {
            Log::warning("PersistentJsonStore: error guardando '{$key}' en BD: " . $e->getMessage());
            return false;
        }
    }

    private static function writeCache(string $key, array $value): void
    {
        try {
            Cache::forever($key, $value);
        } catch (\Throwable $e) {
            // No bloquear si el backend de caché falla temporalmente
        }
    }
}
