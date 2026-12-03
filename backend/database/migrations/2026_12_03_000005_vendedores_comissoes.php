<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Vinculo loja-vendedor, codigo de indicacao do vendedor e comissoes por loja ativada. */
return new class extends Migration
{
    public function up(): void
    {
        $this->tentar('empresas', function () {
            if (Schema::hasTable('empresas') && ! Schema::hasColumn('empresas', 'revenda_id')) {
                Schema::table('empresas', function (Blueprint $table) {
                    $table->unsignedBigInteger('revenda_id')->nullable()->index();
                });
            }
        });

        $this->tentar('users', function () {
            if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'codigo_indicacao')) {
                Schema::table('users', function (Blueprint $table) {
                    $table->string('codigo_indicacao', 12)->nullable()->unique();
                });
            }
        });

        $this->tentar('comissoes', function () {
            if (Schema::hasTable('comissoes') || ! Schema::hasTable('empresas')) {
                return;
            }

            Schema::create('comissoes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('revenda_id')->index();
                $table->foreignId('empresa_id')->unique()->constrained('empresas')->cascadeOnDelete();
                $table->unsignedInteger('valor_centavos');
                $table->string('status', 10)->default('pendente');
                $table->string('competencia', 7)->index();
                $table->timestamps();
            });
        });

        $this->tentar('vinculo-antigo', function () {
            if (Schema::hasColumn('empresas', 'revenda_id') && Schema::hasColumn('empresas', 'created_by') && Schema::hasColumn('users', 'perfil')) {
                DB::table('empresas')
                    ->whereNull('revenda_id')
                    ->whereIn('created_by', DB::table('users')->where('perfil', 'revenda')->select('id'))
                    ->update(['revenda_id' => DB::raw('created_by')]);
            }
        });
    }

    public function down(): void
    {
        // Mantem os dados de vendas.
    }

    private function tentar(string $etapa, callable $fazer): void
    {
        try {
            $fazer();
        } catch (\Throwable $e) {
            Log::warning("vendedores_comissoes ({$etapa}) falhou: " . $e->getMessage());
        }
    }
};
