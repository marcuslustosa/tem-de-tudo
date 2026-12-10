<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AvisoDePontoGanhoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_recebe_aviso_quando_a_loja_carimba_a_visita(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'nome' => 'Pizzaria Torres', 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $token = $dono->createToken('t')->plainTextToken;
        $cartao = (int) $this->withToken($token)->postJson('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Cartão', 'recompensa_descricao' => 'Pizza grátis', 'pontos_necessarios' => 10, 'ativo' => true,
        ])->assertCreated()->json('data.id');
        $cliente = User::factory()->create(['perfil' => 'cliente']);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now(), 'bonus_adesao_resgatado' => false]);

        $this->withToken($token)->postJson("/api/empresa/cartao-fidelidade/{$cartao}/clientes/{$cliente->id}/adicionar-ponto")->assertOk();

        $aviso = Notification::query()->where('user_id', $cliente->id)->latest('id')->first();
        $this->assertNotNull($aviso);
        $this->assertSame('ponto', $aviso->type);
        $this->assertSame('Pizzaria Torres: Você ganhou 1 ponto', $aviso->title);
        $this->assertStringContainsString('1 de 10', $aviso->message);
        $this->assertSame($empresa->id, (int) $aviso->payload['empresa_id']);
    }
}
