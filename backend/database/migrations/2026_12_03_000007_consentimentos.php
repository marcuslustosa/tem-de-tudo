<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Historico versionado de aceites (termos, privacidade e localizacao) por pessoa. */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (Schema::hasTable('consentimentos') || ! Schema::hasTable('users')) {
                return;
            }

            Schema::create('consentimentos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('tipo', 20);
                $table->string('versao', 20);
                $table->timestamp('aceito_em');
                $table->timestamps();

                $table->unique(['user_id', 'tipo', 'versao']);
            });
        } catch (\Throwable $e) {
            Log::warning('consentimentos falhou: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Mantem o historico de aceites.
    }
};
