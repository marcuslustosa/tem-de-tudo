<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Coordenadas das lojas para a busca "perto de voce". Idempotente e blindada. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (! Schema::hasTable('empresas')) {
                return;
            }

            Schema::table('empresas', function (Blueprint $table) {
                if (! Schema::hasColumn('empresas', 'latitude')) {
                    $table->decimal('latitude', 10, 7)->nullable();
                }
                if (! Schema::hasColumn('empresas', 'longitude')) {
                    $table->decimal('longitude', 10, 7)->nullable();
                }
            });

            Schema::table('empresas', function (Blueprint $table) {
                $table->index(['latitude', 'longitude'], 'idx_empresas_lat_lng');
            });
        } catch (\Throwable $e) {
            Log::warning('empresas_localizacao falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Mantem as coordenadas ja gravadas.
    }
};
