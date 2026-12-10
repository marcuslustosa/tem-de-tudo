<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PedidosTest extends TestCase
{
    use RefreshDatabase;

    private function cabecalho(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$dono, $empresa];
    }

    private function produto(Empresa $empresa, array $extra = []): Produto
    {
        return Produto::create(array_merge(['empresa_id' => $empresa->id, 'nome' => 'X-Burguer', 'preco' => 25.90, 'ativo' => true, 'tipo' => 'produto', 'categoria' => 'Lanches'], $extra));
    }

    private function cliente(): User
    {
        return User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
    }

    public function test_cliente_faz_pedido_e_o_total_vem_do_preco_do_banco(): void
    {
        [, $empresa] = $this->loja();
        $burguer = $this->produto($empresa);
        $suco = $this->produto($empresa, ['nome' => 'Suco', 'preco' => 8.00, 'categoria' => 'Bebidas']);

        $resposta = $this->withHeaders($this->cabecalho($this->cliente()))->postJson('/api/cliente/pedidos', [
            'empresa_id' => $empresa->id,
            'itens' => [['produto_id' => $burguer->id, 'quantidade' => 2, 'preco' => 0.01], ['produto_id' => $suco->id, 'quantidade' => 1]],
            'observacao' => 'Sem cebola',
        ])->assertCreated();

        $this->assertSame(5980, $resposta->json('data.total_centavos'));
        $this->assertSame('recebido', $resposta->json('data.status'));
        $this->assertCount(2, $resposta->json('data.itens'));
        $this->assertSame('Sem cebola', Pedido::query()->sole()->observacao);
    }

    public function test_produto_de_outra_loja_inativo_ou_servico_e_recusado(): void
    {
        [, $empresa] = $this->loja();
        [, $outra] = $this->loja();
        $alheio = $this->produto($outra);
        $inativo = $this->produto($empresa, ['ativo' => false]);
        $servico = $this->produto($empresa, ['tipo' => 'servico', 'duracao_min' => 30]);
        $cab = $this->cabecalho($this->cliente());

        foreach ([$alheio, $inativo, $servico] as $produto) {
            $this->withHeaders($cab)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $produto->id, 'quantidade' => 1]]])
                ->assertStatus(422);
        }
        $this->assertSame(0, Pedido::query()->count());
    }

    public function test_quantidade_e_lista_vazia_sao_validadas(): void
    {
        [, $empresa] = $this->loja();
        $p = $this->produto($empresa);
        $cab = $this->cabecalho($this->cliente());

        $this->withHeaders($cab)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => []])->assertStatus(422);
        $this->withHeaders($cab)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 0]]])->assertStatus(422);
        $this->withHeaders($cab)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 51]]])->assertStatus(422);
    }

    public function test_loja_inativa_nao_recebe_pedido(): void
    {
        [, $empresa] = $this->loja();
        $p = $this->produto($empresa);
        $empresa->update(['ativo' => false, 'status' => Empresa::STATUS_PENDING]);

        $this->withHeaders($this->cabecalho($this->cliente()))
            ->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 1]]])
            ->assertStatus(422);
    }

    public function test_loja_ve_so_os_proprios_pedidos_e_atualiza_o_status_em_ordem(): void
    {
        [$dono, $empresa] = $this->loja();
        [$outroDono, $outra] = $this->loja();
        $cliente = $this->cliente();
        $cabCliente = $this->cabecalho($cliente);
        $meu = $this->withHeaders($cabCliente)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $this->produto($empresa)->id, 'quantidade' => 1]]])->json('data.id');
        $alheio = $this->withHeaders($cabCliente)->postJson('/api/cliente/pedidos', ['empresa_id' => $outra->id, 'itens' => [['produto_id' => $this->produto($outra)->id, 'quantidade' => 1]]])->json('data.id');

        $cab = $this->cabecalho($dono);
        $lista = $this->withHeaders($cab)->getJson('/api/empresa/pedidos')->assertOk()->json('data');
        $this->assertSame([$meu], array_column($lista, 'id'));
        $this->assertSame($cliente->name, $lista[0]['cliente']['nome']);

        $this->withHeaders($cab)->patchJson("/api/empresa/pedidos/{$alheio}/status", ['status' => 'preparando'])->assertNotFound();
        $this->withHeaders($cab)->patchJson("/api/empresa/pedidos/{$meu}/status", ['status' => 'entregue'])->assertStatus(422);
        foreach (['preparando', 'pronto', 'entregue'] as $status) {
            $this->withHeaders($cab)->patchJson("/api/empresa/pedidos/{$meu}/status", ['status' => $status])->assertOk()->assertJsonPath('data.status', $status);
        }
        $this->assertSame('recebido', Pedido::find($alheio)->status);
    }

    public function test_cliente_ve_so_os_seus_e_cancela_enquanto_nao_comecou(): void
    {
        [$dono, $empresa] = $this->loja();
        $p = $this->produto($empresa);
        $eu = $this->cliente();
        $outro = $this->cliente();
        $cabOutro = $this->cabecalho($outro);
        $dele = $this->withHeaders($cabOutro)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 1]]])->json('data.id');
        $cab = $this->cabecalho($eu);
        $meu = $this->withHeaders($cab)->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 1]]])->json('data.id');

        $this->assertSame([$meu], array_column($this->withHeaders($cab)->getJson('/api/cliente/pedidos')->assertOk()->json('data'), 'id'));
        $this->withHeaders($cab)->postJson("/api/cliente/pedidos/{$dele}/cancelar")->assertNotFound();
        $this->withHeaders($cab)->postJson("/api/cliente/pedidos/{$meu}/cancelar")->assertOk()->assertJsonPath('data.status', 'cancelado');

        $this->withHeaders($this->cabecalho($dono))->patchJson("/api/empresa/pedidos/{$dele}/status", ['status' => 'preparando'])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withHeaders($cabOutro)->postJson("/api/cliente/pedidos/{$dele}/cancelar")->assertStatus(422);
    }

    public function test_so_cliente_faz_pedido_e_so_loja_gerencia(): void
    {
        [$dono, $empresa] = $this->loja();
        $p = $this->produto($empresa);

        $this->postJson('/api/cliente/pedidos', [])->assertUnauthorized();
        $this->withHeaders($this->cabecalho($dono))->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 1]]])->assertForbidden();
        $this->withHeaders($this->cabecalho($this->cliente()))->getJson('/api/empresa/pedidos')->assertForbidden();
    }

    public function test_aviso_de_status_do_pedido_leva_nome_e_logo_da_loja(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        [$dono, $empresa] = $this->loja();
        $empresa->update(['logo' => '/storage/logos/pizzaria.png']);
        $p = $this->produto($empresa);
        $cliente = $this->cliente();
        $pedido = $this->withHeaders($this->cabecalho($cliente))->postJson('/api/cliente/pedidos', ['empresa_id' => $empresa->id, 'itens' => [['produto_id' => $p->id, 'quantidade' => 1]]])->json('data.id');

        $this->withHeaders($this->cabecalho($dono))->patchJson("/api/empresa/pedidos/{$pedido}/status", ['status' => 'preparando'])->assertOk();

        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendWebPushJob::class, fn ($job) => $job->userIds === [$cliente->id]
            && $job->title === "{$empresa->nome}: Seu pedido está sendo preparado"
            && ($job->data['icon'] ?? null) === '/storage/logos/pizzaria.png'
            && ($job->data['empresa_id'] ?? null) === $empresa->id);
    }
}
