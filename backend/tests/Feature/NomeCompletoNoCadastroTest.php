<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomeCompletoNoCadastroTest extends TestCase
{
    use RefreshDatabase;

    private function cadastro(string $nome, string $email): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/auth/register', [
            'perfil' => 'cliente', 'name' => $nome, 'email' => $email,
            'password' => 'senha123', 'password_confirmation' => 'senha123', 'terms' => true,
        ]);
    }

    public function test_cliente_precisa_informar_nome_e_sobrenome(): void
    {
        $this->cadastro('Gabriel', 'um@teste.com')->assertStatus(422)->assertJsonValidationErrors('name');
        $this->cadastro('  Gabriel   ', 'dois@teste.com')->assertStatus(422)->assertJsonValidationErrors('name');
        $this->cadastro('Gabriel Araujo', 'tres@teste.com')->assertStatus(201);
    }
}
