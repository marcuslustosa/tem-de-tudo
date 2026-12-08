<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CadastroErroEmPortuguesTest extends TestCase
{
    use RefreshDatabase;

    public function test_erro_de_cadastro_diz_o_campo_em_portugues(): void
    {
        $resposta = $this->postJson('/api/auth/register', [
            'perfil' => 'cliente', 'name' => 'Ana', 'email' => 'ana@exemplo.test',
            'password' => 'segredo1', 'password_confirmation' => 'outra123', 'terms' => true,
        ])->assertStatus(422);

        $this->assertStringContainsString('não confere', $resposta->json('errors.password.0'));
    }
}
