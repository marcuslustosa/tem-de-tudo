<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

// Pagamento acontece fora do sistema e o admin marca a empresa como paga (AGENTS.md).
class SemPagamentoOnlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_rotas_de_pagamento_online_nao_estao_expostas(): void
    {
        $this->postJson('/api/webhook/mercadopago', ['type' => 'payment', 'data' => ['id' => 1]])->assertNotFound();

        Sanctum::actingAs(User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']));

        $this->postJson('/api/pagamentos/pix', ['valor' => 10])->assertNotFound();
        $this->getJson('/api/pagamentos/meus')->assertNotFound();
        $this->getJson('/api/pagamentos/1/status')->assertNotFound();
        $this->postJson('/api/pagamentos/1/cancelar')->assertNotFound();
    }
}
