<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCriaVariasEmpresasTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cria_duas_empresas_sem_cnpj(): void
    {
        $admin = User::factory()->create(['perfil' => 'admin', 'status' => 'ativo']);
        $cabecalhos = ['Authorization' => 'Bearer ' . $admin->createToken('t')->plainTextToken];

        foreach (['um', 'dois'] as $n) {
            $this->withHeaders($cabecalhos)
                ->postJson('/api/admin/empresas', ['nome' => "Loja {$n}", 'email' => "{$n}@loja.test", 'senha' => 'segredo123', 'endereco' => 'Rua das Flores, 10, Salvador'])
                ->assertCreated();
        }
    }

    public function test_empresa_sem_endereco_e_recusada(): void
    {
        $admin = User::factory()->create(['perfil' => 'admin', 'status' => 'ativo']);

        $this->withHeaders(['Authorization' => 'Bearer ' . $admin->createToken('t')->plainTextToken])
            ->postJson('/api/admin/empresas', ['nome' => 'Loja', 'email' => 'x@loja.test', 'senha' => 'segredo123'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('endereco');
    }
}
