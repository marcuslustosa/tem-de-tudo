<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Cor opcional (#RRGGBB) usada na pagina da loja quando ela nao tem capa. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (! Schema::hasTable('empresas') || Schema::hasColumn('empresas', 'cor_marca')) {
                return;
            }

            Schema::table('empresas', function (Blueprint $table) {
                $table->string('cor_marca', 7)->nullable();
            });
        } catch (\Throwable $e) {
            Log::warning('empresas.cor_marca falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        try {
            if (Schema::hasTable('empresas') && Schema::hasColumn('empresas', 'cor_marca')) {
                Schema::table('empresas', fn (Blueprint $table) => $table->dropColumn('cor_marca'));
            }
        } catch (\Throwable $e) {
            Log::warning('empresas.cor_marca (down) falhou: ' . $e->getMessage());
        }
    }
};
