<?php

namespace Tests\Feature;

use App\Models\BonusAniversario;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\NotificacaoPush;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\BonusAniversarioService;
use App\Services\WebPushDeliveryService;
use Carbon\Carbon;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BonusAniversarioAgendadoTest extends TestCase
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

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $bonus = BonusAniversario::query()->create([
            'empresa_id' => $empresa->id, 'titulo' => 'Presente', 'presente' => 'Presente', 'descricao' => 'Passe na loja.',
            'notification_title' => 'Feliz aniversario', 'notification_body' => 'Seu presente chegou.', 'ativo' => true,
        ]);

        return [$empresa, $bonus, $dono];
    }

    private function clienteVinculado(Empresa $empresa, string $nascimento, bool $comPush = true): User
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'data_nascimento' => $nascimento]);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now()->subYear(), 'bonus_adesao_resgatado' => false]);

        if ($comPush) {
            PushSubscription::create(['user_id' => $cliente->id, 'endpoint' => 'https://push.example.com/' . $cliente->id, 'public_key' => 'k', 'auth_token' => 'a', 'p256dh' => 'k', 'auth' => 'a', 'content_encoding' => 'aes128gcm']);
        }

        return $cliente;
    }

    private function simularPush(int $vezes): void
    {
        $this->mock(WebPushDeliveryService::class, function ($mock) use ($vezes): void {
            $mock->shouldReceive('auth')->andReturn(['VAPID' => ['subject' => 'mailto:t@example.com', 'publicKey' => 'p', 'privateKey' => 'k']]);
            $mock->shouldReceive('deliverToSubscriptions')->times($vezes)->andReturn(['status' => 'sent', 'sent' => true, 'error' => null, 'subscriptions_sent' => 1, 'subscriptions_failed' => 0, 'subscriptions_skipped' => 0, 'invalidated' => 0, 'errors' => [], 'config_missing' => false]);
        });
    }

    public function test_cron_roda_as_10h_de_brasilia(): void
    {
        Artisan::call('schedule:list', ['--timezone' => 'America/Sao_Paulo']);

        $this->assertMatchesRegularExpression('/0\s+10 \* \* \*\s+php artisan bonus:aniversario/', Artisan::output());
    }

    public function test_envia_push_so_para_quem_faz_aniversario_hoje_e_uma_vez(): void
    {
        $this->agoraEmSp('2026-12-10 10:00');
        [$empresa] = $this->loja();
        $hoje = $this->clienteVinculado($empresa, '1990-12-10');
        $this->clienteVinculado($empresa, '1990-12-20');
        $this->simularPush(1);

        Artisan::call('bonus:aniversario');
        Artisan::call('bonus:aniversario');

        $this->assertSame(1, NotificacaoPush::where('tipo', 'aniversario')->where('status', 'sent')->count());
        $this->assertSame($hoje->id, (int) NotificacaoPush::where('tipo', 'aniversario')->value('user_id'));
    }

    public function test_botao_manual_nao_repete_quem_ja_recebeu_no_ano(): void
    {
        $this->agoraEmSp('2026-12-10 10:00');
        [$empresa, $bonus, $dono] = $this->loja();
        $this->clienteVinculado($empresa, '1990-12-10');
        $this->simularPush(1);
        Artisan::call('bonus:aniversario');

        $this->expectException(DomainException::class);
        app(BonusAniversarioService::class)->sendToEligibleCustomers($empresa, $bonus, $dono);
    }

    public function test_29_de_fevereiro_recebe_em_28_de_fevereiro_em_ano_nao_bissexto(): void
    {
        [$empresa] = $this->loja();
        $nascida = $this->clienteVinculado($empresa, '2000-02-29');
        $this->simularPush(1);

        $this->agoraEmSp('2027-02-27 10:00');
        Artisan::call('bonus:aniversario');
        $this->assertSame(0, NotificacaoPush::where('tipo', 'aniversario')->count());

        $this->agoraEmSp('2027-02-28 10:00');
        Artisan::call('bonus:aniversario');
        $this->assertSame($nascida->id, (int) NotificacaoPush::where('tipo', 'aniversario')->value('user_id'));

        $this->agoraEmSp('2027-03-01 10:00');
        Artisan::call('bonus:aniversario');
        $this->assertSame(1, NotificacaoPush::where('tipo', 'aniversario')->count());
    }

    public function test_cron_nao_depende_da_tabela_de_cupons(): void
    {
        $this->agoraEmSp('2026-12-10 10:00');
        [$empresa] = $this->loja();
        $this->clienteVinculado($empresa, '1990-12-10');
        $this->simularPush(1);

        $this->assertSame(0, Artisan::call('bonus:aniversario'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('cupons'));
    }
}
