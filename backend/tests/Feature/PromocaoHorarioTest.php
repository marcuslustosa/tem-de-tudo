<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Promocao;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushDeliveryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PromocaoHorarioTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function agoraEmSp(string $quando): void
    {
        Carbon::setTestNow(Carbon::parse($quando, 'America/Sao_Paulo')->utc());
    }

    /** @return array{0: User, 1: Empresa, 2: array<string, string>} */
    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE, 'latitude' => -23.55, 'longitude' => -46.63]);
        $cabecalho = ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json'];

        return [$dono, $empresa, $cabecalho];
    }

    private function criarPeloApi(array $cabecalho, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->withHeaders($cabecalho)->postJson('/api/empresa/promocoes', array_merge([
            'titulo' => 'Happy hour',
            'descricao' => 'Chopp em dobro',
            'imagem_url' => 'https://example.com/promo.jpg',
            'ativo' => true,
        ], $extra));
    }

    public function test_validade_so_data_vale_ate_23h59_de_brasilia(): void
    {
        [, $empresa] = $this->loja();
        $promocao = Promocao::create(['empresa_id' => $empresa->id, 'titulo' => 'Antiga', 'descricao' => 'x', 'status' => 'ativa', 'ativo' => true, 'validade' => '2026-12-10']);

        $this->agoraEmSp('2026-12-09 21:30');
        $this->assertFalse($promocao->fresh()->isExpired());
        $this->agoraEmSp('2026-12-10 23:59:59');
        $this->assertFalse($promocao->fresh()->isExpired());
        $this->agoraEmSp('2026-12-11 00:00:01');
        $this->assertTrue($promocao->fresh()->isExpired());
    }

    public function test_campanha_das_23h21_ate_meia_noite(): void
    {
        [, $empresa, $cabecalho] = $this->loja();
        $this->agoraEmSp('2026-12-10 10:00');

        $id = $this->criarPeloApi($cabecalho, ['inicio_em' => '2026-12-10T23:21', 'fim_em' => '2026-12-11T00:00'])
            ->assertCreated()->json('data.id');

        $promocao = Promocao::findOrFail($id);
        $this->assertSame('2026-12-11 02:21:00', $promocao->getRawOriginal('inicio_em'));
        $this->assertSame('2026-12-11 03:00:00', $promocao->getRawOriginal('fim_em'));

        $this->agoraEmSp('2026-12-10 23:20');
        $this->assertFalse($promocao->fresh()->isOperationallyAvailable());
        $this->agoraEmSp('2026-12-10 23:30');
        $this->assertTrue($promocao->fresh()->isOperationallyAvailable());
        $this->agoraEmSp('2026-12-11 00:00:01');
        $this->assertTrue($promocao->fresh()->isExpired());
        $this->assertFalse($promocao->fresh()->isOperationallyAvailable());
    }

    public function test_campanha_futura_continua_ativa_e_aparece_como_agendada(): void
    {
        [, , $cabecalho] = $this->loja();
        $this->agoraEmSp('2026-12-10 10:00');

        $resposta = $this->criarPeloApi($cabecalho, ['inicio_em' => '2026-12-12T09:00', 'fim_em' => '2026-12-12T18:00'])->assertCreated();

        $resposta->assertJsonPath('data.ativo', true)->assertJsonPath('data.status', 'scheduled');
        $this->assertTrue((bool) Promocao::findOrFail($resposta->json('data.id'))->ativo);
    }

    public function test_fim_antes_do_inicio_e_recusado(): void
    {
        [, , $cabecalho] = $this->loja();

        $this->criarPeloApi($cabecalho, ['inicio_em' => '2026-12-12T18:00', 'fim_em' => '2026-12-12T09:00'])->assertStatus(422);
    }

    public function test_campos_opcionais_sao_gravados_e_devolvidos(): void
    {
        [, , $cabecalho] = $this->loja();

        $this->criarPeloApi($cabecalho, ['texto_curto' => 'Só hoje', 'destaque' => '2 por 1', 'linha_inferior' => 'Válido no balcão'])
            ->assertCreated()
            ->assertJsonPath('data.texto_curto', 'Só hoje')
            ->assertJsonPath('data.destaque', '2 por 1')
            ->assertJsonPath('data.linha_inferior', 'Válido no balcão');
    }

    public function test_busca_por_promocao_respeita_inicio_e_fim(): void
    {
        [, $empresa] = $this->loja();
        $this->agoraEmSp('2026-12-10 12:00');
        $promocao = Promocao::create(['empresa_id' => $empresa->id, 'titulo' => 'Noite', 'descricao' => 'x', 'status' => 'ativa', 'ativo' => true,
            'inicio_em' => Carbon::parse('2026-12-10 20:00', 'America/Sao_Paulo')->utc(), 'fim_em' => Carbon::parse('2026-12-10 22:00', 'America/Sao_Paulo')->utc(), 'validade' => '2026-12-10']);
        $consulta = ['lat' => -23.55, 'lng' => -46.63, 'raio_km' => 5, 'com_promocao' => 1];

        $this->assertCount(0, $this->getJson('/api/descobrir?' . http_build_query($consulta))->assertOk()->json('data'));
        \Illuminate\Support\Facades\Cache::flush();
        $this->agoraEmSp('2026-12-10 21:00');
        $this->assertCount(1, $this->getJson('/api/descobrir?' . http_build_query($consulta))->json('data'));
        \Illuminate\Support\Facades\Cache::flush();
        $this->agoraEmSp('2026-12-10 22:30');
        $this->assertCount(0, $this->getJson('/api/descobrir?' . http_build_query($consulta))->json('data'));
        $this->assertNotNull($promocao->fresh());
    }

    public function test_push_agendado_sai_uma_unica_vez_no_inicio(): void
    {
        [, $empresa] = $this->loja();
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now()->subMonth(), 'bonus_adesao_resgatado' => false]);
        PushSubscription::create(['user_id' => $cliente->id, 'endpoint' => 'https://push.example.com/a', 'public_key' => 'k', 'auth_token' => 'a', 'p256dh' => 'k', 'auth' => 'a', 'content_encoding' => 'aes128gcm']);
        $this->agoraEmSp('2026-12-10 09:00');
        $promocao = Promocao::create(['empresa_id' => $empresa->id, 'titulo' => 'Agendada', 'descricao' => 'x', 'imagem' => 'https://example.com/p.jpg', 'status' => 'ativa', 'ativo' => true,
            'inicio_em' => Carbon::parse('2026-12-10 12:00', 'America/Sao_Paulo')->utc(), 'fim_em' => Carbon::parse('2026-12-10 20:00', 'America/Sao_Paulo')->utc(), 'validade' => '2026-12-10']);

        $this->mock(WebPushDeliveryService::class, function ($mock): void {
            $mock->shouldReceive('auth')->once()->andReturn(['VAPID' => ['subject' => 'mailto:t@example.com', 'publicKey' => 'p', 'privateKey' => 'k']]);
            $mock->shouldReceive('deliverToSubscriptions')->once()->andReturn(['status' => 'sent', 'sent' => true, 'error' => null, 'subscriptions_sent' => 1, 'subscriptions_failed' => 0, 'subscriptions_skipped' => 0, 'invalidated' => 0, 'errors' => [], 'config_missing' => false]);
        });

        Artisan::call('promocoes:enviar-agendadas');
        $this->assertNull($promocao->fresh()->data_envio);

        $this->agoraEmSp('2026-12-10 12:01');
        Artisan::call('promocoes:enviar-agendadas');
        Artisan::call('promocoes:enviar-agendadas');

        $this->assertNotNull($promocao->fresh()->data_envio);
    }
}
