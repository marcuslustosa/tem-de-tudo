<?php

namespace Tests\Feature;

use App\Models\BonusAdesao;
use App\Models\BonusAniversario;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Notification;
use App\Models\Promocao;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPushDeliveryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvisoNoAppTest extends TestCase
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
        $empresa = Empresa::factory()->create([
            'owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE,
            'nome' => 'Restaurante Torres', 'logo' => '/storage/empresas/logos/torres.png',
        ]);

        return [$empresa, $dono, $dono->createToken('t')->plainTextToken];
    }

    private function cliente(Empresa $empresa, bool $comPush, ?string $nascimento = null): User
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'data_nascimento' => $nascimento]);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now()->subMonth(), 'bonus_adesao_resgatado' => false]);
        if ($comPush) {
            PushSubscription::create(['user_id' => $cliente->id, 'endpoint' => 'https://push.example.com/' . $cliente->id, 'public_key' => 'k', 'auth_token' => 'a', 'p256dh' => 'k', 'auth' => 'a', 'content_encoding' => 'aes128gcm']);
        }

        return $cliente;
    }

    private function simularPush(): void
    {
        $this->mock(WebPushDeliveryService::class, function ($mock): void {
            $mock->shouldReceive('auth')->andReturn(['VAPID' => ['subject' => 'mailto:t@example.com', 'publicKey' => 'p', 'privateKey' => 'k']]);
            $mock->shouldReceive('deliverToSubscriptions')->andReturn(['status' => 'sent', 'sent' => true, 'error' => null, 'subscriptions_sent' => 1, 'subscriptions_failed' => 0, 'subscriptions_skipped' => 0, 'invalidated' => 0, 'errors' => [], 'config_missing' => false]);
        });
    }

    public function test_campanha_enviada_vira_aviso_no_app_com_foto_e_logo_para_todos_do_clube(): void
    {
        [$empresa, , $token] = $this->loja();
        $comPush = $this->cliente($empresa, true);
        $semPush = $this->cliente($empresa, false);
        $promocao = Promocao::query()->create([
            'empresa_id' => $empresa->id, 'titulo' => 'Noite do casal', 'descricao' => 'Rodízio com drink.',
            'imagem' => 'promocoes/casal.jpg', 'notification_title' => 'Noite do casal', 'notification_body' => 'Ganhe 1 drink.',
            'validade' => now()->addDays(3)->toDateString(), 'ativo' => true, 'status' => Promocao::STATUS_ACTIVE,
        ]);
        $this->simularPush();

        $this->withToken($token)->postJson("/api/empresa/promocoes/{$promocao->id}/enviar")->assertOk();

        foreach ([$comPush, $semPush] as $cliente) {
            $aviso = Notification::query()->where('user_id', $cliente->id)->sole();
            $this->assertSame('Restaurante Torres: Noite do casal', $aviso->title);
            $this->assertSame($promocao->imageUrl(), $aviso->payload['imagem']);
            $this->assertSame('/storage/empresas/logos/torres.png', $aviso->payload['logo']);
            $this->assertSame('Restaurante Torres', $aviso->payload['empresa_nome']);
            $this->assertSame($empresa->id, $aviso->payload['empresa_id']);
            $this->assertSame($promocao->id, $aviso->payload['promocao_id']);
        }
    }

    public function test_aniversario_vira_aviso_no_app_com_a_foto_do_presente(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00', 'America/Sao_Paulo')->utc());
        [$empresa] = $this->loja();
        $bonus = BonusAniversario::query()->create([
            'empresa_id' => $empresa->id, 'titulo' => 'Presente', 'presente' => 'Presente', 'descricao' => 'Sobremesa grátis.',
            'imagem' => 'bonus_aniversario/bolo.jpg', 'notification_title' => 'Feliz aniversário', 'notification_body' => 'Seu presente chegou.', 'ativo' => true,
        ]);
        $aniversariante = $this->cliente($empresa, false, '1990-12-10');
        $this->simularPush();

        Artisan::call('bonus:aniversario');

        $aviso = Notification::query()->where('user_id', $aniversariante->id)->sole();
        $this->assertSame($bonus->imageUrl(), $aviso->payload['imagem']);
        $this->assertSame('/storage/empresas/logos/torres.png', $aviso->payload['logo']);
        $this->assertSame('aniversario', $aviso->type);
    }

    public function test_produto_novo_aparece_na_loja_na_hora(): void
    {
        [$empresa, , $token] = $this->loja();

        $this->getJson("/api/empresas/{$empresa->id}/produtos")->assertOk();
        $this->withToken($token)->postJson('/api/empresa/produtos', ['nome' => 'Feijoada', 'preco' => 39.9, 'categoria' => 'Refeições', 'tipo' => 'produto'])->assertSuccessful();

        $this->app['auth']->forgetGuards();
        $this->withHeaders(['Authorization' => ''])->getJson("/api/empresas/{$empresa->id}/produtos")->assertOk()->assertJsonFragment(['nome' => 'Feijoada']);
    }

    public function test_loja_salva_telefone_no_perfil(): void
    {
        [$empresa, , $token] = $this->loja();

        $this->withToken($token)->putJson('/api/empresa/perfil', ['empresa_telefone' => '(11) 4002-8922'])->assertOk();

        $this->assertSame('(11) 4002-8922', $empresa->fresh()->telefone);
    }

    public function test_bonus_de_adesao_e_de_aniversario_recebem_foto_ao_editar(): void
    {
        Storage::fake('public');
        [$empresa, , $token] = $this->loja();
        $adesao = BonusAdesao::query()->create(['empresa_id' => $empresa->id, 'titulo' => '10% de desconto', 'tipo_desconto' => 'porcentagem', 'valor_desconto' => 10, 'ativo' => true]);
        $aniversario = BonusAniversario::query()->create(['empresa_id' => $empresa->id, 'titulo' => 'Feliz aniversário!', 'presente' => 'Bolo', 'descricao' => 'Bolo', 'ativo' => true]);

        $this->withToken($token)->post("/api/empresa/bonus-adesao/{$adesao->id}", ['_method' => 'PUT', 'titulo' => '10% de desconto', 'imagem' => UploadedFile::fake()->image('a.jpg', 1200, 600)], ['Accept' => 'application/json'])->assertOk();
        $this->withToken($token)->post("/api/empresa/bonus-aniversario/{$aniversario->id}", ['_method' => 'PUT', 'descricao' => 'Bolo', 'imagem' => UploadedFile::fake()->image('b.jpg', 1200, 600)], ['Accept' => 'application/json'])->assertOk();

        $this->assertNotEmpty($adesao->fresh()->imagem);
        Storage::disk('public')->assertExists($adesao->fresh()->imagem);
        $this->assertNotEmpty($aniversario->fresh()->imagem);
        Storage::disk('public')->assertExists($aniversario->fresh()->imagem);
    }
}
