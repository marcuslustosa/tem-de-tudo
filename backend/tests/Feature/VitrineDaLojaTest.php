<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VitrineDaLojaTest extends TestCase
{
    use RefreshDatabase;

    private function loja(?string $categoria): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        DB::table('empresas')->where('id', $empresa->id)->update([
            'categoria_id' => $categoria ? DB::table('categorias')->where('slug', $categoria)->value('id') : null,
            'ramo' => null,
            'categoria' => null,
        ]);

        return [$empresa->fresh(), $dono->createToken('t')->plainTextToken];
    }

    public function test_restaurante_tem_cardapio(): void
    {
        [$empresa] = $this->loja('restaurantes');

        $this->getJson("/api/empresas/{$empresa->id}/produtos")
            ->assertOk()->assertJsonPath('vitrine', ['tipo' => 'produto', 'catalogo' => 'Cardápio']);
    }

    public function test_loja_de_roupa_tem_produtos_e_nao_cardapio(): void
    {
        [$empresa] = $this->loja('moda-e-acessorios');

        $this->getJson("/api/empresas/{$empresa->id}/produtos")
            ->assertOk()->assertJsonPath('vitrine', ['tipo' => 'produto', 'catalogo' => 'Produtos']);
    }

    public function test_salao_e_de_servico_e_o_painel_sabe_disso(): void
    {
        [$empresa, $token] = $this->loja('saloes-e-barbearias');

        $this->withToken($token)->getJson('/api/empresa/perfil')
            ->assertOk()
            ->assertJsonPath('data.empresa.vitrine', ['tipo' => 'servico', 'catalogo' => 'Produtos'])
            ->assertJsonPath('data.empresa.tem_produtos', false);

        Produto::query()->create(['empresa_id' => $empresa->id, 'nome' => 'Shampoo', 'preco' => 30, 'ativo' => true, 'tipo' => 'produto']);
        $this->withToken($token)->getJson('/api/empresa/perfil')->assertJsonPath('data.empresa.tem_produtos', true);
    }

    public function test_loja_sem_categoria_fica_com_os_dois(): void
    {
        [$empresa, $token] = $this->loja(null);

        $this->withToken($token)->getJson('/api/empresa/produtos')
            ->assertOk()->assertJsonPath('vitrine', ['tipo' => 'ambos', 'catalogo' => 'Produtos']);
    }

    public function test_servico_sem_hora_marcada_pode_ser_cadastrado_mas_nao_agendado(): void
    {
        [$empresa, $token] = $this->loja('corretores-e-imobiliarias');

        $id = $this->withToken($token)->postJson('/api/empresa/produtos', ['nome' => 'Avaliação de imóvel', 'preco' => 150, 'tipo' => 'servico'])
            ->assertCreated()->json('produto.id');

        $this->assertNull(Produto::find($id)->duracao_min);
        $this->getJson("/api/empresas/{$empresa->id}/horarios-livres?data=" . now()->addDay()->toDateString() . "&servico_id={$id}")
            ->assertJsonPath('data', []);
    }
}
