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
            if (!Schema::hasTable('configuracoes_plataforma')) {
                Schema::create('configuracoes_plataforma', function (Blueprint $table) {
                    $table->string('chave', 60)->primary();
                    $table->text('valor');
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('configuracoes_plataforma nao criada', ['erro' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes_plataforma');
    }
};
