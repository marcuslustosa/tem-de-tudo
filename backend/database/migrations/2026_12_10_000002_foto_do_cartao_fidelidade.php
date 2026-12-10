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
            if (Schema::hasTable('cartoes_fidelidade') && ! Schema::hasColumn('cartoes_fidelidade', 'imagem')) {
                Schema::table('cartoes_fidelidade', fn (Blueprint $table) => $table->string('imagem', 2048)->nullable());
            }
        } catch (\Throwable $e) {
            Log::warning('Migration foto_do_cartao_fidelidade: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
    }
};
