<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Sem transação: no pg uma falha capturada deixaria o restante abortado.
    public $withinTransaction = false;

    public function up(): void
    {
        try {
            Schema::table('empresas', fn (Blueprint $table) => $table->string('cnpj')->nullable()->change());
            DB::table('empresas')->where('cnpj', '')->update(['cnpj' => null]);
        } catch (\Throwable $e) {
            Log::warning('CNPJ opcional não aplicado', ['error' => $e->getMessage()]);
        }
    }

    public function down(): void
    {
    }
};
