<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Contagem anonima de visualizacoes, toques no WhatsApp e pedidos de rota por loja. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('empresa_eventos') || ! Schema::hasTable('empresas')) {
                return;
            }

            Schema::create('empresa_eventos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
                $table->string('tipo', 20);
                $table->timestamp('created_at')->useCurrent();

                $table->index(['empresa_id', 'tipo', 'created_at'], 'idx_empresa_eventos_resumo');
                $table->index('created_at');
            });
        } catch (\Throwable $e) {
            Log::warning('empresa_eventos falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Mantem o historico.
    }
};
