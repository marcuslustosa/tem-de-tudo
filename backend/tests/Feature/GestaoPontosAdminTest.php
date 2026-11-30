<?php

namespace Tests\Feature;

use App\Models\Ponto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GestaoPontosAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_estatisticas_trazem_os_totais_da_tela_de_gestao_de_pontos(): void
    {
        $ana = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'pontos' => 70]);
        User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'pontos' => 0]);
        Ponto::query()->create(['user_id' => $ana->id, 'pontos' => 100, 'tipo' => 'ganho', 'descricao' => 'Compra']);
        Ponto::query()->create(['user_id' => $ana->id, 'pontos' => 30, 'tipo' => 'resgate', 'descricao' => 'Brinde']);
        Sanctum::actingAs(User::factory()->create(['perfil' => 'admin', 'status' => 'ativo']));

        $this->getJson('/api/admin/pontos/estatisticas')
            ->assertOk()
            ->assertJsonPath('data.pontos_emitidos_total', 100)
            ->assertJsonPath('data.pontos_resgatados_total', 30)
            ->assertJsonPath('data.saldo_ativo', 70)
            ->assertJsonPath('data.usuarios_com_pontos', 1);
    }
}
