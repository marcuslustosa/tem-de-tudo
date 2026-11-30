<?php

namespace Tests\Feature;

use App\Models\BonusAdesao;
use App\Models\BonusAniversario;
use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Ponto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Ponto, carimbo e beneficio so sao lancados pela empresa lendo o QR do cliente (docs/i9plus/business-rules.md).
class AntiFraudePontosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_nao_se_credita_pontos_pela_rota_add_pontos(): void
    {
        $cliente = $this->cliente();
        Sanctum::actingAs($cliente);

        $this->postJson('/api/add-pontos', ['pontos' => 1000])->assertNotFound();

        $this->assertSame(0, (int) $cliente->fresh()->pontos);
        $this->assertSame(0, Ponto::query()->where('user_id', $cliente->id)->count());
    }

    public function test_cliente_nao_acumula_pontos_informando_o_valor_da_compra(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->cliente();
        Sanctum::actingAs($cliente);

        $this->postJson('/api/pontos/checkin', [
            'empresa_id' => $empresa->id,
            'valor_compra' => 5000,
        ])->assertStatus(409)->assertJsonPath('success', false);

        $this->assertSame(0, (int) $cliente->fresh()->pontos);
        $this->assertSame(0, Ponto::query()->where('user_id', $cliente->id)->count());
    }

    public function test_checkin_com_qr_forjado_nao_credita_pontos(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->cliente();
        Sanctum::actingAs($cliente);

        $qrForjado = base64_encode(json_encode(['type' => 'checkin', 'empresa_id' => $empresa->id]));

        $this->postJson('/api/checkin/fazer', [
            'qr_code' => $qrForjado,
            'valor_compra' => 1000,
        ])->assertNotFound();

        $this->assertSame(0, (int) $cliente->fresh()->pontos);
        $this->assertSame(0, DB::table('check_ins')->where('user_id', $cliente->id)->count());
    }

    public function test_cliente_nao_ganha_pontos_escaneando_o_adesivo_da_loja(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->cliente();
        \App\Models\QRCode::query()->create([
            'empresa_id' => $empresa->id,
            'name' => 'Balcao',
            'code' => 'ADESIVO-LOJA-1',
            'active' => true,
        ]);
        Sanctum::actingAs($cliente);

        $this->postJson('/api/cliente/escanear-qrcode', ['code' => 'ADESIVO-LOJA-1'])->assertNotFound();

        $this->assertSame(0, (int) $cliente->fresh()->pontos);
        $this->assertSame(0, Ponto::query()->where('user_id', $cliente->id)->count());
    }

    public function test_empresa_nao_credita_pontos_para_cliente_sem_vinculo(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->cliente();
        Sanctum::actingAs(User::query()->findOrFail($empresa->owner_id));

        $this->postJson('/api/fidelidade/adicionar-pontos', [
            'cliente_id' => $cliente->id,
            'pontos' => 500,
            'valor_compra' => 500,
        ], ['X-Idempotency-Key' => 'teste-sem-vinculo'])->assertForbidden();

        $this->assertSame(0, (int) $cliente->fresh()->pontos);
    }

    public function test_cliente_nao_aplica_desconto_gastando_pontos_de_outro_cliente(): void
    {
        $empresa = $this->empresaAtiva();
        $atacante = $this->cliente();
        $vitima = $this->cliente();
        Ponto::query()->create(['user_id' => $vitima->id, 'empresa_id' => $empresa->id, 'pontos' => 500, 'tipo' => 'ganho', 'descricao' => 'Compra']);
        $nivelId = $this->nivelDeDesconto($empresa);
        Sanctum::actingAs($atacante);

        $this->postJson('/api/discounts/apply', [
            'user_id' => $vitima->id,
            'empresa_id' => $empresa->id,
            'discount_level_id' => $nivelId,
            'purchase_amount' => 100,
            'points_to_spend' => 100,
        ])->assertForbidden();

        $this->assertSame(500, (int) Ponto::query()->where('user_id', $vitima->id)->sum('pontos'));
    }

    public function test_cliente_nao_consulta_saldo_de_desconto_de_outro_cliente(): void
    {
        $empresa = $this->empresaAtiva();
        $atacante = $this->cliente();
        $vitima = $this->cliente();
        Sanctum::actingAs($atacante);

        $this->postJson('/api/discounts/calculate', [
            'user_id' => $vitima->id,
            'empresa_id' => $empresa->id,
            'purchase_amount' => 100,
        ])->assertForbidden();
    }

    public function test_cliente_nao_valida_bonus_de_adesao_sozinho(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->clienteVinculado($empresa);
        $bonus = BonusAdesao::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Brinde na primeira compra',
            'descricao' => 'Validado pela empresa.',
            'tipo_desconto' => 'valor_fixo',
            'valor_desconto' => 0,
            'ativo' => true,
            'data_expiracao' => now()->addDays(15),
            'limite_por_cliente' => 1,
            'tipo' => BonusAdesao::TYPE_ADHESION_BONUS,
            'ordem' => 1,
        ]);
        Sanctum::actingAs($cliente);

        $this->postJson("/api/cliente/bonus-adesao/{$bonus->id}/resgatar")->assertNotFound();

        $this->assertDatabaseCount('bonus_adesao_resgates', 0);
    }

    public function test_cliente_nao_valida_bonus_de_aniversario_sozinho(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->clienteVinculado($empresa, [
            'data_nascimento' => now()->subYears(30)->toDateString(),
        ]);
        $bonus = BonusAniversario::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Bolo do aniversariante',
            'presente' => 'Bolo do aniversariante',
            'descricao' => 'Validado pela empresa.',
            'imagem' => 'https://example.com/bolo.jpg',
            'notification_title' => 'Seu presente',
            'notification_body' => 'Mostre seu QR Code.',
            'ativo' => true,
        ]);
        Sanctum::actingAs($cliente);

        $this->postJson("/api/cliente/bonus-aniversario/{$bonus->id}/resgatar")->assertNotFound();

        $this->assertDatabaseCount('bonus_aniversario_resgates', 0);
    }

    public function test_cliente_nao_carimba_o_proprio_cartao_fidelidade(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->clienteVinculado($empresa);
        $cartao = $this->cartaoFidelidade($empresa);
        Sanctum::actingAs($cliente);

        $this->postJson("/api/cliente/cartao-fidelidade/{$cartao->id}/visita")->assertNotFound();

        $this->assertDatabaseCount('cartoes_fidelidade_movimentos', 0);
    }

    public function test_cliente_nao_resgata_recompensa_do_cartao_sozinho(): void
    {
        $empresa = $this->empresaAtiva();
        $cliente = $this->clienteVinculado($empresa);
        $cartao = $this->cartaoFidelidade($empresa);
        Sanctum::actingAs($cliente);

        $this->postJson("/api/cliente/cartao-fidelidade/{$cartao->id}/resgatar")->assertNotFound();

        $this->assertDatabaseCount('cartoes_fidelidade_movimentos', 0);
    }

    private function cliente(array $extra = []): User
    {
        return User::factory()->create(array_merge([
            'perfil' => 'cliente',
            'status' => 'ativo',
            'pontos' => 0,
        ], $extra));
    }

    private function clienteVinculado(Empresa $empresa, array $extra = []): User
    {
        $cliente = $this->cliente($extra);
        InscricaoEmpresa::query()->create([
            'user_id' => $cliente->id,
            'empresa_id' => $empresa->id,
            'data_inscricao' => now()->subMonth(),
            'bonus_adesao_resgatado' => false,
        ]);

        return $cliente;
    }

    private function empresaAtiva(): Empresa
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);

        return Empresa::factory()->create([
            'owner_id' => $dono->id,
            'ativo' => true,
            'status' => Empresa::STATUS_ACTIVE,
        ]);
    }

    private function cartaoFidelidade(Empresa $empresa): CartaoFidelidade
    {
        return CartaoFidelidade::query()->create([
            'empresa_id' => $empresa->id,
            'titulo' => 'Ganhe 1 ponto por visita',
            'descricao' => 'Troque 1 ponto por um cafe.',
            'regra_ganho' => 'Ganhe 1 ponto a cada visita.',
            'pontos_por_visita' => 1,
            'pontos_necessarios' => 1,
            'recompensa_descricao' => 'Um cafe',
            'meta_pontos' => 1,
            'recompensa' => 'Um cafe',
            'ativo' => true,
        ]);
    }

    private function nivelDeDesconto(Empresa $empresa): int
    {
        return (int) DB::table('discount_levels')->insertGetId([
            'empresa_id' => $empresa->id,
            'points_required' => 50,
            'discount_percentage' => 10,
            'title' => 'Prata',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}