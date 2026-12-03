<?php

namespace App\Console\Commands;

use Database\Seeders\PrimeClubeDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LimparDemo extends Command
{
    protected $signature = 'demo:limpar {--confirmar : Apaga de verdade; sem isso só mostra o que sairia}';

    protected $description = 'Apaga todos os dados fictícios do demo (contas @demo.local, suas lojas e tudo ligado a elas)';

    public function handle(): int
    {
        $usuarios = DB::table('users')->where('email', 'like', '%' . PrimeClubeDemoSeeder::DOMINIO)->pluck('id')->all();
        $empresas = DB::table('empresas')->whereIn('owner_id', $usuarios ?: [0])->pluck('id')->all();
        $this->info(sprintf('Demo: %d contas e %d lojas.', count($usuarios), count($empresas)));
        if (! $this->option('confirmar')) {
            $this->warn('Nada foi apagado. Rode de novo com --confirmar para apagar.');

            return self::SUCCESS;
        }

        $tabelas = array_values(array_diff($this->tabelas(), ['users', 'empresas', 'migrations']));
        for ($passo = 0; $passo < 6; $passo++) {
            $falhas = 0;
            foreach ($tabelas as $tabela) {
                try {
                    $this->apagarLigados($tabela, $usuarios, $empresas);
                } catch (\Throwable) {
                    $falhas++;
                }
            }
            if ($falhas === 0) {
                break;
            }
        }

        DB::table('empresas')->whereIn('id', $empresas ?: [0])->delete();
        DB::table('users')->whereIn('id', $usuarios ?: [0])->delete();
        foreach (['empresas/logos/demo', 'empresas/banners/demo', 'produtos/demo', 'promocoes/demo', 'bonus_adesao/demo', 'bonus_aniversario/demo'] as $pasta) {
            Storage::disk('public')->deleteDirectory($pasta);
        }

        $this->info('Dados do demo apagados.');

        return self::SUCCESS;
    }

    private function apagarLigados(string $tabela, array $usuarios, array $empresas): void
    {
        $colunas = Schema::getColumnListing($tabela);
        $q = DB::table($tabela);
        $temFiltro = false;
        if (in_array('empresa_id', $colunas, true) && $empresas) {
            $q->orWhereIn('empresa_id', $empresas);
            $temFiltro = true;
        }
        foreach (['user_id', 'cliente_id', 'owner_id', 'revenda_id', 'tokenable_id'] as $coluna) {
            if (in_array($coluna, $colunas, true) && $usuarios) {
                $q->orWhereIn($coluna, $usuarios);
                $temFiltro = true;
            }
        }
        if ($temFiltro) {
            $q->delete();
        }
    }

    /** @return list<string> */
    private function tabelas(): array
    {
        return array_map(fn ($t) => is_array($t) ? $t['name'] : (string) $t, Schema::getTables());
    }
}
