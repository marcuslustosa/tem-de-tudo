<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\EmpresaHorario;
use App\Models\Promocao;
use App\Services\DescobrirService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DescobrirTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = -23.5505;
    private const LNG = -46.6333;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** 1 grau de latitude ~ 111,19 km; desloca so a latitude para a distancia pedida. */
    private function loja(string $nome, float $kmAoSul, array $extra = []): Empresa
    {
        return Empresa::factory()->create(array_merge([
            'nome' => $nome,
            'latitude' => self::LAT - ($kmAoSul / 111.19),
            'longitude' => self::LNG,
        ], $extra));
    }

    private function buscar(array $params = []): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/descobrir?' . http_build_query(array_merge(['lat' => self::LAT, 'lng' => self::LNG], $params)));
    }

    private function nomes(\Illuminate\Testing\TestResponse $resposta): array
    {
        return array_column($resposta->json('data'), 'nome');
    }

    public function test_lista_ordenada_por_distancia(): void
    {
        $this->loja('Longe', 8.0);
        $this->loja('Perto', 0.5);
        $this->loja('Meio', 3.0);

        $resposta = $this->buscar(['raio_km' => 10])->assertOk();

        $this->assertSame(['Perto', 'Meio', 'Longe'], $this->nomes($resposta));
    }

    public function test_item_traz_os_campos_do_contrato_com_distancia_de_uma_casa(): void
    {
        $this->loja('Perto', 0.5);

        $item = $this->buscar()->assertOk()->json('data.0');

        foreach (['id', 'nome', 'categoria', 'categoria_slug', 'logo', 'endereco', 'distancia_km', 'latitude', 'longitude', 'avaliacao_media', 'aberto_agora', 'tem_promocao'] as $campo) {
            $this->assertArrayHasKey($campo, $item);
        }
        $this->assertEqualsWithDelta(0.5, $item['distancia_km'], 0.1);
        $this->assertSame(round($item['distancia_km'], 1), (float) $item['distancia_km']);
    }

    public function test_respeita_raio(): void
    {
        $this->loja('Perto', 0.5);
        $this->loja('Meio', 3.0);
        $this->loja('Longe', 8.0);

        $this->assertSame(['Perto', 'Meio'], $this->nomes($this->buscar(['raio_km' => 5])));
    }

    public function test_raio_acima_de_50_km_e_limitado_a_50(): void
    {
        $this->loja('Dentro', 40.0);
        $this->loja('Fora', 60.0);

        $this->assertSame(['Dentro'], $this->nomes($this->buscar(['raio_km' => 500])));
    }

    public function test_filtra_categoria_por_slug(): void
    {
        $id = Categoria::query()->where('slug', 'padarias')->value('id');
        $this->loja('Padaria Boa', 1.0, ['categoria_id' => $id]);
        $this->loja('Outra Loja', 1.0);

        $this->assertSame(['Padaria Boa'], $this->nomes($this->buscar(['categoria' => 'padarias'])));
    }

    public function test_categoria_desconhecida_retorna_lista_vazia(): void
    {
        $this->loja('Qualquer', 1.0);

        $this->buscar(['categoria' => 'nao-existe'])->assertOk()->assertJsonPath('data', []);
    }

    public function test_busca_q_ignora_maiusculas_e_aceita_acentos(): void
    {
        $this->loja('Padaria São José', 1.0);
        $this->loja('Mercado Central', 1.0);

        $this->assertSame(['Padaria São José'], $this->nomes($this->buscar(['q' => 'PADARIA'])));
        $this->assertSame(['Padaria São José'], $this->nomes($this->buscar(['q' => 'são jo'])));
    }

    public function test_q_com_percentual_e_underscore_e_tratado_como_texto_literal(): void
    {
        $this->loja('Loja 100% Natural', 1.0);
        $this->loja('Loja 100 Natural', 1.0);
        $this->loja('Loja_Teste', 1.0);
        $this->loja('LojaXTeste', 1.0);

        $this->assertSame(['Loja 100% Natural'], $this->nomes($this->buscar(['q' => '100%'])));
        $this->assertSame(['Loja_Teste'], $this->nomes($this->buscar(['q' => 'loja_t'])));
    }

    public function test_q_com_aspas_nao_quebra(): void
    {
        $this->loja("D'Ouro Café", 1.0);

        $this->assertSame(["D'Ouro Café"], $this->nomes($this->buscar(['q' => "d'ouro"])));
    }

    public function test_lat_fora_do_intervalo_retorna_422(): void
    {
        $this->getJson('/api/descobrir?lat=91&lng=-46.6')->assertStatus(422);
        $this->getJson('/api/descobrir?lat=-23.5&lng=-181')->assertStatus(422);
    }

    public function test_lat_nao_numerica_ou_ausente_retorna_422(): void
    {
        $this->getJson('/api/descobrir?lat=abc&lng=-46.6')->assertStatus(422);
        $this->getJson('/api/descobrir?lng=-46.6')->assertStatus(422);
        $this->getJson('/api/descobrir')->assertStatus(422);
    }

    public function test_empresa_sem_coordenada_nao_aparece(): void
    {
        $this->loja('Com Pino', 1.0);
        Empresa::factory()->create(['nome' => 'Sem Pino', 'latitude' => null, 'longitude' => null]);

        $this->assertSame(['Com Pino'], $this->nomes($this->buscar()));
    }

    public function test_empresa_inativa_ou_pendente_nao_aparece(): void
    {
        $this->loja('Ativa', 1.0);
        $this->loja('Pendente', 1.0, ['ativo' => false, 'status' => Empresa::STATUS_PENDING]);
        $this->loja('Suspensa', 1.0, ['ativo' => false, 'status' => Empresa::STATUS_SUSPENDED]);

        $this->assertSame(['Ativa'], $this->nomes($this->buscar()));
    }

    public function test_por_pagina_acima_de_50_e_limitado_e_indica_que_ha_mais(): void
    {
        for ($i = 0; $i < 52; $i++) {
            $this->loja("Loja {$i}", 0.1 + $i * 0.01);
        }

        $resposta = $this->buscar(['por_pagina' => 999])->assertOk();

        $this->assertCount(50, $resposta->json('data'));
        $this->assertTrue($resposta->json('tem_mais'));
    }

    public function test_paginacao_entrega_a_segunda_pagina(): void
    {
        foreach ([0.5, 1.0, 1.5] as $i => $km) {
            $this->loja("Loja {$i}", $km);
        }

        $pagina2 = $this->buscar(['pagina' => 2, 'por_pagina' => 2])->assertOk();

        $this->assertSame(['Loja 2'], $this->nomes($pagina2));
        $this->assertFalse($pagina2->json('tem_mais'));
    }

    public function test_filtra_aberto_agora(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 10:00', 'America/Sao_Paulo'));
        $aberta = $this->loja('Aberta', 1.0);
        EmpresaHorario::create(['empresa_id' => $aberta->id, 'dia_semana' => 1, 'abre' => '09:00', 'fecha' => '18:00']);
        $this->loja('Sem Horario', 1.0);

        $resposta = $this->buscar(['aberto_agora' => 1]);

        $this->assertSame(['Aberta'], $this->nomes($resposta));
        $this->assertTrue($resposta->json('data.0.aberto_agora'));
    }

    public function test_filtra_com_promocao_ativa_e_ignora_expirada(): void
    {
        $com = $this->loja('Com Promocao', 1.0);
        $expirada = $this->loja('Promocao Expirada', 1.0);
        $this->loja('Sem Promocao', 1.0);
        Promocao::create(['empresa_id' => $com->id, 'titulo' => 'Ativa', 'descricao' => 'Desconto', 'status' => 'ativa', 'ativo' => true, 'validade' => now()->addDays(5)]);
        Promocao::create(['empresa_id' => $expirada->id, 'titulo' => 'Velha', 'descricao' => 'Desconto', 'status' => 'ativa', 'ativo' => true, 'validade' => now()->subDays(5)]);

        $resposta = $this->buscar(['com_promocao' => 1]);

        $this->assertSame(['Com Promocao'], $this->nomes($resposta));
        $this->assertTrue($resposta->json('data.0.tem_promocao'));
    }

    public function test_resposta_vem_do_cache_na_segunda_chamada_da_mesma_celula(): void
    {
        $this->loja('Perto', 1.0);
        $this->buscar()->assertOk();

        DB::enableQueryLog();
        $segunda = $this->getJson('/api/descobrir?lat=' . (self::LAT - 0.0007) . '&lng=' . (self::LNG + 0.0004))->assertOk();

        $this->assertSame([], DB::getQueryLog());
        $this->assertSame(['Perto'], $this->nomes($segunda));
    }

    public function test_servico_devolve_pagina_com_tem_mais(): void
    {
        $this->loja('Uma', 1.0);

        $resultado = app(DescobrirService::class)->buscar(self::LAT, self::LNG, [], 1, 20);

        $this->assertSame(1, $resultado['pagina']);
        $this->assertFalse($resultado['tem_mais']);
        $this->assertCount(1, $resultado['data']);
    }

    public function test_busca_por_texto_nao_poe_barra_invertida_no_sql(): void
    {
        $this->loja('Makoto Sushi', 1);
        $this->loja('Padaria Central', 2);
        $sql = [];
        DB::listen(function ($q) use (&$sql) { $sql[] = $q->sql; });

        $this->assertSame(['Makoto Sushi'], $this->nomes($this->buscar(['q' => 'sushi'])->assertOk()));

        $busca = array_values(array_filter($sql, fn ($s) => str_contains(strtolower($s), 'like')));
        $this->assertNotEmpty($busca);
        foreach ($busca as $s) {
            $this->assertStringNotContainsString(chr(92), $s);
        }
    }

    public function test_coringas_digitados_nao_viram_busca_por_tudo(): void
    {
        $this->loja('Makoto Sushi', 1);
        $this->loja('Padaria Central', 2);

        $this->assertSame([], $this->nomes($this->buscar(['q' => '%%'])->assertOk()));
    }

}
