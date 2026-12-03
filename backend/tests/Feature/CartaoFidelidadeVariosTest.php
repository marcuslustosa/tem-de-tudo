<?php

namespace Tests\Feature;

use App\Models\CartaoFidelidade;
use App\Models\CartaoFidelidadeMovimento;
use App\Models\CartaoFidelidadeProgresso;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartaoFidelidadeVariosTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** @return array{0: User, 1: Empresa, 2: array<string, string>} */
    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$dono, $empresa, ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    private function cartaoPeloApi(array $cabecalho, string $titulo, int $pontos = 3): int
    {
        return (int) $this->withHeaders($cabecalho)->postJson('/api/empresa/cartao-fidelidade', [
            'titulo' => $titulo, 'descricao' => 'Cartao', 'pontos_por_visita' => 1, 'pontos_necessarios' => $pontos,
            'recompensa_descricao' => 'Brinde ' . $titulo, 'ativo' => true,
        ])->assertCreated()->json('data.id');
    }

    private function cliente(Empresa $empresa): User
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now(), 'bonus_adesao_resgatado' => false]);

        return $cliente;
    }

    private function carimbar(array $cabecalho, int $cartaoId, User $cliente): \Illuminate\Testing\TestResponse
    {
        return $this->withHeaders($cabecalho)->postJson("/api/empresa/cartao-fidelidade/{$cartaoId}/clientes/{$cliente->id}/adicionar-ponto");
    }

    private function pontos(int $cartaoId, User $cliente): int
    {
        return (int) CartaoFidelidadeProgresso::where('cartao_fidelidade_id', $cartaoId)->where('user_id', $cliente->id)->value('pontos_atuais');
    }

    public function test_salvar_um_segundo_cartao_ativo_nao_desativa_o_primeiro(): void
    {
        [, $empresa, $cabecalho] = $this->loja();

        $a = $this->cartaoPeloApi($cabecalho, 'Cafe');
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco');

        $this->assertTrue((bool) CartaoFidelidade::findOrFail($a)->ativo);
        $this->assertTrue((bool) CartaoFidelidade::findOrFail($b)->ativo);
        $this->assertSame(2, CartaoFidelidade::where('empresa_id', $empresa->id)->whereTrue('ativo')->count());
    }

    public function test_atendente_escolhe_em_qual_cartao_lancar_e_o_outro_nao_muda(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $a = $this->cartaoPeloApi($cabecalho, 'Cafe');
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco');
        $cliente = $this->cliente($empresa);

        $resposta = $this->carimbar($cabecalho, $b, $cliente)->assertOk();

        $this->assertSame(1, $this->pontos($b, $cliente));
        $this->assertSame(0, $this->pontos($a, $cliente));
        $this->assertSame($b, $resposta->json('data.cartao_fidelidade.card.id'));
        $this->assertSame(1, $resposta->json('data.cartao_fidelidade.progress.current_points'));
    }

    public function test_cliente_ve_todos_os_cartoes_ativos_com_o_progresso_de_cada_um(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $a = $this->cartaoPeloApi($cabecalho, 'Cafe');
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco', 5);
        $cliente = $this->cliente($empresa);
        $this->carimbar($cabecalho, $a, $cliente)->assertOk();
        $this->travel(20)->seconds();
        $this->carimbar($cabecalho, $a, $cliente)->assertOk();

        $this->app['auth']->forgetGuards();
        $dados = $this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson("/api/cliente/cartao-fidelidade/progresso/{$empresa->id}")->assertOk()->json('data');

        $porId = collect($dados['cartoes'])->keyBy(fn ($c) => $c['card']['id']);
        $this->assertCount(2, $dados['cartoes']);
        $this->assertSame(2, $porId[$a]['progress']['current_points']);
        $this->assertSame(0, $porId[$b]['progress']['current_points']);
        $this->assertSame(5, $porId[$b]['progress']['required_points']);
        $this->assertArrayHasKey('card', $dados);
    }

    public function test_leitor_da_loja_recebe_a_lista_de_cartoes_do_cliente(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $this->cartaoPeloApi($cabecalho, 'Cafe');
        $this->cartaoPeloApi($cabecalho, 'Almoco');
        $cliente = $this->cliente($empresa);
        $codigo = app(\App\Services\ClienteQrCodeService::class)->gerar($cliente)['code'];

        $resposta = $this->withHeaders($cabecalho)->postJson('/api/empresa/clientes/qrcode/consultar', ['qrcode' => $codigo])->assertOk();

        $this->assertCount(2, $resposta->json('data.cartao_fidelidade.cartoes'));
    }

    public function test_protecao_contra_ponto_duplicado_vale_por_cartao(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $a = $this->cartaoPeloApi($cabecalho, 'Cafe');
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco');
        $cliente = $this->cliente($empresa);

        $this->carimbar($cabecalho, $a, $cliente)->assertOk();
        $this->carimbar($cabecalho, $a, $cliente)->assertStatus(409);
        $this->carimbar($cabecalho, $b, $cliente)->assertOk();

        $this->assertSame(1, $this->pontos($a, $cliente));
        $this->assertSame(1, $this->pontos($b, $cliente));
        $this->assertSame(2, CartaoFidelidadeMovimento::where('user_id', $cliente->id)->count());
    }

    public function test_resgate_zera_so_o_cartao_escolhido_e_preserva_historico(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $a = $this->cartaoPeloApi($cabecalho, 'Cafe', 2);
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco', 2);
        $cliente = $this->cliente($empresa);
        foreach ([$a, $b] as $id) {
            $this->carimbar($cabecalho, $id, $cliente)->assertOk();
            $this->travel(20)->seconds();
            $this->carimbar($cabecalho, $id, $cliente)->assertOk();
            $this->travel(20)->seconds();
        }

        $this->withHeaders($cabecalho)->postJson("/api/empresa/cartao-fidelidade/{$b}/clientes/{$cliente->id}/resgatar")->assertOk();

        $this->assertSame(2, $this->pontos($a, $cliente));
        $this->assertSame(0, $this->pontos($b, $cliente));
        $this->assertSame(1, (int) CartaoFidelidadeProgresso::where('cartao_fidelidade_id', $b)->value('vezes_resgatado'));
        $this->assertSame(4, CartaoFidelidadeMovimento::where('user_id', $cliente->id)->where('tipo', 'earned')->count());
    }

    public function test_loja_nao_lanca_ponto_em_cartao_de_outra_loja(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        [, , $cabecalhoOutra] = $this->loja();
        $cartaoOutra = $this->cartaoPeloApi($cabecalhoOutra, 'Alheio');
        $cliente = $this->cliente($empresa);

        $this->assertNotSame(200, $this->carimbar($cabecalho, $cartaoOutra, $cliente)->status());
        $this->assertSame(0, $this->pontos($cartaoOutra, $cliente));
    }

    public function test_desativar_um_cartao_nao_afeta_os_outros_nem_apaga_progresso(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $a = $this->cartaoPeloApi($cabecalho, 'Cafe');
        $b = $this->cartaoPeloApi($cabecalho, 'Almoco');
        $cliente = $this->cliente($empresa);
        $this->carimbar($cabecalho, $a, $cliente)->assertOk();

        $this->withHeaders($cabecalho)->patchJson("/api/empresa/cartao-fidelidade/{$a}/toggle", ['ativo' => false])->assertOk();

        $this->assertTrue((bool) CartaoFidelidade::findOrFail($b)->ativo);
        $this->assertSame(1, $this->pontos($a, $cliente));
        $this->carimbar($cabecalho, $a, $cliente)->assertStatus(409);
    }
}
