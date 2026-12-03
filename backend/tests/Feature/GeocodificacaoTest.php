<?php

namespace Tests\Feature;

use App\Jobs\GeocodificarEmpresa;
use App\Models\Empresa;
use App\Services\GeocodificacaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GeocodificacaoTest extends TestCase
{
    use RefreshDatabase;

    private function ligar(): void
    {
        config(['services.geocoder.enabled' => true]);
    }

    private function respostaPaulista(): void
    {
        Http::fake(['*' => Http::response([['lat' => '-23.5614', 'lon' => '-46.6559']], 200)]);
    }

    public function test_endereco_valido_retorna_coordenadas(): void
    {
        $this->respostaPaulista();

        $this->assertSame(['lat' => -23.5614, 'lng' => -46.6559], app(GeocodificacaoService::class)->coordenadas('Av. Paulista, 1000, São Paulo'));
    }

    public function test_resposta_vazia_retorna_null_e_nao_consulta_de_novo(): void
    {
        Http::fake(['*' => Http::response([], 200)]);
        $servico = app(GeocodificacaoService::class);

        $this->assertNull($servico->coordenadas('Rua Que Nao Existe 999'));
        $this->assertNull($servico->coordenadas('Rua Que Nao Existe 999'));

        Http::assertSentCount(1);
    }

    public function test_timeout_retorna_null_sem_lancar_excecao(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->assertNull(app(GeocodificacaoService::class)->coordenadas('Av. Paulista, 1000'));
    }

    public function test_erro_do_servidor_retorna_null_e_nao_fica_em_cache(): void
    {
        Http::fakeSequence()->push('erro', 503)->push([['lat' => '-23.5', 'lon' => '-46.6']], 200);
        $servico = app(GeocodificacaoService::class);

        $this->assertNull($servico->coordenadas('Av. Paulista, 1000'));
        $this->assertSame(['lat' => -23.5, 'lng' => -46.6], $servico->coordenadas('Av. Paulista, 1000'));
    }

    public function test_envia_user_agent_generico_e_restringe_ao_brasil(): void
    {
        $this->respostaPaulista();

        app(GeocodificacaoService::class)->coordenadas('Av. Paulista, 1000');

        Http::assertSent(function (Request $r) {
            $agente = $r->header('User-Agent')[0] ?? '';

            return str_contains($agente, 'Winvo')
                && ! str_contains($agente, '@')
                && str_contains($r->url(), 'countrycodes=br')
                && str_contains($r->url(), 'limit=1');
        });
    }

    public function test_mesmo_endereco_com_caixa_e_espacos_diferentes_usa_o_cache(): void
    {
        $this->respostaPaulista();
        $servico = app(GeocodificacaoService::class);

        $servico->coordenadas('Av. Paulista, 1000');
        $servico->coordenadas('  AV. PAULISTA,   1000 ');

        Http::assertSentCount(1);
    }

    public function test_endereco_vazio_nao_chama_o_servico(): void
    {
        Http::fake();

        $this->assertNull(app(GeocodificacaoService::class)->coordenadas('   '));

        Http::assertNothingSent();
    }

    public function test_cadastro_de_empresa_salva_coordenadas(): void
    {
        $this->ligar();
        $this->respostaPaulista();

        $empresa = Empresa::factory()->create(['endereco' => 'Av. Paulista, 1000, São Paulo', 'latitude' => null, 'longitude' => null]);

        $this->assertEqualsWithDelta(-23.5614, (float) $empresa->fresh()->latitude, 0.0001);
        $this->assertEqualsWithDelta(-46.6559, (float) $empresa->fresh()->longitude, 0.0001);
    }

    public function test_falha_na_geocodificacao_nao_impede_o_cadastro(): void
    {
        $this->ligar();
        Http::fake(fn () => throw new ConnectionException('fora do ar'));

        $empresa = Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => null, 'longitude' => null]);

        $this->assertNotNull(Empresa::find($empresa->id));
        $this->assertNull($empresa->fresh()->latitude);
    }

    public function test_fila_indisponivel_nao_impede_o_cadastro(): void
    {
        $this->ligar();
        config(['queue.default' => 'database']);
        \Illuminate\Support\Facades\Schema::drop('jobs');

        $empresa = Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => null, 'longitude' => null]);

        $this->assertNotNull(Empresa::find($empresa->id));
    }

    public function test_endereco_placeholder_nao_e_geocodificado(): void
    {
        $this->ligar();
        Http::fake();

        foreach (['Nao informado', 'Não informado', '-', 'N/A', '  '] as $endereco) {
            Empresa::factory()->create(['endereco' => $endereco, 'latitude' => null, 'longitude' => null]);
        }

        Http::assertNothingSent();
    }

    public function test_empresa_com_coordenadas_informadas_nao_e_geocodificada(): void
    {
        $this->ligar();
        Http::fake();

        Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => -23.5, 'longitude' => -46.6]);

        Http::assertNothingSent();
    }

    public function test_trocar_o_endereco_geocodifica_de_novo(): void
    {
        $this->ligar();
        $this->respostaPaulista();
        $empresa = Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => -1.0, 'longitude' => -1.0]);
        Http::assertNothingSent();

        $empresa->update(['endereco' => 'Av. Paulista, 1000, São Paulo']);

        $this->assertEqualsWithDelta(-23.5614, (float) $empresa->fresh()->latitude, 0.0001);
    }

    public function test_geocodificacao_desligada_por_config_nao_chama_o_servico(): void
    {
        Http::fake();

        Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => null, 'longitude' => null]);

        Http::assertNothingSent();
    }

    public function test_comando_enfileira_somente_empresas_com_endereco_e_sem_coordenada(): void
    {
        $sem = Empresa::factory()->create(['endereco' => 'Rua A, 1', 'latitude' => null, 'longitude' => null]);
        Empresa::factory()->create(['endereco' => 'Rua B, 2', 'latitude' => -23.5, 'longitude' => -46.6]);
        Queue::fake();

        $this->assertSame(0, Artisan::call('empresas:geocodificar'));

        Queue::assertPushed(GeocodificarEmpresa::class, 1);
        Queue::assertPushed(GeocodificarEmpresa::class, fn (GeocodificarEmpresa $job) => $job->empresaId === $sem->id);
    }
}
