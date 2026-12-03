<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DestaqueNovosClientesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function vincular(Empresa $empresa, int $quantos, string $quando): void
    {
        foreach (User::factory()->count($quantos)->create(['perfil' => 'cliente', 'status' => 'ativo']) as $cliente) {
            InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => $quando, 'bonus_adesao_resgatado' => false]);
        }
    }

    public function test_destaque_ordena_por_clientes_novos_no_mes_e_nao_por_avaliacoes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00', 'America/Sao_Paulo')->utc());
        $maisAvaliada = Empresa::factory()->create(['nome' => 'Mais Avaliada', 'total_avaliacoes' => 500, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $cresceu = Empresa::factory()->create(['nome' => 'Cresceu No Mes', 'total_avaliacoes' => 1, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $estavel = Empresa::factory()->create(['nome' => 'Estavel', 'total_avaliacoes' => 3, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $this->vincular($cresceu, 3, '2026-12-05 10:00:00');
        $this->vincular($estavel, 1, '2026-12-02 10:00:00');
        $this->vincular($maisAvaliada, 9, '2026-11-20 10:00:00');
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $resposta = $this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson('/api/cliente/dashboard')->assertOk();

        $this->assertSame(['Cresceu No Mes', 'Estavel', 'Mais Avaliada'], array_column($resposta->json('data.empresas_destaque'), 'nome'));
    }

    public function test_mes_conta_no_fuso_de_brasilia(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 12:00', 'America/Sao_Paulo')->utc());
        $a = Empresa::factory()->create(['nome' => 'Entrou 30 Nov noite', 'total_avaliacoes' => 10, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $b = Empresa::factory()->create(['nome' => 'Entrou 1 Dez cedo', 'total_avaliacoes' => 0, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $this->vincular($a, 2, Carbon::parse('2026-11-30 22:00', 'America/Sao_Paulo')->utc()->toDateTimeString());
        $this->vincular($b, 1, Carbon::parse('2026-12-01 01:00', 'America/Sao_Paulo')->utc()->toDateTimeString());
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $nomes = array_column($this->withHeaders(['Authorization' => 'Bearer ' . $cliente->createToken('t')->plainTextToken, 'Accept' => 'application/json'])
            ->getJson('/api/cliente/dashboard')->assertOk()->json('data.empresas_destaque'), 'nome');

        $this->assertSame('Entrou 1 Dez cedo', $nomes[0]);
    }
}
