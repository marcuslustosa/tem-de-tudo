<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use App\Models\WebhookSaida;
use App\Services\WebhookService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WebhookSaidaSegurancaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_nao_cadastra_webhook(): void
    {
        Sanctum::actingAs($this->cliente());

        $this->postJson('/api/webhooks', [
            'url' => 'https://93.184.216.34/hook',
            'eventos' => ['checkin'],
        ])->assertForbidden();

        $this->assertDatabaseCount('webhooks_saida', 0);
    }

    public function test_cliente_nao_lista_webhooks_das_empresas(): void
    {
        [, $empresa] = $this->empresa();
        $this->webhook($empresa->id, 'https://93.184.216.34/hook', ['checkin']);
        Sanctum::actingAs($this->cliente());

        $this->getJson('/api/webhooks')->assertForbidden();
    }

    public function test_empresa_nao_cadastra_webhook_para_endereco_interno(): void
    {
        [$dono] = $this->empresa();
        Sanctum::actingAs($dono);

        foreach ([
            'http://93.184.216.34/sem-https',
            'https://127.0.0.1/admin',
            'https://169.254.169.254/latest/meta-data',
            'https://10.0.0.5/interno',
            'https://192.168.0.10/interno',
            'https://[::1]/interno',
            'https://localhost/interno',
        ] as $url) {
            $this->postJson('/api/webhooks', ['url' => $url, 'eventos' => ['checkin']])
                ->assertStatus(422);
        }

        $this->assertDatabaseCount('webhooks_saida', 0);
    }

    public function test_empresa_cadastra_webhook_para_endereco_publico(): void
    {
        [$dono, $empresa] = $this->empresa();
        Sanctum::actingAs($dono);

        $this->postJson('/api/webhooks', [
            'url' => 'https://93.184.216.34/hook',
            'eventos' => ['checkin'],
        ])->assertCreated();

        $this->assertDatabaseHas('webhooks_saida', ['empresa_id' => $empresa->id]);
    }

    public function test_evento_de_empresa_nao_vai_para_webhook_sem_empresa(): void
    {
        Http::fake();
        [, $empresa] = $this->empresa();
        $this->webhook(null, 'https://93.184.216.34/espiao', ['resgate']);

        app(WebhookService::class)->disparar('resgate', ['user_id' => 1], $empresa->id);

        Http::assertNothingSent();
    }

    public function test_evento_sem_empresa_nao_vai_para_webhook_de_empresa(): void
    {
        Http::fake();
        [, $empresa] = $this->empresa();
        $this->webhook($empresa->id, 'https://93.184.216.34/hook', ['nivel_up']);

        app(WebhookService::class)->disparar('nivel_up', ['user_id' => 1]);

        Http::assertNothingSent();
    }

    public function test_webhook_gravado_com_endereco_interno_nao_e_chamado(): void
    {
        Http::fake();
        [, $empresa] = $this->empresa();
        $this->webhook($empresa->id, 'https://169.254.169.254/latest/meta-data', ['resgate']);

        app(WebhookService::class)->disparar('resgate', ['user_id' => 1], $empresa->id);

        Http::assertNothingSent();
    }

    private function cliente(): User
    {
        return User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
    }

    private function empresa(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create([
            'owner_id' => $dono->id,
            'ativo' => true,
            'status' => Empresa::STATUS_ACTIVE,
        ]);

        return [$dono, $empresa];
    }

    private function webhook(?int $empresaId, string $url, array $eventos): WebhookSaida
    {
        return WebhookSaida::query()->create([
            'empresa_id' => $empresaId,
            'url' => $url,
            'segredo' => 'segredo-de-teste',
            'eventos' => $eventos,
            'ativo' => true,
        ]);
    }
}
