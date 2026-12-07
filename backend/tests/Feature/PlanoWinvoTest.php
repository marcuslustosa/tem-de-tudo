<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlanoWinvoTest extends TestCase
{
    use RefreshDatabase;

    private function rodarMigration(): void
    {
        (require database_path('migrations/2026_12_03_000004_plano_winvo_79.php'))->up();
    }

    public function test_migration_cria_plano_de_79_reais_uma_vez(): void
    {
        $this->rodarMigration();
        $this->rodarMigration();

        $planos = SubscriptionPlan::query()->where('name', 'winvo')->get();

        $this->assertCount(1, $planos);
        $plano = $planos->first();
        $this->assertSame(7900, $plano->monthly_price_cents);
        $this->assertSame('Prime Clube', $plano->display_name);
        $this->assertTrue($plano->is_active);
        $this->assertSame(100, (int) $plano->taxa_entrega_centavos);
        $this->assertNotEmpty($plano->features);
    }

    public function test_nao_sobrescreve_preco_alterado_pelo_admin(): void
    {
        SubscriptionPlan::query()->where('name', 'winvo')->update(['monthly_price_cents' => 9900]);

        $this->rodarMigration();

        $this->assertSame(9900, SubscriptionPlan::query()->where('name', 'winvo')->value('monthly_price_cents'));
    }

    public function test_planos_antigos_ficam_sem_taxa_de_entrega(): void
    {
        $this->assertSame(0, SubscriptionPlan::query()->where('name', '!=', 'winvo')->where('taxa_entrega_centavos', '>', 0)->count());
    }

    public function test_plano_padrao_e_o_winvo_e_cai_para_o_primeiro_se_ele_sumir(): void
    {
        $this->assertSame('winvo', SubscriptionPlan::padrao()?->name);

        SubscriptionPlan::query()->where('name', 'winvo')->update(['is_active' => false]);

        $this->assertNotSame('winvo', SubscriptionPlan::padrao()?->name);
        $this->assertNotNull(SubscriptionPlan::padrao());
    }

    public function test_taxa_de_entrega_fica_reservada_e_nao_entra_na_fatura(): void
    {
        $empresa = Empresa::factory()->create();
        $cobranca = app(BillingService::class);

        $fatura = $cobranca->generateInvoice($cobranca->createSubscription($empresa->id, 'winvo'));

        $this->assertSame(7900, $fatura->amount_cents);
        $this->assertSame(7900, $fatura->total_cents);
    }
}
