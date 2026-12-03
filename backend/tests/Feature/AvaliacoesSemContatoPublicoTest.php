<?php

namespace Tests\Feature;

use App\Models\Avaliacao;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvaliacoesSemContatoPublicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_publica_mostra_so_o_nome_e_a_loja_ve_o_contato(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $cliente = User::factory()->create(['perfil' => 'cliente', 'name' => 'Bia', 'email' => 'bia@exemplo.test', 'telefone' => '(11) 90000-0000']);
        Avaliacao::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'estrelas' => 5, 'comentario' => 'Ótimo']);

        $publico = $this->getJson("/api/empresas/{$empresa->id}/avaliacoes")->assertOk();
        $this->assertSame('Bia', $publico->json('data.items.0.cliente.nome'));
        $this->assertStringNotContainsString('bia@exemplo.test', $publico->getContent());
        $this->assertStringNotContainsString('90000-0000', $publico->getContent());

        $loja = $this->withHeaders(['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson('/api/empresa/avaliacoes')->assertOk();
        $this->assertSame('bia@exemplo.test', $loja->json('data.items.0.cliente.email'));
    }
}
