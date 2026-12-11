<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecursosDesligadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_pedidos_e_agenda_somem_da_api_quando_desligados(): void
    {
        config(['recursos.pedidos' => false, 'recursos.agenda' => false]);
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $loja = $dono->createToken('t')->plainTextToken;
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo'])->createToken('t')->plainTextToken;

        foreach (['/api/empresa/pedidos', '/api/empresa/agenda', '/api/empresa/servicos'] as $url) {
            $this->withToken($loja)->getJson($url)->assertNotFound();
        }
        $this->app['auth']->forgetGuards();
        foreach (['/api/cliente/pedidos', '/api/cliente/agendamentos'] as $url) {
            $this->withToken($cliente)->getJson($url)->assertNotFound();
        }
        $this->getJson("/api/empresas/{$empresa->id}/horarios-livres")->assertNotFound();
        $this->getJson('/api/recursos')->assertOk()->assertJsonPath('data.pedidos', false)->assertJsonPath('data.agenda', false);
    }
}
