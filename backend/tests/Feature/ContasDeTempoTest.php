<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use App\Services\FraudDetectionService;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContasDeTempoTest extends TestCase
{
    use RefreshDatabase;

    public function test_transacao_antiga_nao_e_tratada_como_robo(): void
    {
        $user = User::factory()->create();
        app(LedgerService::class)->credit($user->id, 10, 'Compra de ontem');
        $this->travel(1)->days();

        $resultado = app(FraudDetectionService::class)->validateTransaction($user->id, ['device_id' => 'aparelho-1', 'ip' => '10.0.0.1']);

        $this->assertTrue($resultado['allowed'], $resultado['reason'] ?? '');
    }

    public function test_dias_de_atraso_da_fatura_sao_positivos(): void
    {
        $fatura = new Invoice(['status' => 'overdue', 'due_date' => now()->subDays(10)]);

        $this->assertSame(10, $fatura->daysSinceDue());
    }
}
