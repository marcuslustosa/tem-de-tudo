<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Promocao;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PromocoesPertoTest extends TestCase
{
    use RefreshDatabase;

    private const LAT = -23.5505;
    private const LNG = -46.6333;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function loja(string $nome, float $kmAoSul): Empresa
    {
        return Empresa::factory()->create(['nome' => $nome, 'latitude' => self::LAT - ($kmAoSul / 111.19), 'longitude' => self::LNG]);
    }

    private function promo(Empresa $empresa, string $titulo, array $extra = []): Promocao
    {
        return Promocao::create(array_merge([
            'empresa_id' => $empresa->id, 'titulo' => $titulo, 'descricao' => 'Desconto', 'status' => 'ativa', 'ativo' => true,
            'imagem' => 'https://example.com/p.jpg', 'validade' => now()->addDays(3)->toDateString(),
        ], $extra));
    }

    private function perto(array $params = []): \Illuminate\Testing\TestResponse
    {
        return $this->getJson('/api/descobrir/promocoes?' . http_build_query(array_merge(['lat' => self::LAT, 'lng' => self::LNG], $params)));
    }

    public function test_lista_promocoes_de_ate_5_km_incluindo_lojas_nao_vinculadas_por_distancia(): void
    {
        $this->promo($this->loja('Meio', 3.0), 'Promo meio');
        $this->promo($this->loja('Perto', 0.5), 'Promo perto');
        $this->promo($this->loja('Longe', 8.0), 'Promo longe');

        $resposta = $this->perto()->assertOk();

        $this->assertSame(['Promo perto', 'Promo meio'], array_column($resposta->json('data'), 'titulo'));
        $this->assertSame('Perto', $resposta->json('data.0.empresa.nome'));
        $this->assertSame(0.5, $resposta->json('data.0.empresa.distancia_km'));
        $this->assertFalse($resposta->json('tem_mais'));
    }

    public function test_ignora_promocao_inativa_expirada_e_que_ainda_nao_comecou(): void
    {
        $loja = $this->loja('Loja', 1.0);
        Carbon::setTestNow(Carbon::parse('2026-12-10 12:00', 'America/Sao_Paulo')->utc());
        $this->promo($loja, 'Boa', ['validade' => '2026-12-12']);
        $this->promo($loja, 'Pausada', ['ativo' => false]);
        $this->promo($loja, 'Vencida', ['validade' => '2026-12-09']);
        $this->promo($loja, 'Futura', ['inicio_em' => Carbon::parse('2026-12-11 09:00', 'America/Sao_Paulo')->utc(), 'validade' => '2026-12-12']);

        $this->assertSame(['Boa'], array_column($this->perto()->assertOk()->json('data'), 'titulo'));
    }

    public function test_pagina_os_resultados(): void
    {
        $loja = $this->loja('Loja', 1.0);
        foreach (range(1, 5) as $n) {
            $this->promo($loja, "Promo {$n}");
        }

        $primeira = $this->perto(['por_pagina' => 2])->assertOk();
        $ultima = $this->perto(['por_pagina' => 2, 'pagina' => 3])->assertOk();

        $this->assertCount(2, $primeira->json('data'));
        $this->assertTrue($primeira->json('tem_mais'));
        $this->assertCount(1, $ultima->json('data'));
        $this->assertFalse($ultima->json('tem_mais'));
    }

    public function test_sem_localizacao_ou_com_coordenadas_invalidas_devolve_422(): void
    {
        $this->getJson('/api/descobrir/promocoes')->assertStatus(422);
        $this->getJson('/api/descobrir/promocoes?lat=91&lng=0')->assertStatus(422);
        $this->getJson('/api/descobrir/promocoes?lat=abc&lng=0')->assertStatus(422);
    }

    public function test_nao_grava_a_localizacao_do_cliente(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        $this->promo($this->loja('Loja', 1.0), 'Promo');
        Cache::flush();

        $this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson('/api/descobrir/promocoes?lat=' . self::LAT . '&lng=' . self::LNG)->assertOk();

        $this->assertNull($cliente->fresh()->latitude);
        $this->assertNull($cliente->fresh()->longitude);
    }

    public function test_raio_maior_que_o_permitido_e_limitado(): void
    {
        $this->promo($this->loja('Distante', 30.0), 'Promo distante');

        $this->assertCount(0, $this->perto(['raio_km' => 40])->assertOk()->json('data'));
    }
}
