<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpiracaoTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_de_login_expira_depois_de_30_dias(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        $token = $cliente->createToken('auth_token')->plainTextToken;

        $this->travel(31)->days();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_token_de_login_vale_dentro_do_prazo(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        $token = $cliente->createToken('auth_token')->plainTextToken;

        $this->travel(29)->days();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/me')
            ->assertOk();
    }
}
