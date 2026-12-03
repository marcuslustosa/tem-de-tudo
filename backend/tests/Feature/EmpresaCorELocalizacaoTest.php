<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmpresaCorELocalizacaoTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: Empresa, 2: array<string, string>} */
    private function loja(array $extra = []): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(array_merge(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE], $extra));

        return [$dono, $empresa, ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    public function test_loja_define_cor_hexadecimal_e_ela_aparece_na_pagina_publica(): void
    {
        [, $empresa, $cabecalho] = $this->loja();

        $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_cor' => '#1A2b3C'])->assertOk();

        $this->assertSame('#1A2b3C', $empresa->fresh()->cor_marca);
        $this->getJson("/api/empresas/{$empresa->id}")->assertOk()->assertJsonPath('data.cor_marca', '#1A2b3C');
        $this->withHeaders($cabecalho)->getJson('/api/empresa/perfil')->assertOk()->assertJsonPath('data.empresa.cor_marca', '#1A2b3C');
    }

    public function test_cor_invalida_e_recusada_e_vazia_limpa(): void
    {
        [, $empresa, $cabecalho] = $this->loja(['cor_marca' => '#112233']);

        foreach (['vermelho', '#12', '#GGGGGG', 'javascript:alert(1)', '#1122334'] as $invalida) {
            $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_cor' => $invalida])->assertStatus(422);
        }
        $this->assertSame('#112233', $empresa->fresh()->cor_marca);

        $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_cor' => null])->assertOk();
        $this->assertNull($empresa->fresh()->cor_marca);
    }

    public function test_usar_minha_localizacao_grava_na_empresa_e_nao_no_usuario(): void
    {
        [$dono, $empresa, $cabecalho] = $this->loja(['latitude' => null, 'longitude' => null]);

        $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_latitude' => -23.5505, 'empresa_longitude' => -46.6333])->assertOk();

        $this->assertEqualsWithDelta(-23.5505, (float) $empresa->fresh()->latitude, 0.00001);
        $this->assertEqualsWithDelta(-46.6333, (float) $empresa->fresh()->longitude, 0.00001);
        $this->assertNull($dono->fresh()->latitude);
    }

    public function test_coordenadas_fora_do_mapa_ou_incompletas_sao_recusadas(): void
    {
        [, $empresa, $cabecalho] = $this->loja(['latitude' => -10.0, 'longitude' => -40.0]);

        foreach ([
            ['empresa_latitude' => 91, 'empresa_longitude' => 0],
            ['empresa_latitude' => 0, 'empresa_longitude' => 181],
            ['empresa_latitude' => -23.5],
            ['empresa_longitude' => -46.6],
            ['empresa_latitude' => 'abc', 'empresa_longitude' => -46.6],
        ] as $corpo) {
            $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', $corpo)->assertStatus(422);
        }
        $this->assertEqualsWithDelta(-10.0, (float) $empresa->fresh()->latitude, 0.00001);
    }

    public function test_uma_loja_nao_altera_a_de_outra(): void
    {
        [, , $cabecalho] = $this->loja();
        [, $outra] = $this->loja(['latitude' => -1.0, 'longitude' => -1.0]);

        $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_latitude' => -23.5, 'empresa_longitude' => -46.6, 'empresa_cor' => '#ABCDEF'])->assertOk();

        $this->assertEqualsWithDelta(-1.0, (float) $outra->fresh()->latitude, 0.00001);
        $this->assertNull($outra->fresh()->cor_marca);
    }

    public function test_cliente_nao_acessa_o_perfil_da_loja(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->putJson('/api/empresa/perfil', ['empresa_cor' => '#112233'])->assertStatus(403);
    }

    public function test_trocar_o_endereco_sem_coordenadas_geocodifica_de_novo(): void
    {
        config(['services.geocoder.enabled' => true]);
        Http::fake(['*' => Http::response([['lat' => '-22.9', 'lon' => '-43.2']], 200)]);
        [, $empresa, $cabecalho] = $this->loja(['latitude' => -10.0, 'longitude' => -40.0]);

        $this->withHeaders($cabecalho)->putJson('/api/empresa/perfil', ['empresa_endereco' => 'Av. Atlântica, 1000, Rio de Janeiro'])->assertOk();

        $this->assertEqualsWithDelta(-22.9, (float) $empresa->fresh()->latitude, 0.0001);
    }
}
