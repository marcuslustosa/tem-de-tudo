<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcessosDoAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): string
    {
        return User::factory()->create(['perfil' => 'admin', 'status' => 'ativo'])->createToken('t')->plainTextToken;
    }

    private function lojista(string $loja = 'Restaurante Torres'): User
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo', 'name' => 'Fulano', 'email' => 'torres@exemplo.com']);
        Empresa::factory()->create(['owner_id' => $dono->id, 'nome' => $loja, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return $dono;
    }

    public function test_admin_acha_o_lojista_pelo_nome_da_loja(): void
    {
        $this->lojista();

        $this->withToken($this->admin())->getJson('/api/admin/acessos?busca=torres')
            ->assertOk()
            ->assertJsonPath('data.0.email', 'torres@exemplo.com')
            ->assertJsonPath('data.0.loja', 'Restaurante Torres')
            ->assertJsonPath('data.0.perfil', 'empresa');
    }

    public function test_gerar_senha_troca_a_senha_mostra_uma_vez_e_derruba_as_sessoes(): void
    {
        $dono = $this->lojista();
        $dono->createToken('celular');

        $senha = $this->withToken($this->admin())->putJson("/api/admin/acessos/{$dono->id}", ['gerar_senha' => true])
            ->assertOk()->json('data.senha');

        $this->assertIsString($senha);
        $this->assertGreaterThanOrEqual(10, strlen($senha));
        $this->assertTrue(Hash::check($senha, $dono->fresh()->password));
        $this->assertSame(0, $dono->tokens()->count());
        $this->postJson('/api/auth/login', ['email' => 'torres@exemplo.com', 'password' => $senha])->assertOk();
    }

    public function test_admin_troca_email_e_define_senha(): void
    {
        $dono = $this->lojista();

        $this->withToken($this->admin())->putJson("/api/admin/acessos/{$dono->id}", ['email' => 'novo@exemplo.com', 'senha' => 'Senha-forte-123'])
            ->assertOk()->assertJsonPath('data.email', 'novo@exemplo.com')->assertJsonPath('data.senha', null);

        $this->assertTrue(Hash::check('Senha-forte-123', $dono->fresh()->password));
    }

    public function test_validacoes_de_email_e_senha(): void
    {
        $dono = $this->lojista();
        User::factory()->create(['email' => 'ocupado@exemplo.com']);
        $token = $this->admin();

        $this->withToken($token)->putJson("/api/admin/acessos/{$dono->id}", ['email' => 'ocupado@exemplo.com'])->assertStatus(422);
        $this->withToken($token)->putJson("/api/admin/acessos/{$dono->id}", ['senha' => '123'])->assertStatus(422);
        $this->withToken($token)->putJson("/api/admin/acessos/{$dono->id}", [])->assertStatus(422);
    }

    public function test_nao_mexe_em_conta_de_admin(): void
    {
        $outroAdmin = User::factory()->create(['perfil' => 'admin', 'email' => 'chefe@exemplo.com']);

        $this->withToken($this->admin())->putJson("/api/admin/acessos/{$outroAdmin->id}", ['gerar_senha' => true])->assertNotFound();
        $this->withToken($this->admin())->getJson('/api/admin/acessos?busca=chefe')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_lojista_e_cliente_nao_usam_a_aba_de_acessos(): void
    {
        $dono = $this->lojista();
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $this->withToken($dono->createToken('t')->plainTextToken)->putJson("/api/admin/acessos/{$cliente->id}", ['gerar_senha' => true])->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->withToken($cliente->createToken('t')->plainTextToken)->getJson('/api/admin/acessos?busca=torres')->assertForbidden();
    }
}
