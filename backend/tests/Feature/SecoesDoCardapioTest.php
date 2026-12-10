<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecoesDoCardapioTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$empresa, $dono->createToken('t')->plainTextToken];
    }

    private function produto(Empresa $empresa, string $nome, string $secao): Produto
    {
        return Produto::query()->create(['empresa_id' => $empresa->id, 'nome' => $nome, 'preco' => 10, 'categoria' => $secao, 'ativo' => true, 'tipo' => 'produto']);
    }

    public function test_loja_ordena_as_secoes_e_o_app_recebe_a_ordem(): void
    {
        [$empresa, $token] = $this->loja();
        $this->produto($empresa, 'Pudim', 'Sobremesas');
        $this->produto($empresa, 'Feijoada', 'Refeições');

        $this->withToken($token)->putJson('/api/empresa/cardapio/secoes', ['secoes' => ['Refeições', 'Bebidas', 'Sobremesas']])
            ->assertOk()->assertJsonPath('data', ['Refeições', 'Bebidas', 'Sobremesas']);

        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => ''])->getJson("/api/empresas/{$empresa->id}/produtos")
            ->assertOk()->assertJsonPath('secoes', ['Refeições', 'Bebidas', 'Sobremesas']);
    }

    public function test_produtos_saem_na_ordem_em_que_foram_criados(): void
    {
        [$empresa] = $this->loja();
        $this->produto($empresa, 'Sprite', 'Bebidas');
        $this->produto($empresa, 'Coca', 'Bebidas');
        $this->produto($empresa, 'Água', 'Bebidas');

        $nomes = collect($this->getJson("/api/empresas/{$empresa->id}/produtos")->json('data'))->pluck('nome')->all();

        $this->assertSame(['Sprite', 'Coca', 'Água'], $nomes);
    }

    public function test_renomear_secao_move_os_produtos_e_mantem_a_posicao(): void
    {
        [$empresa, $token] = $this->loja();
        $coca = $this->produto($empresa, 'Coca', 'Bebida');
        $this->produto($empresa, 'Pudim', 'Sobremesas');
        $this->withToken($token)->putJson('/api/empresa/cardapio/secoes', ['secoes' => ['Bebida', 'Sobremesas']])->assertOk();

        $this->withToken($token)->postJson('/api/empresa/cardapio/secoes/renomear', ['de' => 'Bebida', 'para' => 'Bebidas'])
            ->assertOk()->assertJsonPath('data', ['Bebidas', 'Sobremesas']);

        $this->assertSame('Bebidas', $coca->fresh()->categoria);
    }

    public function test_uma_loja_nao_mexe_nas_secoes_da_outra(): void
    {
        [$outra] = $this->loja();
        $daOutra = $this->produto($outra, 'Coca', 'Bebidas');
        [, $token] = $this->loja();

        $this->withToken($token)->postJson('/api/empresa/cardapio/secoes/renomear', ['de' => 'Bebidas', 'para' => 'Invadido'])->assertOk();

        $this->assertSame('Bebidas', $daOutra->fresh()->categoria);
    }

    public function test_secoes_validam_o_formato(): void
    {
        [, $token] = $this->loja();

        $this->withToken($token)->putJson('/api/empresa/cardapio/secoes', ['secoes' => [str_repeat('x', 101)]])->assertStatus(422);
        $this->withToken($token)->putJson('/api/empresa/cardapio/secoes', ['secoes' => 'Bebidas'])->assertStatus(422);
        $this->withToken($token)->postJson('/api/empresa/cardapio/secoes/renomear', ['de' => 'Bebidas', 'para' => ''])->assertStatus(422);
    }
}
