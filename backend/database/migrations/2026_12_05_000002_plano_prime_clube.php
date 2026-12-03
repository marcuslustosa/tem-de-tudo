<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Nome exibido do plano acompanha a marca Prime Clube; a chave interna 'winvo' continua. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('subscription_plans')) {
                DB::table('subscription_plans')->where('name', 'winvo')->update(['display_name' => 'Prime Clube', 'updated_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('plano_prime_clube falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        try {
            if (Schema::hasTable('subscription_plans')) {
                DB::table('subscription_plans')->where('name', 'winvo')->update(['display_name' => 'Winvo', 'updated_at' => now()]);
            }
        } catch (\Throwable $e) {
            Log::warning('plano_prime_clube (down) falhou: ' . $e->getMessage());
        }
    }
};
