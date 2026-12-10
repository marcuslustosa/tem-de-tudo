<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\Promocao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromocaoUsadaSomeDaLojaTest extends TestCase
{
    use RefreshDatabase;

    public function test_promocao_validada_no_balcao_aparece_como_usada_na_pagina_da_loja(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $promocao = Promocao::query()->create([
            'empresa_id' => $empresa->id, 'titulo' => 'Sobremesa grátis', 'descricao' => 'Na compra de uma pizza.',
            'validade' => now()->addDays(3)->toDateString(), 'ativo' => true, 'status' => Promocao::STATUS_ACTIVE,
        ]);
        $cliente = User::factory()->create(['perfil' => 'cliente']);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now(), 'bonus_adesao_resgatado' => false]);
        $tokenCliente = $cliente->createToken('c')->plainTextToken;

        $this->withToken($dono->createToken('t')->plainTextToken)
            ->postJson("/api/empresa/promocoes/{$promocao->id}/validar", ['cliente_id' => $cliente->id])
            ->assertOk();
        $this->app['auth']->forgetGuards();

        $this->withToken($tokenCliente)->getJson("/api/empresas/{$empresa->id}/promocoes")
            ->assertOk()
            ->assertJsonPath('data.0.id', $promocao->id)
            ->assertJsonPath('data.0.viewer_status', 'redeemed');
    }

    public function test_visitante_sem_login_continua_vendo_as_promocoes_da_loja(): void
    {
        $empresa = Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        Promocao::query()->create([
            'empresa_id' => $empresa->id, 'titulo' => 'Sobremesa grátis', 'descricao' => 'Na compra de uma pizza.',
            'validade' => now()->addDays(3)->toDateString(), 'ativo' => true, 'status' => Promocao::STATUS_ACTIVE,
        ]);

        $this->getJson("/api/empresas/{$empresa->id}/promocoes")
            ->assertOk()
            ->assertJsonPath('data.0.viewer_status', 'available');
    }
}
