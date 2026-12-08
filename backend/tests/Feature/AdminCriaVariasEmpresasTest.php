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
                ->postJson('/api/admin/empresas', ['nome' => "Loja {$n}", 'email' => "{$n}@loja.test", 'senha' => 'segredo123'])
                ->assertCreated();
        }
    }
}
