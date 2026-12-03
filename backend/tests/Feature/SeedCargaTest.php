<?php

namespace Tests\Feature;

use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SeedCargaTest extends TestCase
{
    use RefreshDatabase;

    public function test_recusa_rodar_em_producao_ou_homologacao(): void
    {
        foreach (['production', 'staging'] as $ambiente) {
            $this->app->detectEnvironment(fn () => $ambiente);

            $this->assertSame(1, Artisan::call('app:seed-carga', ['--empresas' => 5]), $ambiente);
        }

        $this->assertSame(0, DB::table('empresas')->count());
    }

    public function test_cria_a_quantidade_pedida_com_coordenadas_validas_e_visiveis(): void
    {
        $this->assertSame(0, Artisan::call('app:seed-carga', ['--empresas' => 120]));

        $this->assertSame(120, DB::table('empresas')->count());
        $this->assertSame(0, DB::table('empresas')->whereNull('latitude')->orWhereNull('longitude')->count());
        $this->assertSame(0, DB::table('empresas')->whereNull('categoria_id')->count());
        $this->assertSame(120, Empresa::query()->publiclyVisible()->count());
        $this->assertSame(120, DB::table('empresas')->distinct()->count('cnpj'));
        $this->assertGreaterThan(0, DB::table('empresa_horarios')->count());
        $this->assertGreaterThan(0, DB::table('promocoes')->count());
    }

    public function test_fica_dentro_de_uma_caixa_ao_redor_de_sao_paulo(): void
    {
        Artisan::call('app:seed-carga', ['--empresas' => 80]);

        $this->assertSame(0, DB::table('empresas')->where(fn ($q) => $q->where('latitude', '<', -24.2)->orWhere('latitude', '>', -22.9)->orWhere('longitude', '<', -47.3)->orWhere('longitude', '>', -45.9))->count());
    }

    public function test_limpar_remove_so_o_que_a_carga_criou(): void
    {
        $real = Empresa::factory()->create(['nome' => 'Loja de verdade', 'cnpj' => '11.111.111/0001-11']);
        Artisan::call('app:seed-carga', ['--empresas' => 30]);
        $this->assertSame(31, DB::table('empresas')->count());

        $this->assertSame(0, Artisan::call('app:seed-carga', ['--limpar' => true]));

        $this->assertSame([$real->id], DB::table('empresas')->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(0, DB::table('empresa_horarios')->count());
    }

    public function test_rodar_duas_vezes_nao_repete_cnpj(): void
    {
        Artisan::call('app:seed-carga', ['--empresas' => 20]);
        $this->assertSame(0, Artisan::call('app:seed-carga', ['--empresas' => 20]));

        $this->assertSame(40, DB::table('empresas')->distinct()->count('cnpj'));
    }
}
