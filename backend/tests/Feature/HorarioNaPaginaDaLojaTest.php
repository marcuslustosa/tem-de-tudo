<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\EmpresaHorario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HorarioNaPaginaDaLojaTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pagina_da_loja_traz_horarios_e_se_esta_aberta(): void
    {
        $empresa = Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        EmpresaHorario::query()->create(['empresa_id' => $empresa->id, 'dia_semana' => 1, 'abre' => '09:00', 'fecha' => '18:00']);
        EmpresaHorario::query()->create(['empresa_id' => $empresa->id, 'dia_semana' => 6, 'abre' => '10:00', 'fecha' => '14:00']);

        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00', 'America/Sao_Paulo'));
        $this->getJson("/api/empresas/{$empresa->id}")
            ->assertOk()
            ->assertJsonPath('data.horarios', [
                ['dia_semana' => 1, 'abre' => '09:00', 'fecha' => '18:00'],
                ['dia_semana' => 6, 'abre' => '10:00', 'fecha' => '14:00'],
            ])
            ->assertJsonPath('data.aberto_agora', true);

        Carbon::setTestNow(Carbon::parse('2026-12-07 19:00', 'America/Sao_Paulo'));
        $this->getJson("/api/empresas/{$empresa->id}")->assertJsonPath('data.aberto_agora', false);
    }

    public function test_loja_sem_horario_cadastrado_nao_diz_se_esta_aberta(): void
    {
        $empresa = Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        $this->getJson("/api/empresas/{$empresa->id}")
            ->assertOk()
            ->assertJsonPath('data.horarios', [])
            ->assertJsonPath('data.aberto_agora', null);
    }
}
