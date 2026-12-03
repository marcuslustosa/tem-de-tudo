<?php

namespace Tests\Feature;

use App\Models\Consentimento;
use App\Models\User;
use App\Services\ConsentimentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConsentimentoTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(array $extra = []): User
    {
        return User::factory()->create(array_merge(['perfil' => 'cliente', 'status' => 'ativo', 'password' => Hash::make('senha-forte-123')], $extra));
    }

    private function como(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('lgpd')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function cadastro(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/auth/register', array_merge([
            'perfil' => 'cliente',
            'name' => 'Ana Cliente',
            'email' => 'ana.cliente@example.test',
            'telefone' => '(11) 98888-0000',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => true,
        ], $extra));
    }

    public function test_cadastro_sem_aceite_dos_termos_nao_cria_conta(): void
    {
        $resposta = $this->cadastro(['terms' => false]);

        $this->assertContains($resposta->getStatusCode(), [400, 422]);
        $this->assertDatabaseMissing('users', ['email' => 'ana.cliente@example.test']);
    }

    public function test_cadastro_grava_aceite_de_termos_e_privacidade_na_versao_atual(): void
    {
        $this->cadastro()->assertCreated();

        $usuario = User::query()->where('email', 'ana.cliente@example.test')->firstOrFail();
        $linhas = Consentimento::query()->where('user_id', $usuario->id)->get();

        $this->assertEqualsCanonicalizing(['termos', 'privacidade'], $linhas->pluck('tipo')->all());
        $this->assertSame([ConsentimentoService::VERSAO_ATUAL], $linhas->pluck('versao')->unique()->values()->all());
        $this->assertNotNull($linhas->first()->aceito_em);
    }

    public function test_endpoint_registra_aceite_com_versao_e_data(): void
    {
        $usuario = $this->cliente();

        $this->withHeaders($this->como($usuario))->postJson('/api/consentimentos', ['tipo' => 'localizacao'])
            ->assertCreated()
            ->assertJsonPath('data.tipo', 'localizacao')
            ->assertJsonPath('data.versao', ConsentimentoService::VERSAO_ATUAL);

        $this->assertDatabaseHas('consentimentos', ['user_id' => $usuario->id, 'tipo' => 'localizacao']);
    }

    public function test_aceite_repetido_na_mesma_versao_nao_duplica(): void
    {
        $usuario = $this->cliente();
        $servico = app(ConsentimentoService::class);

        $servico->registrar($usuario, 'termos', ConsentimentoService::VERSAO_ATUAL);
        $servico->registrar($usuario, 'termos', ConsentimentoService::VERSAO_ATUAL);

        $this->assertSame(1, Consentimento::query()->where('user_id', $usuario->id)->where('tipo', 'termos')->count());
    }

    public function test_tipo_invalido_retorna_422(): void
    {
        $usuario = $this->cliente();

        $this->withHeaders($this->como($usuario))->postJson('/api/consentimentos', ['tipo' => 'qualquer'])->assertStatus(422);
        $this->withHeaders($this->como($usuario))->postJson('/api/consentimentos', [])->assertStatus(422);
    }

    public function test_nova_versao_pede_novo_aceite(): void
    {
        $usuario = $this->cliente();
        $servico = app(ConsentimentoService::class);
        $servico->registrar($usuario, 'termos', '2020-01-01');
        $servico->registrar($usuario, 'privacidade', '2020-01-01');

        $antes = $this->withHeaders($this->como($usuario))->getJson('/api/consentimentos')->assertOk();
        $this->assertEqualsCanonicalizing(['termos', 'privacidade'], $antes->json('data.pendentes'));
        $this->assertSame(ConsentimentoService::VERSAO_ATUAL, $antes->json('data.versao'));

        $this->withHeaders($this->como($usuario))->postJson('/api/consentimentos', ['tipo' => 'termos'])->assertCreated();
        $this->withHeaders($this->como($usuario))->postJson('/api/consentimentos', ['tipo' => 'privacidade'])->assertCreated();

        $this->assertSame([], $this->withHeaders($this->como($usuario))->getJson('/api/consentimentos')->json('data.pendentes'));
        $this->assertSame(4, Consentimento::query()->where('user_id', $usuario->id)->count(), 'o historico das versoes antigas fica guardado');
    }

    public function test_quem_nunca_aceitou_tem_os_dois_aceites_pendentes(): void
    {
        $usuario = $this->cliente();

        $pendentes = $this->withHeaders($this->como($usuario))->getJson('/api/consentimentos')->json('data.pendentes');

        $this->assertEqualsCanonicalizing(['termos', 'privacidade'], $pendentes);
    }

    public function test_consentimentos_exigem_login(): void
    {
        $this->getJson('/api/consentimentos')->assertStatus(401);
        $this->postJson('/api/consentimentos', ['tipo' => 'termos'])->assertStatus(401);
    }

    public function test_exclusao_de_conta_remove_os_consentimentos_pelos_dois_caminhos(): void
    {
        foreach (['/api/auth/delete-account' => 'delete', '/api/privacy/delete-account' => 'post'] as $rota => $metodo) {
            $usuario = $this->cliente();
            app(ConsentimentoService::class)->registrar($usuario, 'termos', ConsentimentoService::VERSAO_ATUAL);
            app(ConsentimentoService::class)->registrar($usuario, 'localizacao', ConsentimentoService::VERSAO_ATUAL);

            $this->app['auth']->forgetGuards();
            $this->withHeaders($this->como($usuario))->{$metodo . 'Json'}($rota, ['password' => 'senha-forte-123'])->assertOk();

            $this->assertSame(0, Consentimento::query()->where('user_id', $usuario->id)->count(), "consentimentos restaram em {$rota}");
        }
    }

    public function test_config_legal_expoe_versao_e_so_os_dados_do_controlador_que_existem(): void
    {
        config(['privacy.controlador' => ['nome' => null, 'cnpj' => null, 'encarregado_email' => null]]);
        $vazio = $this->getJson('/api/legal/config')->assertOk();
        $this->assertSame(ConsentimentoService::VERSAO_ATUAL, $vazio->json('versao'));
        $this->assertNull($vazio->json('controlador.nome'));

        config(['privacy.controlador' => ['nome' => 'Winvo Tecnologia Ltda', 'cnpj' => null, 'encarregado_email' => 'privacidade@exemplo.test']]);
        $this->getJson('/api/legal/config')->assertJsonPath('controlador.nome', 'Winvo Tecnologia Ltda')->assertJsonPath('controlador.encarregado_email', 'privacidade@exemplo.test');
    }

    public function test_paginas_legais_existem_e_citam_a_lgpd(): void
    {
        foreach (['termos.html', 'termos_empresa.html', 'privacidade.html'] as $pagina) {
            $this->assertFileExists(public_path($pagina));
        }

        $privacidade = (string) file_get_contents(public_path('privacidade.html'));
        foreach (['Lei nº 13.709', 'localização', 'exportar', 'excluir', 'Nominatim', 'OpenStreetMap'] as $trecho) {
            $this->assertStringContainsString($trecho, $privacidade);
        }

        $empresa = (string) file_get_contents(public_path('termos_empresa.html'));
        foreach (['plano', 'agenda', 'dados dos clientes'] as $trecho) {
            $this->assertStringContainsString($trecho, $empresa);
        }

        $cadastro = (string) file_get_contents(public_path('criar_conta.html'));
        $this->assertStringContainsString('/privacidade.html', $cadastro);
        $this->assertStringContainsString('/termos_empresa.html', $cadastro);
    }

    public function test_paginas_legais_nao_usam_o_roxo_antigo_nem_cdn(): void
    {
        foreach (['termos.html', 'termos_empresa.html', 'privacidade.html'] as $pagina) {
            $html = (string) file_get_contents(public_path($pagina));
            $this->assertDoesNotMatchRegularExpression('/#4c1d95|app-header-gradient|(?:src|href)="https?:\/\//', $html, $pagina);
        }
    }

    public function test_front_pede_novo_aceite_e_so_localiza_depois_do_aceite(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));

        $this->assertStringContainsString("api.request('/consentimentos'", $js);
        $this->assertStringContainsString('function verificarNovoAceite', $js);
        $this->assertMatchesRegularExpression("/const requestLocation = \(\) => new Promise\(\(resolve\) => \{\s*if \(localStorage\.getItem\('winvo_localizacao_aceita'\) !== '1'\)/", $js);
    }
}
