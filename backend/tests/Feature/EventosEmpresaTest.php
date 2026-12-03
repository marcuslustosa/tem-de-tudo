<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventosEmpresaTest extends TestCase
{
    use RefreshDatabase;

    private function lojaAtiva(): Empresa
    {
        return Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
    }

    public function test_registra_evento_valido(): void
    {
        $empresa = $this->lojaAtiva();

        $this->postJson("/api/empresas/{$empresa->id}/eventos", ['tipo' => 'whatsapp'])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('empresa_eventos', ['empresa_id' => $empresa->id, 'tipo' => 'whatsapp']);
    }

    public function test_aceita_os_tres_tipos(): void
    {
        $empresa = $this->lojaAtiva();

        foreach (['visualizacao', 'whatsapp', 'rota'] as $tipo) {
            $this->postJson("/api/empresas/{$empresa->id}/eventos", ['tipo' => $tipo])->assertCreated();
        }

        $this->assertSame(3, DB::table('empresa_eventos')->count());
    }

    public function test_tipo_desconhecido_retorna_422(): void
    {
        $empresa = $this->lojaAtiva();

        $this->postJson("/api/empresas/{$empresa->id}/eventos", ['tipo' => 'clique-qualquer'])->assertStatus(422);
        $this->postJson("/api/empresas/{$empresa->id}/eventos", [])->assertStatus(422);
        $this->assertSame(0, DB::table('empresa_eventos')->count());
    }

    public function test_empresa_inexistente_retorna_404(): void
    {
        $this->postJson('/api/empresas/999999/eventos', ['tipo' => 'rota'])->assertStatus(404);
    }

    public function test_empresa_pendente_nao_recebe_eventos(): void
    {
        $pendente = Empresa::factory()->create(['ativo' => false, 'status' => Empresa::STATUS_PENDING]);

        $this->postJson("/api/empresas/{$pendente->id}/eventos", ['tipo' => 'rota'])->assertStatus(404);
    }

    public function test_nao_guarda_ip_nem_usuario(): void
    {
        $this->assertEqualsCanonicalizing(['id', 'empresa_id', 'tipo', 'created_at'], Schema::getColumnListing('empresa_eventos'));
    }

    public function test_painel_da_empresa_soma_ultimos_7_dias_so_da_propria_loja(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $minha = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $outra = $this->lojaAtiva();
        $token = $dono->createToken('visibilidade')->plainTextToken;

        $linha = fn (int $empresa, string $tipo, $quando) => ['empresa_id' => $empresa, 'tipo' => $tipo, 'created_at' => $quando];
        DB::table('empresa_eventos')->insert([
            $linha($minha->id, 'visualizacao', now()->subDays(1)),
            $linha($minha->id, 'visualizacao', now()->subDays(3)),
            $linha($minha->id, 'whatsapp', now()->subHours(2)),
            $linha($minha->id, 'rota', now()->subDays(8)),
            $linha($outra->id, 'visualizacao', now()->subDays(1)),
        ]);

        $this->withHeaders(['Authorization' => "Bearer {$token}", 'Accept' => 'application/json'])
            ->getJson('/api/empresa/visibilidade')
            ->assertOk()
            ->assertJsonPath('data.visualizacoes', 2)
            ->assertJsonPath('data.whatsapp', 1)
            ->assertJsonPath('data.rota', 0)
            ->assertJsonPath('data.dias', 7);
    }

    public function test_painel_exige_login_de_empresa(): void
    {
        $this->getJson('/api/empresa/visibilidade')->assertStatus(401);
    }

    public function test_comando_poda_remove_so_eventos_antigos(): void
    {
        $empresa = $this->lojaAtiva();
        DB::table('empresa_eventos')->insert([
            ['empresa_id' => $empresa->id, 'tipo' => 'visualizacao', 'created_at' => now()->subDays(120)],
            ['empresa_id' => $empresa->id, 'tipo' => 'visualizacao', 'created_at' => now()->subDays(10)],
        ]);

        $this->artisan('empresa-eventos:podar')->assertSuccessful();

        $this->assertSame(1, DB::table('empresa_eventos')->count());
    }

    public function test_pagina_da_loja_registra_visualizacao_whatsapp_e_rota(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));

        $this->assertStringContainsString('function registrarEventoLoja', $js);
        foreach (["'visualizacao'", "'whatsapp'", "'rota'"] as $tipo) {
            $this->assertStringContainsString("registrarEventoLoja(", $js);
            $this->assertStringContainsString($tipo, $js);
        }
        $this->assertStringContainsString('id="visibilidadeBox"', (string) file_get_contents(public_path('dashboard_parceiro.html')));
    }
}
