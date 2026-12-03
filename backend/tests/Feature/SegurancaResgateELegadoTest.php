<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\User;
use App\Services\ClienteQrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SegurancaResgateELegadoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_nao_cria_cupom_proprio_pela_rota_antiga_de_resgate(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'pontos' => 100]);
        $token = $cliente->createToken('teste')->plainTextToken;

        $this->withHeaders(['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'])
            ->postJson('/api/pontos/resgatar', [
                'recompensa_tipo' => 'desconto',
                'custo_pontos' => 1,
                'descricao' => 'Cupom de 100%',
                'porcentagem_desconto' => 100,
            ])
            ->assertStatus(410);

        $this->assertSame(0, Coupon::query()->count());
        $this->assertSame(100, (int) $cliente->fresh()->pontos);
    }

    public function test_qr_legado_com_md5_do_email_e_rejeitado(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'email' => 'vitima@example.test']);
        $forjado = 'CLIENT_' . $cliente->id . '_' . md5('vitima@example.test');

        $this->assertNull(app(ClienteQrCodeService::class)->decodificar($forjado));
    }

    public function test_qr_v2_assinado_continua_valido(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente']);
        $servico = app(ClienteQrCodeService::class);

        $decodificado = $servico->decodificar($servico->gerar($cliente)['code']);

        $this->assertSame($cliente->id, $decodificado['user_id']);
    }
}
