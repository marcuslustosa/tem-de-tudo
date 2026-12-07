<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadastroEmpresaSoPeloAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_empresa_nao_se_cadastra_sozinha(): void
    {
        config(['services.cadastro_empresa_publico' => false]);

        $this->postJson('/api/auth/register', [
            'perfil' => 'empresa', 'name' => 'Loja', 'email' => 'loja@exemplo.test',
            'password' => 'segredo123', 'password_confirmation' => 'segredo123', 'terms' => true,
        ])->assertStatus(403);

        $this->assertDatabaseMissing('users', ['email' => 'loja@exemplo.test']);
    }

    public function test_contato_entrega_link_e_qr_do_whatsapp(): void
    {
        config(['services.contato_whatsapp' => '(51) 98888-7777']);

        $resposta = $this->getJson('/api/contato')->assertOk();

        $this->assertStringStartsWith('https://wa.me/5551988887777?text=', $resposta->json('data.link'));
        $this->assertStringContainsString('<svg', $resposta->json('data.qr'));
    }

    public function test_contato_sem_numero_configurado_nao_inventa_link(): void
    {
        config(['services.contato_whatsapp' => null]);

        $this->getJson('/api/contato')->assertOk()->assertJsonPath('data.link', null);
    }
}
