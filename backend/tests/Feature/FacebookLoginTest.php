<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FacebookLoginTest extends TestCase
{
    use RefreshDatabase;

    private function ligar(): void
    {
        config(['services.facebook.client_id' => '123', 'services.facebook.client_secret' => 'segredo', 'services.facebook.redirect' => 'https://winvo.test/api/auth/facebook/callback']);
    }

    private function facebookResponde(array $perfil): void
    {
        Http::fake([
            'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'tk', 'token_type' => 'bearer']),
            'graph.facebook.com/*/me*' => Http::response($perfil),
        ]);
    }

    private ?string $navegador = null;

    private function estadoValido(): string
    {
        $this->ligar();
        $resposta = $this->get('/api/auth/facebook/redirect');
        $this->navegador = $resposta->getCookie('fb_nav', false)?->getValue();
        $this->assertNotEmpty($this->navegador);
        parse_str((string) parse_url($resposta->headers->get('Location'), PHP_URL_QUERY), $q);

        return $q['state'];
    }

    private function noMesmoNavegador(): static
    {
        return $this->withCredentials()->withUnencryptedCookie('fb_nav', (string) $this->navegador);
    }

    private function codigoDoRedirect(string $local): ?string
    {
        parse_str((string) parse_url($local, PHP_URL_QUERY), $q);

        return $q['fb'] ?? null;
    }

    public function test_sem_chaves_fica_desligado(): void
    {
        config(['services.facebook.client_id' => null, 'services.facebook.client_secret' => null]);

        $this->getJson('/api/auth/facebook/status')->assertOk()->assertJsonPath('enabled', false);
        $this->get('/api/auth/facebook/redirect')->assertRedirect('/entrar.html?fb_erro=desativado');
    }

    public function test_redirect_manda_para_o_facebook_com_state(): void
    {
        $this->ligar();
        $this->getJson('/api/auth/facebook/status')->assertJsonPath('enabled', true);

        $local = $this->get('/api/auth/facebook/redirect')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://www.facebook.com/', $local);
        parse_str((string) parse_url($local, PHP_URL_QUERY), $q);
        $this->assertSame('123', $q['client_id']);
        $this->assertSame('https://winvo.test/api/auth/facebook/callback', $q['redirect_uri']);
        $this->assertSame('email,public_profile', $q['scope']);
        $this->assertGreaterThanOrEqual(32, strlen($q['state']));
    }

    public function test_state_desconhecido_ou_reusado_e_recusado(): void
    {
        $this->ligar();
        $this->get('/api/auth/facebook/callback?code=abc&state=inventado')->assertRedirect('/entrar.html?fb_erro=sessao');

        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '999', 'name' => 'Bia Face', 'email' => 'bia@exemplo.test']);
        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}");
        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=sessao');
    }

    public function test_novo_cliente_entra_e_o_codigo_so_vale_uma_vez(): void
    {
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '999', 'name' => 'Bia Face', 'email' => 'Bia@Exemplo.test']);

        $codigo = $this->codigoDoRedirect($this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->headers->get('Location'));
        $this->assertNotNull($codigo);

        $user = User::query()->where('facebook_id', '999')->sole();
        $this->assertSame('bia@exemplo.test', $user->email);
        $this->assertSame('cliente', $user->perfil);
        $this->assertSame('ativo', $user->status);

        $resposta = $this->noMesmoNavegador()->postJson('/api/auth/facebook/troca', ['codigo' => $codigo])->assertOk();
        $this->assertNotEmpty($resposta->json('token'));
        $this->assertSame('cliente', $resposta->json('user.perfil'));
        $this->assertSame('/meus_pontos.html', $resposta->json('redirect_to'));
        $this->noMesmoNavegador()->postJson('/api/auth/facebook/troca', ['codigo' => $codigo])->assertStatus(422);
    }

    public function test_conta_criada_com_senha_nao_e_vinculada_pelo_email(): void
    {
        $existente = User::factory()->create(['email' => 'bia@exemplo.test', 'perfil' => 'cliente', 'status' => 'ativo']);
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '999', 'name' => 'Bia Face', 'email' => 'bia@exemplo.test']);

        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=existe');

        $this->assertNull($existente->fresh()->facebook_id);
        $this->assertSame(1, User::query()->where('email', 'bia@exemplo.test')->count());
    }

    public function test_callback_e_troca_em_outro_navegador_sao_recusados(): void
    {
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '999', 'name' => 'Bia Face', 'email' => 'bia@exemplo.test']);

        $this->withUnencryptedCookie('fb_nav', 'outro-navegador')->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=sessao');
        $this->assertSame(0, User::query()->count());

        $estado = $this->estadoValido();
        $codigo = $this->codigoDoRedirect($this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->headers->get('Location'));
        $this->withCredentials()->withUnencryptedCookie('fb_nav', 'outro-navegador')->postJson('/api/auth/facebook/troca', ['codigo' => $codigo])->assertStatus(422);
        $this->noMesmoNavegador()->postJson('/api/auth/facebook/troca', ['codigo' => $codigo])->assertOk();
    }

    public function test_conta_de_loja_ou_admin_nao_entra_pelo_facebook(): void
    {
        User::factory()->create(['email' => 'loja@exemplo.test', 'perfil' => 'empresa', 'status' => 'ativo']);
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '777', 'name' => 'Loja', 'email' => 'loja@exemplo.test']);

        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=conta');
        $this->assertNull(User::query()->where('email', 'loja@exemplo.test')->value('facebook_id'));
    }

    public function test_sem_email_ou_cancelado_volta_com_aviso(): void
    {
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '555', 'name' => 'Sem Email']);
        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=email');

        $outro = $this->estadoValido();
        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?error=access_denied&state={$outro}")->assertRedirect('/entrar.html?fb_erro=cancelado');
        $this->assertSame(0, User::query()->whereNotNull('facebook_id')->count());
    }

    public function test_conta_inativa_nao_entra(): void
    {
        User::factory()->create(['email' => 'bia@exemplo.test', 'perfil' => 'cliente', 'status' => 'inativo', 'facebook_id' => '999']);
        $estado = $this->estadoValido();
        $this->facebookResponde(['id' => '999', 'name' => 'Bia', 'email' => 'bia@exemplo.test']);

        $this->noMesmoNavegador()->get("/api/auth/facebook/callback?code=abc&state={$estado}")->assertRedirect('/entrar.html?fb_erro=inativa');
    }
}
