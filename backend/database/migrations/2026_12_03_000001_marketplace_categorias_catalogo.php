<?php

use App\Support\CategoriaPorTexto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Categorias em arvore (30 iniciais), produto/servico no catalogo e horarios de funcionamento.
 * Idempotente e blindada: nunca lanca, para nao derrubar o deploy.
 */
return new class extends Migration
{
    private const CATEGORIAS = [
        ['restaurantes', 'Restaurantes', 'restaurant', 'produto'],
        ['lanchonetes-e-hamburguerias', 'Lanchonetes e hamburguerias', 'lunch_dining', 'produto'],
        ['pizzarias', 'Pizzarias', 'local_pizza', 'produto'],
        ['padarias', 'Padarias', 'bakery_dining', 'produto'],
        ['cafeterias', 'Cafeterias', 'local_cafe', 'produto'],
        ['docerias-e-sorveterias', 'Docerias e sorveterias', 'icecream', 'produto'],
        ['bares-e-conveniencias', 'Bares e conveniências', 'local_bar', 'produto'],
        ['mercados-e-hortifruti', 'Mercados e hortifruti', 'shopping_cart', 'produto'],
        ['acougues-e-peixarias', 'Açougues e peixarias', 'kebab_dining', 'produto'],
        ['farmacias', 'Farmácias', 'local_pharmacy', 'produto'],
        ['moda-e-acessorios', 'Moda e acessórios', 'checkroom', 'produto'],
        ['calcados', 'Calçados', 'shopping_bag', 'produto'],
        ['eletronicos-e-celulares', 'Eletrônicos e celulares', 'devices', 'ambos'],
        ['casa-e-decoracao', 'Casa e decoração', 'chair', 'produto'],
        ['material-de-construcao', 'Material de construção', 'construction', 'produto'],
        ['papelaria-e-livraria', 'Papelaria e livraria', 'menu_book', 'produto'],
        ['floriculturas-e-presentes', 'Floriculturas e presentes', 'local_florist', 'produto'],
        ['saloes-e-barbearias', 'Salões e barbearias', 'content_cut', 'servico'],
        ['estetica-e-spa', 'Estética e spa', 'spa', 'servico'],
        ['clinicas-e-consultorios', 'Clínicas e consultórios', 'medical_services', 'servico'],
        ['dentistas', 'Dentistas', 'dentistry', 'servico'],
        ['academias-e-esportes', 'Academias e esportes', 'fitness_center', 'ambos'],
        ['pet-shops-e-veterinarios', 'Pet shops e veterinários', 'pets', 'ambos'],
        ['oticas', 'Óticas', 'visibility', 'ambos'],
        ['postos-de-combustivel', 'Postos de combustível', 'local_gas_station', 'ambos'],
        ['oficinas-e-autopecas', 'Oficinas e autopeças', 'build', 'ambos'],
        ['lava-jato', 'Lava-jato', 'local_car_wash', 'servico'],
        ['corretores-e-imobiliarias', 'Corretores e imobiliárias', 'home_work', 'servico'],
        ['reparos-e-manutencao', 'Reparos e manutenção', 'handyman', 'servico'],
        ['educacao-e-cursos', 'Educação e cursos', 'school', 'servico'],
    ];

    public function up(): void
    {
        $this->tentar('colunas', fn () => $this->colunas());
        $this->tentar('horarios', fn () => $this->horarios());
        $this->tentar('categorias', fn () => $this->categorias());
        $this->tentar('empresas', fn () => $this->vincularEmpresas());
    }

    public function down(): void
    {
        // Mantem os dados: remover as categorias novas quebraria empresas ja vinculadas.
    }

    private function tentar(string $etapa, callable $fazer): void
    {
        try {
            $fazer();
        } catch (\Throwable $e) {
            Log::warning("marketplace_categorias_catalogo ({$etapa}) falhou: " . $e->getMessage());
        }
    }

    private function colunas(): void
    {
        if (Schema::hasTable('categorias')) {
            Schema::table('categorias', function (Blueprint $table) {
                if (! Schema::hasColumn('categorias', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->index();
                }
                if (! Schema::hasColumn('categorias', 'icone')) {
                    $table->string('icone', 60)->nullable();
                }
                if (! Schema::hasColumn('categorias', 'tipo')) {
                    $table->string('tipo', 10)->default('ambos');
                }
            });
        }

        if (Schema::hasTable('produtos')) {
            Schema::table('produtos', function (Blueprint $table) {
                if (! Schema::hasColumn('produtos', 'tipo')) {
                    $table->string('tipo', 10)->default('produto');
                }
                if (! Schema::hasColumn('produtos', 'duracao_min')) {
                    $table->unsignedSmallInteger('duracao_min')->nullable();
                }
            });
        }

        if (Schema::hasTable('empresas') && ! Schema::hasColumn('empresas', 'categoria_id')) {
            Schema::table('empresas', function (Blueprint $table) {
                $table->unsignedBigInteger('categoria_id')->nullable()->index();
            });
        }
    }

    private function horarios(): void
    {
        if (Schema::hasTable('empresa_horarios') || ! Schema::hasTable('empresas')) {
            return;
        }

        Schema::create('empresa_horarios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->unsignedTinyInteger('dia_semana');
            $table->time('abre');
            $table->time('fecha');
            $table->timestamps();

            $table->index(['empresa_id', 'dia_semana']);
        });
    }

    private function categorias(): void
    {
        if (! Schema::hasTable('categorias') || ! Schema::hasColumn('categorias', 'tipo')) {
            return;
        }

        $pg = DB::connection()->getDriverName() === 'pgsql';
        $verdadeiro = $pg ? 'true' : true;
        $falso = $pg ? 'false' : false;
        $agora = now();

        foreach (self::CATEGORIAS as $posicao => [$slug, $nome, $icone, $tipo]) {
            $dados = ['name' => $nome, 'icone' => $icone, 'tipo' => $tipo, 'position' => $posicao + 1, 'active' => $verdadeiro, 'updated_at' => $agora];

            if (DB::table('categorias')->where('slug', $slug)->exists()) {
                DB::table('categorias')->where('slug', $slug)->update($dados);
            } else {
                DB::table('categorias')->insert($dados + ['slug' => $slug, 'created_at' => $agora]);
            }
        }

        DB::table('categorias')
            ->whereNotIn('slug', array_column(self::CATEGORIAS, 0))
            ->update(['active' => $falso, 'updated_at' => $agora]);
    }

    private function vincularEmpresas(): void
    {
        if (! Schema::hasTable('categorias') || ! Schema::hasColumn('empresas', 'categoria_id')) {
            return;
        }

        $ids = DB::table('categorias')->pluck('id', 'slug');
        $temRamo = Schema::hasColumn('empresas', 'ramo');
        $temCategoria = Schema::hasColumn('empresas', 'categoria');
        $colunas = array_filter(['id', $temCategoria ? 'categoria' : null, $temRamo ? 'ramo' : null]);

        DB::table('empresas')->whereNull('categoria_id')->select($colunas)->orderBy('id')->chunkById(500, function ($empresas) use ($ids, $temCategoria, $temRamo) {
            foreach ($empresas as $empresa) {
                $slug = ($temCategoria ? CategoriaPorTexto::slug($empresa->categoria) : null)
                    ?? ($temRamo ? CategoriaPorTexto::slug($empresa->ramo) : null);

                if ($slug !== null && isset($ids[$slug])) {
                    DB::table('empresas')->where('id', $empresa->id)->update(['categoria_id' => $ids[$slug]]);
                }
            }
        });
    }
};
