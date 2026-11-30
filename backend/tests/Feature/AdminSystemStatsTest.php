<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminSystemStatsTest extends TestCase
{
    use RefreshDatabase;

    public function test_relatorios_admin_que_nunca_funcionaram_nao_ficam_expostos(): void
    {
        Sanctum::actingAs(User::factory()->create(['perfil' => 'admin', 'status' => 'ativo']));

        $this->getJson('/api/admin/system-stats')->assertNotFound();
        $this->getJson('/api/admin/login-stats')->assertNotFound();
        $this->getJson('/api/admin/security-events')->assertNotFound();
        $this->postJson('/api/admin/cleanup-logs')->assertNotFound();
    }
}
