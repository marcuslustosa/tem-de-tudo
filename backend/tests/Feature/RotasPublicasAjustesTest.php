<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RotasPublicasAjustesTest extends TestCase
{
    use RefreshDatabase;

    public function test_metricas_do_negocio_nao_sao_publicas(): void
    {
        $this->getJson('/api/metrics')->assertUnauthorized();
    }

    public function test_admin_ve_as_metricas(): void
    {
        Sanctum::actingAs(User::factory()->create(['perfil' => 'admin', 'status' => 'ativo']));

        $this->getJson('/api/metrics')->assertOk();
    }

    public function test_ranking_de_badges_responde_na_propria_rota(): void
    {
        $this->getJson('/api/badges/ranking')->assertOk()->assertJsonPath('success', true);
    }
}
