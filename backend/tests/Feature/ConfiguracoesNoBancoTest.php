<?php

namespace Tests\Feature;

use App\Services\LoyaltyProgramService;
use App\Support\ConfiguracoesPlataforma;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConfiguracoesNoBancoTest extends TestCase
{
    use RefreshDatabase;

    public function test_configuracao_salva_sobrevive_a_um_deploy_sem_o_arquivo(): void
    {
        Storage::fake('local');

        ConfiguracoesPlataforma::salvar(['support_whatsapp' => '(51) 98888-7777', 'points_expiration_days' => 90]);
        Storage::fake('local');

        $configuracoes = app(LoyaltyProgramService::class)->settings();
        $this->assertSame('(51) 98888-7777', $configuracoes['support_whatsapp']);
        $this->assertSame(90, $configuracoes['points_expiration_days']);
    }
}
