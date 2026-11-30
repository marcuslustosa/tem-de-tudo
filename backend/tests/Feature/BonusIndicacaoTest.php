<?php

namespace Tests\Feature;

use App\Models\BonusAdesao;
use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Ponto;
use App\Models\Promocao;
use App\Models\User;
use App\Services\ClienteQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BonusIndicacaoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cadastro_com_codigo_registra_quem_indicou_sem_dar_pontos_de_indicacao(): void
    {
        $quemIndicou = $this->cliente();

        $this->postJson('/api/auth/register', [
            'perfil' => 'cliente',
            'name' => 'Indicado Novo',
            'email' => 'indicado@example.com',
            'password' => 'senha123',
            'password_confirmation' => 'senha123',
            'terms' => true,
            'referral_code' => $quemIndicou->referral_code,
        ])->assertCreated();

        $indicado = User::query()->where('email', 'indicado@example.com')->firstOrFail();
        $this->assertSame($quemIndicou->id, (int) $indicado->referred_by);
        $this->assertSame(0, (int) $quemIndicou->fresh()->pontos);
        $this->assertSame(0, Ponto::query()->whereIn('tipo', ['bonus_indicacao', 'bonus_indicado'])->count());
    }

    public function test_link_de_indicacao_abre_o_cadastro_com_o_codigo(): void
    {
        $cliente = $this->cliente();
        Sanctum::actingAs($cliente);

        foreach (['/api/referral/meu-codigo', '/api/referral/estatisticas'] as $rota) {
            $link = (string) $this->getJson($rota)->assertOk()->json('data.link_indicacao');

            $this->assertStringEndsWith('/criar_conta.html?ref=' . $cliente->referral_code, $link);
        }
    }

    public function test_primeira_visita_no_cartao_libera_o_bonus_uma_unica_vez(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        [$empresa, $dono] = $this->empresaAtiva();
        $this->vincular($indicado, $empresa);
        $cartao = $this->cartao($empresa);
        Sanctum::actingAs($dono);

        $rota = "/api/empresa/cartao-fidelidade/{$cartao->id}/clientes/{$indicado->id}/adicionar-ponto";
        $this->postJson($rota)->assertOk();
        $this->travel(1)->minutes();
        $this->postJson($rota)->assertOk();

        $this->assertBonusPago($quemIndicou, $indicado);
    }

    public function test_validar_bonus_de_adesao_libera_o_bonus(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        [$empresa, $dono] = $this->empresaAtiva();
        $this->vincular($indicado, $empresa);
        $bonus = BonusAdesao::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Primeira compra',
            'descricao' => 'Na primeira compra.',
            'tipo_desconto' => 'valor_fixo',
            'valor_desconto' => 0,
            'ativo' => true,
            'data_expiracao' => now()->addDays(15),
            'limite_por_cliente' => 1,
            'tipo' => BonusAdesao::TYPE_ADHESION_BONUS,
            'ordem' => 1,
        ]);
        Sanctum::actingAs($dono);

        $this->postJson("/api/empresa/bonus-adesao/{$bonus->id}/validar", ['cliente_id' => $indicado->id])
            ->assertOk();

        $this->assertBonusPago($quemIndicou, $indicado);
    }

    public function test_validar_promocao_libera_o_bonus(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        [$empresa, $dono] = $this->empresaAtiva();
        $this->vincular($indicado, $empresa);
        $promocao = Promocao::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Combo',
            'descricao' => 'Combo do dia.',
            'imagem' => 'https://example.com/combo.jpg',
            'validade' => now()->addDays(3)->toDateString(),
            'ativo' => true,
            'status' => Promocao::STATUS_ACTIVE,
        ]);
        Sanctum::actingAs($dono);

        $this->postJson("/api/empresa/promocoes/{$promocao->id}/validar", ['cliente_id' => $indicado->id])
            ->assertOk();

        $this->assertBonusPago($quemIndicou, $indicado);
    }

    public function test_check_in_pelo_qr_do_cliente_libera_o_bonus(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        [, $dono] = $this->empresaAtiva();
        $qr = app(ClienteQrCodeService::class)->gerar($indicado);
        Sanctum::actingAs($dono);

        $this->postJson('/api/empresa/escanear-cliente', ['qrcode' => $qr['code']])->assertOk();

        $this->assertSame(50, (int) $quemIndicou->fresh()->pontos);
        $this->assertSame(1, Ponto::query()->where('user_id', $indicado->id)->where('tipo', 'bonus_indicado')->count());
    }

    public function test_credito_por_compra_libera_o_bonus(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        [$empresa, $dono] = $this->empresaAtiva();
        $this->vincular($indicado, $empresa);
        Sanctum::actingAs($dono);

        $this->postJson('/api/fidelidade/adicionar-pontos', [
            'cliente_id' => $indicado->id,
            'pontos' => 10,
            'valor_compra' => 10,
        ], ['X-Idempotency-Key' => 'compra-indicado'])->assertOk();

        $this->assertSame(50, (int) $quemIndicou->fresh()->pontos);
        $this->assertSame(35, (int) $indicado->fresh()->pontos);
    }

    public function test_quem_ja_recebeu_no_cadastro_nao_recebe_de_novo(): void
    {
        [$quemIndicou, $indicado] = $this->indicacao();
        Ponto::query()->create(['user_id' => $indicado->id, 'pontos' => 25, 'tipo' => 'bonus_indicado', 'descricao' => 'Regra antiga']);
        [$empresa, $dono] = $this->empresaAtiva();
        $this->vincular($indicado, $empresa);
        $cartao = $this->cartao($empresa);
        Sanctum::actingAs($dono);

        $this->postJson("/api/empresa/cartao-fidelidade/{$cartao->id}/clientes/{$indicado->id}/adicionar-ponto")->assertOk();

        $this->assertSame(0, (int) $quemIndicou->fresh()->pontos);
        $this->assertSame(1, Ponto::query()->where('user_id', $indicado->id)->where('tipo', 'bonus_indicado')->count());
    }

    private function assertBonusPago(User $quemIndicou, User $indicado): void
    {
        $this->assertSame(50, (int) $quemIndicou->fresh()->pontos);
        $this->assertSame(25, (int) $indicado->fresh()->pontos);
        $this->assertSame(1, Ponto::query()->where('user_id', $quemIndicou->id)->where('tipo', 'bonus_indicacao')->count());
        $this->assertSame(1, Ponto::query()->where('user_id', $indicado->id)->where('tipo', 'bonus_indicado')->count());
    }

    private function cliente(array $extra = []): User
    {
        return User::factory()->create(array_merge(['perfil' => 'cliente', 'status' => 'ativo', 'pontos' => 0], $extra));
    }

    private function indicacao(): array
    {
        $quemIndicou = $this->cliente();

        return [$quemIndicou, $this->cliente(['referred_by' => $quemIndicou->id])];
    }

    private function empresaAtiva(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$empresa, $dono];
    }

    private function vincular(User $cliente, Empresa $empresa): void
    {
        InscricaoEmpresa::query()->create([
            'user_id' => $cliente->id,
            'empresa_id' => $empresa->id,
            'data_inscricao' => now()->subDay(),
            'bonus_adesao_resgatado' => false,
        ]);
    }

    private function cartao(Empresa $empresa): CartaoFidelidade
    {
        return CartaoFidelidade::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Cartao',
            'descricao' => 'Um ponto por visita.',
            'regra_ganho' => 'Um ponto por visita.',
            'pontos_por_visita' => 1,
            'pontos_necessarios' => 10,
            'recompensa_descricao' => 'Um cafe',
            'meta_pontos' => 10,
            'recompensa' => 'Um cafe',
            'ativo' => true,
        ]);
    }
}