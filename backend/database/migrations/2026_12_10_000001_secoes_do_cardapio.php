<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('empresas') && ! Schema::hasColumn('empresas', 'secoes_cardapio')) {
                Schema::table('empresas', fn (Blueprint $table) => $table->text('secoes_cardapio')->nullable());
            }
        } catch (\Throwable $e) {
            Log::warning('Migration secoes_cardapio: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
    }
};
