<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tablas requeridas para operar sin Redis ni disco local en Google Cloud Run:
     * - sessions (SESSION_DRIVER=database)
     * - cache y cache_locks (CACHE_STORE=database)
     * - app_json_stores (almacén durable JSONB para pedidos/leads/telemetría BioLab y llaves WebPush)
     */
    public function up(): void
    {
        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }

        if (!Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration')->index();
            });
        }

        if (!Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration')->index();
            });
        }

        if (!Schema::hasTable('app_json_stores')) {
            $isPgsql = DB::getDriverName() === 'pgsql';
            Schema::create('app_json_stores', function (Blueprint $table) use ($isPgsql) {
                $table->string('store_key', 120)->primary();
                if ($isPgsql) {
                    $table->jsonb('payload');
                } else {
                    $table->longText('payload');
                }
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_json_stores');
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
    }
};
