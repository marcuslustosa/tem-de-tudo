<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SeedCarga extends Command
{
    private const PREFIXO_CNPJ = '99.';
    private const EMAIL_DONO = 'carga@seed.local';
    private const LOTE = 500;

    protected $signature = 'app:seed-carga {--empresas=70000 : quantas lojas de teste criar} {--limpar : apaga as lojas criadas por este comando}';

    protected $description = 'Cria lojas ficticias ao redor de Sao Paulo para medir a busca por localizacao (somente local/teste)';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Este comando so roda em ambiente local ou de teste.');

            return self::FAILURE;
        }

        if ($this->option('limpar')) {
            $this->limpar();

            return self::SUCCESS;
        }

        $total = max(1, (int) $this->option('empresas'));
        $dono = $this->dono();
        $categorias = DB::table('categorias')->whereTrue('active')->get(['id', 'name'])->all();
        $colunas = array_flip(Schema::getColumnListing('empresas'));
        $base = (int) DB::table('empresas')->where('cnpj', 'like', self::PREFIXO_CNPJ . '%')->count();
        $pg = DB::connection()->getDriverName() === 'pgsql';
        $verdadeiro = $pg ? 'true' : true;
        $agora = now();

        for ($inicio = 0; $inicio < $total; $inicio += self::LOTE) {
            $linhas = [];
            $cnpjs = [];

            for ($i = $inicio; $i < min($inicio + self::LOTE, $total); $i++) {
                $n = $base + $i + 1;
                $cat = $categorias[array_rand($categorias)];
                [$lat, $lng] = $this->ponto();
                $cnpj = sprintf('%s%03d.%03d/0001-%02d', self::PREFIXO_CNPJ, intdiv($n, 1000) % 1000, $n % 1000, intdiv($n, 1000000) % 100);
                $cnpjs[] = $cnpj;

                $linhas[] = array_intersect_key([
                    'nome' => "Carga {$n} {$cat->name}",
                    'endereco' => "Rua de Teste {$n}, Sao Paulo",
                    'telefone' => '(11) 90000-0000',
                    'cnpj' => $cnpj,
                    'owner_id' => $dono->id,
                    'categoria' => $cat->name,
                    'categoria_id' => $cat->id,
                    'ramo' => $cat->name,
                    'status' => 'active',
                    'ativo' => $verdadeiro,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'points_multiplier' => 1.0,
                    'avaliacao_media' => round(mt_rand(350, 500) / 100, 1),
                    'total_avaliacoes' => mt_rand(0, 300),
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ], $colunas);
            }

            DB::table('empresas')->insert($linhas);
            $this->anexos(DB::table('empresas')->whereIn('cnpj', $cnpjs)->pluck('id')->all(), $verdadeiro, $agora);

            if (($inicio / self::LOTE) % 20 === 0) {
                $this->line("{$inicio} / {$total}");
            }
        }

        $this->info("{$total} lojas de teste criadas.");

        return self::SUCCESS;
    }

    private function dono(): User
    {
        $existente = User::query()->where('email', self::EMAIL_DONO)->first();

        if ($existente) {
            return $existente;
        }

        $dono = new User();
        $dono->forceFill(['name' => 'Dono de carga', 'email' => self::EMAIL_DONO, 'password' => Hash::make(Str::random(24)), 'perfil' => 'empresa', 'status' => 'ativo'])->save();

        return $dono;
    }

    /** Metade das lojas com expediente e uma em cada cinco com promocao. */
    private function anexos(array $ids, $verdadeiro, $agora): void
    {
        $horarios = [];
        $promocoes = [];

        foreach ($ids as $posicao => $id) {
            if ($posicao % 2 === 0) {
                foreach (range(0, 6) as $dia) {
                    $horarios[] = ['empresa_id' => $id, 'dia_semana' => $dia, 'abre' => '09:00', 'fecha' => '18:00', 'created_at' => $agora, 'updated_at' => $agora];
                }
            }

            if ($posicao % 5 === 0) {
                $promocoes[] = ['empresa_id' => $id, 'titulo' => 'Oferta de teste', 'descricao' => 'Oferta de teste', 'status' => 'ativa', 'ativo' => $verdadeiro, 'validade' => now()->addDays(30)->toDateString(), 'created_at' => $agora, 'updated_at' => $agora];
            }
        }

        foreach (array_chunk($horarios, 700) as $parte) {
            DB::table('empresa_horarios')->insert($parte);
        }

        if ($promocoes !== []) {
            DB::table('promocoes')->insert($promocoes);
        }
    }

    /** @return array{0: float, 1: float} 70% perto do centro (mais denso), o resto espalhado pela caixa. */
    private function ponto(): array
    {
        if (mt_rand(1, 100) <= 70) {
            $lat = -23.5505 + $this->normal() * 0.08;
            $lng = -46.6333 + $this->normal() * 0.08;
        } else {
            $lat = -24.0 + mt_rand(0, 90000) / 100000;
            $lng = -47.1 + mt_rand(0, 100000) / 100000;
        }

        return [round(min(max($lat, -24.1), -23.0), 7), round(min(max($lng, -47.2), -46.0), 7)];
    }

    private function normal(): float
    {
        return sqrt(-2 * log(max(mt_rand(1, 1000000) / 1000000, 1e-9))) * cos(2 * M_PI * mt_rand(0, 1000000) / 1000000);
    }

    private function limpar(): void
    {
        $ids = DB::table('empresas')->where('cnpj', 'like', self::PREFIXO_CNPJ . '%')->pluck('id');

        foreach ($ids->chunk(500) as $parte) {
            foreach (['promocoes', 'empresa_horarios', 'empresa_eventos', 'agendamentos', 'comissoes'] as $tabela) {
                if (Schema::hasTable($tabela)) {
                    DB::table($tabela)->whereIn('empresa_id', $parte->all())->delete();
                }
            }
            DB::table('empresas')->whereIn('id', $parte->all())->delete();
        }

        User::query()->where('email', self::EMAIL_DONO)->delete();
        $this->info("{$ids->count()} lojas de teste removidas.");
    }
}
