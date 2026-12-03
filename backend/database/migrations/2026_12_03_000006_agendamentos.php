<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Agendamento de servicos e token da agenda assinavel da loja. Idempotente e blindada. */
return new class extends Migration
{
    public function up(): void
    {
        $this->tentar('token', function () {
            if (Schema::hasTable('empresas') && ! Schema::hasColumn('empresas', 'agenda_token')) {
                Schema::table('empresas', function (Blueprint $table) {
                    $table->string('agenda_token', 64)->nullable()->unique();
                });
            }
        });

        $this->tentar('tabela', function () {
            if (Schema::hasTable('agendamentos') || ! Schema::hasTable('empresas')) {
                return;
            }

            Schema::create('agendamentos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('produto_id')->nullable()->constrained('produtos')->nullOnDelete();
                $table->timestamp('inicio');
                $table->timestamp('fim');
                $table->string('status', 12)->default('confirmado');
                $table->timestamps();

                $table->index(['empresa_id', 'inicio']);
                $table->index(['user_id', 'inicio']);
            });
        });

        // Indice parcial: reservas canceladas nao seguram o horario (SQLite e PostgreSQL aceitam).
        $this->tentar('indice', function () {
            if (Schema::hasTable('agendamentos')) {
                DB::statement("CREATE UNIQUE INDEX IF NOT EXISTS agendamentos_horario_unico ON agendamentos (empresa_id, inicio) WHERE status = 'confirmado'");
            }
        });
    }

    public function down(): void
    {
        // Mantem os agendamentos.
    }

    private function tentar(string $etapa, callable $fazer): void
    {
        try {
            $fazer();
        } catch (\Throwable $e) {
            Log::warning("agendamentos ({$etapa}) falhou: " . $e->getMessage());
        }
    }
};
