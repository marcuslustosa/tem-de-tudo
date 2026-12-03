<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Login pelo Facebook (users.facebook_id) e pedidos do cardapio (pedidos e pedido_itens). */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'facebook_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('facebook_id', 64)->nullable()->unique();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('users.facebook_id falhou: ' . $e->getMessage());
        }

        try {
            if (! Schema::hasTable('pedidos')) {
                Schema::create('pedidos', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
                    $table->foreignId('cliente_id')->constrained('users')->cascadeOnDelete();
                    $table->string('status', 20)->default('recebido');
                    $table->unsignedInteger('total_centavos')->default(0);
                    $table->string('observacao', 280)->nullable();
                    $table->timestamps();
                    $table->index(['empresa_id', 'created_at'], 'idx_pedidos_empresa_data');
                    $table->index(['cliente_id', 'created_at'], 'idx_pedidos_cliente_data');
                });
            }
        } catch (\Throwable $e) {
            Log::warning('pedidos falhou: ' . $e->getMessage());
        }

        try {
            if (! Schema::hasTable('pedido_itens')) {
                Schema::create('pedido_itens', function (Blueprint $table) {
                    $table->id();
                    $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
                    $table->foreignId('produto_id')->nullable()->constrained('produtos')->nullOnDelete();
                    $table->string('nome');
                    $table->unsignedInteger('preco_centavos');
                    $table->unsignedSmallInteger('quantidade');
                    $table->timestamps();
                });
            }
        } catch (\Throwable $e) {
            Log::warning('pedido_itens falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        try {
            Schema::dropIfExists('pedido_itens');
            Schema::dropIfExists('pedidos');
            if (Schema::hasTable('users') && Schema::hasColumn('users', 'facebook_id')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropUnique(['facebook_id']);
                    $table->dropColumn('facebook_id');
                });
            }
        } catch (\Throwable $e) {
            Log::warning('facebook_e_pedidos (down) falhou: ' . $e->getMessage());
        }
    }
};
