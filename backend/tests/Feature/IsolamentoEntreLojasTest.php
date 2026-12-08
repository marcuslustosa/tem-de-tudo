<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IsolamentoEntreLojasTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function como(array $cabecalhos): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders($cabecalhos);
    }

    public function test_uma_loja_nao_mexe_no_que_e_de_outra(): void
    {
        $a = $this->loja();
        $b = $this->loja();

        $produto = $this->como($a)->postJson('/api/empresa/produtos', ['nome' => 'Corte', 'preco' => 30, 'tipo' => 'produto'])->json('produto.id');
        $bonus = $this->como($a)->postJson('/api/empresa/bonus-adesao', ['titulo' => 'Brinde', 'ativo' => true])->json('data.id');
        $cartao = $this->como($a)->postJson('/api/empresa/cartao-fidelidade', ['titulo' => 'C', 'recompensa_descricao' => 'P', 'pontos_necessarios' => 5])->json('data.id');
        $promo = $this->como($a)->postJson('/api/empresa/promocoes', ['titulo' => 'Promo', 'descricao' => 'x', 'imagem_url' => '/img/a.svg', 'fim_em' => now()->addDays(5)->format('Y-m-d\TH:i')])->json('data.id');

        foreach ([$produto, $bonus, $cartao, $promo] as $id) {
            $this->assertNotNull($id);
        }

        $tentativas = [
            ['PUT', "/api/empresa/produtos/{$produto}", ['nome' => 'Invadido']],
            ['DELETE', "/api/empresa/produtos/{$produto}", []],
            ['PUT', "/api/empresa/bonus-adesao/{$bonus}", ['titulo' => 'Invadido']],
            ['DELETE', "/api/empresa/bonus-adesao/{$bonus}", []],
            ['PUT', "/api/empresa/cartao-fidelidade/{$cartao}", ['titulo' => 'Invadido']],
            ['DELETE', "/api/empresa/cartao-fidelidade/{$cartao}", []],
            ['PUT', "/api/empresa/promocoes/{$promo}", ['titulo' => 'Invadido']],
            ['DELETE', "/api/empresa/promocoes/{$promo}", []],
            ['POST', "/api/empresa/promocoes/{$promo}/enviar", []],
        ];

        foreach ($tentativas as [$metodo, $url, $corpo]) {
            $status = $this->como($b)->json($metodo, $url, $corpo)->status();
            $this->assertContains($status, [403, 404, 409], "{$metodo} {$url} respondeu {$status}");
        }

        $this->assertDatabaseHas('promocoes', ['id' => $promo, 'titulo' => 'Promo', 'data_envio' => null]);
        $this->assertDatabaseHas('produtos', ['id' => $produto, 'nome' => 'Corte']);
    }
}
