<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Inicio e fim com hora (UTC), envio agendado e textos opcionais da campanha. */
return new class extends Migration
{
    private const COLUNAS = ['inicio_em', 'fim_em', 'envio_agendado_em', 'texto_curto', 'destaque', 'linha_inferior'];

    public function up(): void
    {
        try {
            if (! Schema::hasTable('promocoes')) {
                return;
            }

            Schema::table('promocoes', function (Blueprint $table) {
                if (! Schema::hasColumn('promocoes', 'inicio_em')) {
                    $table->timestamp('inicio_em')->nullable();
                }
                if (! Schema::hasColumn('promocoes', 'fim_em')) {
                    $table->timestamp('fim_em')->nullable();
                }
                if (! Schema::hasColumn('promocoes', 'envio_agendado_em')) {
                    $table->timestamp('envio_agendado_em')->nullable();
                }
                if (! Schema::hasColumn('promocoes', 'texto_curto')) {
                    $table->string('texto_curto', 60)->nullable();
                }
                if (! Schema::hasColumn('promocoes', 'destaque')) {
                    $table->string('destaque', 40)->nullable();
                }
                if (! Schema::hasColumn('promocoes', 'linha_inferior')) {
                    $table->string('linha_inferior', 120)->nullable();
                }
            });

            Schema::table('promocoes', function (Blueprint $table) {
                $table->index('inicio_em', 'idx_promocoes_inicio_em');
            });
        } catch (\Throwable $e) {
            Log::warning('promocoes horario falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        try {
            if (! Schema::hasTable('promocoes')) {
                return;
            }

            Schema::table('promocoes', function (Blueprint $table) {
                try {
                    $table->dropIndex('idx_promocoes_inicio_em');
                } catch (\Throwable $e) {
                    // indice ja removido
                }
            });

            $existentes = array_values(array_filter(self::COLUNAS, fn (string $c) => Schema::hasColumn('promocoes', $c)));

            if ($existentes !== []) {
                Schema::table('promocoes', fn (Blueprint $table) => $table->dropColumn($existentes));
            }
        } catch (\Throwable $e) {
            Log::warning('promocoes horario (down) falhou: ' . $e->getMessage());
        }
    }
};
