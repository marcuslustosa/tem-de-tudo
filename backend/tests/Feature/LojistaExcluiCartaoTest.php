<?php

namespace Tests\Feature;

use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LojistaExcluiCartaoTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$empresa, ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    public function test_exclui_o_cartao_sem_apagar_o_historico(): void
    {
        [, $cabecalhos] = $this->loja();
        $id = $this->withHeaders($cabecalhos)->postJson('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Corte', 'recompensa_descricao' => '1 corte', 'pontos_necessarios' => 10,
        ])->assertCreated()->json('data.id');

        $this->withHeaders($cabecalhos)->deleteJson("/api/empresa/cartao-fidelidade/{$id}")->assertOk();

        $this->assertSame([], $this->withHeaders($cabecalhos)->getJson('/api/empresa/cartao-fidelidade')->json('data'));
        $this->assertSoftDeleted('cartoes_fidelidade', ['id' => $id]);
    }

    public function test_outra_loja_nao_exclui_o_cartao(): void
    {
        [, $dono] = $this->loja();
        $id = $this->withHeaders($dono)->postJson('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Corte', 'recompensa_descricao' => '1 corte', 'pontos_necessarios' => 10,
        ])->json('data.id');

        [, $outra] = $this->loja();
        $this->app['auth']->forgetGuards();
        $this->withHeaders($outra)->deleteJson("/api/empresa/cartao-fidelidade/{$id}")->assertForbidden();

        $this->assertNotNull(CartaoFidelidade::find($id));
    }
}
