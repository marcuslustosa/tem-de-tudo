<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\EmpresaHorario;
use App\Models\Promocao;
use App\Support\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class DescobrirService
{
    private const RAIO_PADRAO_KM = 5.0;
    private const RAIO_MIN_KM = 0.1;
    private const RAIO_MAX_KM = 50.0;
    private const RAIO_PROMOCOES_KM = 5.0;
    private const RAIO_PROMOCOES_MAX_KM = 10.0;
    private const POR_PAGINA_MAX = 50;
    private const CANDIDATOS_MAX = 500;
    private const MARGEM_CELULA_KM = 1.5;
    private const TTL_SEGUNDOS = 60;

    public function __construct(private readonly AberturaService $abertura)
    {
    }

    /**
     * @param array{raio_km?: mixed, categoria?: mixed, q?: mixed, aberto_agora?: mixed, com_promocao?: mixed} $filtros
     * @return array{data: list<array<string, mixed>>, pagina: int, tem_mais: bool}
     */
    public function buscar(float $lat, float $lng, array $filtros, int $pagina = 1, int $porPagina = 20): array
    {
        $itens = $this->itensOrdenados($lat, $lng, $filtros);
        $pagina = max($pagina, 1);
        $porPagina = min(max($porPagina, 1), self::POR_PAGINA_MAX);

        $inicio = ($pagina - 1) * $porPagina;
        $pagina_itens = array_slice($itens, $inicio, $porPagina);

        return [
            'data' => array_map(fn (array $i) => array_diff_key($i, ['_distancia' => 1]), $pagina_itens),
            'pagina' => $pagina,
            'tem_mais' => count($itens) > $inicio + $porPagina,
        ];
    }

    /**
     * Promocoes ativas de lojas ate o raio pedido (padrao 5 km, maximo 10), vinculadas ou nao, da mais perto para a mais longe.
     *
     * @return array{data: list<array<string, mixed>>, pagina: int, tem_mais: bool}
     */
    public function promocoesPerto(float $lat, float $lng, float $raioKm = self::RAIO_PROMOCOES_KM, int $pagina = 1, int $porPagina = 20): array
    {
        $raio = min(max($raioKm, self::RAIO_MIN_KM), self::RAIO_PROMOCOES_MAX_KM);
        $pagina = max($pagina, 1);
        $porPagina = min(max($porPagina, 1), self::POR_PAGINA_MAX);

        $lojas = collect($this->itensOrdenados($lat, $lng, ['raio_km' => $raio, 'com_promocao' => true]))->keyBy('id');

        if ($lojas->isEmpty()) {
            return ['data' => [], 'pagina' => $pagina, 'tem_mais' => false];
        }

        $promocoes = Promocao::query()
            ->whereIn('empresa_id', $lojas->keys()->all())
            ->orderBy('id')
            ->get()
            ->filter(fn (Promocao $p) => $p->isOperationallyAvailable())
            ->sortBy(fn (Promocao $p) => [$lojas[$p->empresa_id]['_distancia'], $p->id])
            ->values();

        $servico = app(PromocaoInstantaneaService::class);
        $inicio = ($pagina - 1) * $porPagina;

        $data = $promocoes->slice($inicio, $porPagina)->map(function (Promocao $p) use ($lojas, $servico) {
            $loja = $lojas[$p->empresa_id];

            return $servico->serializePromotion($p, ['empresa' => [
                'id' => $loja['id'],
                'nome' => $loja['nome'],
                'logo' => $loja['logo'],
                'categoria' => $loja['categoria'],
                'distancia_km' => $loja['distancia_km'],
                'aberto_agora' => $loja['aberto_agora'],
                'public_page_url' => '/detalhe_do_parceiro.html?id=' . $loja['id'],
            ]]);
        })->values()->all();

        return ['data' => $data, 'pagina' => $pagina, 'tem_mais' => $promocoes->count() > $inicio + $porPagina];
    }

    /** @return list<array<string, mixed>> lojas dentro do raio, mais perto primeiro, com '_distancia' exata. */
    private function itensOrdenados(float $lat, float $lng, array $filtros): array
    {
        $raio = min(max((float) ($filtros['raio_km'] ?? self::RAIO_PADRAO_KM), self::RAIO_MIN_KM), self::RAIO_MAX_KM);
        $categoria = trim((string) ($filtros['categoria'] ?? ''));
        $termo = trim((string) ($filtros['q'] ?? ''));
        $soAbertas = filter_var($filtros['aberto_agora'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $soComPromocao = filter_var($filtros['com_promocao'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $celulaLat = round($lat, 2);
        $celulaLng = round($lng, 2);
        $raioCandidatos = ceil($raio);
        $chave = 'descobrir:v1:' . implode(':', [$celulaLat, $celulaLng, $raioCandidatos, md5($categoria . '|' . mb_strtolower($termo))]);

        $candidatos = Cache::remember($chave, self::TTL_SEGUNDOS, fn () => $this->candidatos($celulaLat, $celulaLng, $raioCandidatos, $categoria, $termo));

        $agora = now();
        $itens = [];

        foreach ($candidatos as $c) {
            $distancia = Geo::distanciaKm($lat, $lng, $c['latitude'], $c['longitude']);
            $aberto = $this->abertura->abertoComHorarios($c['horarios'], $agora);

            if ($distancia > $raio || ($soAbertas && ! $aberto) || ($soComPromocao && ! $c['tem_promocao'])) {
                continue;
            }

            $itens[] = [
                'id' => $c['id'],
                'nome' => $c['nome'],
                'categoria' => $c['categoria'],
                'categoria_slug' => $c['categoria_slug'],
                'logo' => $c['logo'],
                'endereco' => $c['endereco'],
                'distancia_km' => round($distancia, 1),
                'latitude' => $c['latitude'],
                'longitude' => $c['longitude'],
                'avaliacao_media' => $c['avaliacao_media'],
                'aberto_agora' => $aberto,
                'tem_promocao' => $c['tem_promocao'],
                '_distancia' => $distancia,
            ];
        }

        usort($itens, fn (array $a, array $b) => [$a['_distancia'], $a['id']] <=> [$b['_distancia'], $b['id']]);

        return $itens;
    }

    /** @return list<array<string, mixed>> */
    private function candidatos(float $lat, float $lng, float $raioKm, string $categoria, string $termo): array
    {
        $categoriaId = null;

        if ($categoria !== '') {
            $categoriaId = Categoria::query()->where('slug', $categoria)->value('id');

            if ($categoriaId === null) {
                return [];
            }
        }

        $caixa = Geo::caixa($lat, $lng, $raioKm + self::MARGEM_CELULA_KM);
        $cos = cos(deg2rad($lat));

        $consulta = Empresa::query()
            ->publiclyVisible()
            ->select(['id', 'nome', 'categoria', 'categoria_id', 'logo', 'endereco', 'latitude', 'longitude', 'avaliacao_media'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$caixa['lat_min'], $caixa['lat_max']])
            ->whereBetween('longitude', [$caixa['lng_min'], $caixa['lng_max']])
            ->orderByRaw('((latitude - ?) * (latitude - ?)) + (((longitude - ?) * ?) * ((longitude - ?) * ?))', [$lat, $lat, $lng, $cos, $lng, $cos])
            ->limit(self::CANDIDATOS_MAX);

        if ($categoriaId !== null) {
            $consulta->where('categoria_id', $categoriaId);
        }

        if ($termo !== '') {
            $this->aplicarBusca($consulta, $termo);
        }

        $empresas = $consulta->get();

        if ($empresas->isEmpty()) {
            return [];
        }

        $ids = $empresas->pluck('id')->all();
        $horarios = EmpresaHorario::query()->whereIn('empresa_id', $ids)->get(['empresa_id', 'dia_semana', 'abre', 'fecha'])->groupBy('empresa_id');
        $comPromocao = $this->idsComPromocaoAtiva($ids);
        $categorias = Categoria::query()->get(['id', 'name', 'slug'])->keyBy('id');

        return $empresas->map(function (Empresa $e) use ($horarios, $comPromocao, $categorias) {
            $cat = $categorias->get($e->categoria_id);

            return [
                'id' => (int) $e->id,
                'nome' => $e->nome,
                'categoria' => $cat?->name ?? $e->categoria,
                'categoria_slug' => $cat?->slug,
                'logo' => $e->logo,
                'endereco' => $e->endereco,
                'latitude' => (float) $e->latitude,
                'longitude' => (float) $e->longitude,
                'avaliacao_media' => $e->avaliacao_media,
                'horarios' => ($horarios->get($e->id) ?? collect())->map(fn ($h) => [
                    'dia_semana' => (int) $h->dia_semana,
                    'abre' => $h->abre,
                    'fecha' => $h->fecha,
                ])->all(),
                'tem_promocao' => isset($comPromocao[$e->id]),
            ];
        })->all();
    }

    private function aplicarBusca($consulta, string $termo): void
    {
        // Escape com "!": barra invertida entre aspas quebra a troca dos "?" no PDO do PostgreSQL.
        $curinga = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($termo)) . '%';
        $colunas = array_filter(['nome', 'descricao', 'ramo', 'categoria'], fn (string $c) => Schema::hasColumn('empresas', $c));

        $consulta->where(function ($grupo) use ($colunas, $curinga) {
            foreach ($colunas as $coluna) {
                $grupo->orWhereRaw("LOWER({$coluna}) LIKE ? ESCAPE '!'", [$curinga]);
            }
        });
    }

    /** @return array<int, true> */
    private function idsComPromocaoAtiva(array $empresaIds): array
    {
        $hoje = now()->setTimezone(Promocao::FUSO)->toDateString();
        $agora = now();

        $ids = Promocao::query()
            ->whereIn('empresa_id', $empresaIds)
            ->whereTrue('ativo')
            ->where('status', Promocao::STATUS_ACTIVE)
            ->where(fn ($q) => $q->where(fn ($sem) => $sem->whereNull('fim_em')->where(fn ($d) => $d->whereNull('validade')->orWhere('validade', '>=', $hoje)))->orWhere('fim_em', '>=', $agora))
            ->where(fn ($q) => $q->whereNull('inicio_em')->orWhere('inicio_em', '<=', $agora))
            ->where(fn ($q) => $q->whereNull('data_inicio')->orWhere('data_inicio', '<=', $hoje))
            ->pluck('empresa_id');

        return array_fill_keys($ids->unique()->all(), true);
    }
}
