<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Plano unico de R$ 79/mes e campo reservado para a taxa de entrega (sem cobranca nesta fase). */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (! Schema::hasTable('subscription_plans')) {
                return;
            }

            if (! Schema::hasColumn('subscription_plans', 'taxa_entrega_centavos')) {
                Schema::table('subscription_plans', function (Blueprint $table) {
                    $table->unsignedInteger('taxa_entrega_centavos')->default(0);
                });
            }

            if (DB::table('subscription_plans')->where('name', 'winvo')->exists()) {
                return;
            }

            DB::table('subscription_plans')->insert([
                'name' => 'winvo',
                'display_name' => 'Winvo',
                'description' => 'Vitrine por localização, fidelidade, promoções e agenda para a sua loja',
                'monthly_price_cents' => 7900,
                'features' => json_encode([
                    'Sua loja no mapa e na busca por perto',
                    'Fidelidade, bônus e promoções',
                    'Agenda de serviços',
                    'Clientes ilimitados',
                    'Relatório de visibilidade da loja',
                ], JSON_UNESCAPED_UNICODE),
                'taxa_entrega_centavos' => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('plano_winvo_79 falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Mantem o plano: ha empresas que podem estar assinando.
    }
};
