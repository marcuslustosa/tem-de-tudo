<?php

namespace Tests\Feature;

use App\Models\CartaoFidelidade;
use App\Models\CartaoFidelidadeMovimento;
use App\Models\Empresa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VisitasEmpresaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $cartao = CartaoFidelidade::create(['empresa_id' => $empresa->id, 'titulo' => 'Cartao', 'descricao' => 'Cartao de teste', 'recompensa' => 'Brinde', 'meta_pontos' => 10, 'ativo' => true]);

        return [$dono, $empresa, $cartao, ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    private function ponto(Empresa $empresa, CartaoFidelidade $cartao, User $cliente, string $quandoEmSp, string $tipo = 'earned'): void
    {
        $m = CartaoFidelidadeMovimento::create([
            'cartao_fidelidade_id' => $cartao->id, 'empresa_id' => $empresa->id, 'user_id' => $cliente->id,
            'pontos' => 1, 'tipo' => $tipo, 'descricao' => 'visita',
        ]);
        $m->forceFill(['created_at' => Carbon::parse($quandoEmSp, 'America/Sao_Paulo')->utc()])->saveQuietly();
    }

    public function test_conta_cliente_distinto_por_dia_no_fuso_de_brasilia(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 15:00', 'America/Sao_Paulo')->utc());
        [, $empresa, $cartao, $cabecalho] = $this->loja();
        [$ana, $beto] = [User::factory()->create(['perfil' => 'cliente']), User::factory()->create(['perfil' => 'cliente'])];

        $this->ponto($empresa, $cartao, $ana, '2026-12-10 09:00');
        $this->ponto($empresa, $cartao, $ana, '2026-12-10 12:00');
        $this->ponto($empresa, $cartao, $beto, '2026-12-10 13:00');
        $this->ponto($empresa, $cartao, $ana, '2026-12-09 22:30');
        $this->ponto($empresa, $cartao, $beto, '2026-12-03 10:00');
        $this->ponto($empresa, $cartao, $beto, '2026-12-09 10:00', 'redeemed');

        $dados = $this->withHeaders($cabecalho)->getJson('/api/empresa/visitas')->assertOk()->json('data');
        $porDia = array_column($dados['dias'], 'visitas', 'data');

        $this->assertCount(7, $dados['dias']);
        $this->assertSame('2026-12-04', $dados['dias'][0]['data']);
        $this->assertSame('2026-12-10', $dados['dias'][6]['data']);
        $this->assertSame(2, $porDia['2026-12-10']);
        $this->assertSame(1, $porDia['2026-12-09']);
        $this->assertSame(0, $porDia['2026-12-04']);
        $this->assertSame(3, $dados['visitas_semana']);
        $this->assertSame(2, $dados['clientes_semana']);
    }

    public function test_nao_mistura_dados_de_outra_loja(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 15:00', 'America/Sao_Paulo')->utc());
        [, $minha, , $cabecalho] = $this->loja();
        [, $outra, $cartaoOutra] = $this->loja();
        $this->ponto($outra, $cartaoOutra, User::factory()->create(['perfil' => 'cliente']), '2026-12-10 09:00');

        $this->withHeaders($cabecalho)->getJson('/api/empresa/visitas')->assertOk()->assertJsonPath('data.visitas_semana', 0);
        $this->assertNotNull($minha);
    }

    public function test_cliente_e_anonimo_nao_acessam(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $this->getJson('/api/empresa/visitas')->assertStatus(401);
        $this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson('/api/empresa/visitas')->assertStatus(403);
    }
}
