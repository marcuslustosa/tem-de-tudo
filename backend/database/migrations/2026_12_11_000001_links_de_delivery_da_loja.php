<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['link_ifood', 'link_99food', 'link_keeta'] as $coluna) {
            try {
                if (Schema::hasTable('empresas') && ! Schema::hasColumn('empresas', $coluna)) {
                    Schema::table('empresas', fn (Blueprint $table) => $table->string($coluna, 500)->nullable());
                }
            } catch (\Throwable $e) {
                Log::warning("Migration links_de_delivery_da_loja ({$coluna}): " . $e->getMessage());
            }
        }
    }

    public function down(): void
    {
    }
};
