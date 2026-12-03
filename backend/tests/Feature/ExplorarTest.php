<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExplorarTest extends TestCase
{
    use RefreshDatabase;

    private function html(): string
    {
        $this->assertFileExists(public_path('explorar.html'));

        return (string) file_get_contents(public_path('explorar.html'));
    }

    private function bundle(): string
    {
        return (string) file_get_contents(public_path('js/stitch-app.js'));
    }

    public function test_pagina_explorar_existe_e_carrega_bundle_e_leaflet_locais(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('data-page="explorar"', $html);
        $this->assertStringContainsString('/js/lib/leaflet/leaflet.js', $html);
        $this->assertStringContainsString('/js/lib/leaflet/leaflet.css', $html);
        $this->assertStringContainsString('/dist/stitch-app.min.js', $html);
        $this->assertFileExists(public_path('js/lib/leaflet/leaflet.js'));
        $this->assertFileExists(public_path('js/lib/leaflet/LICENSE'));
    }

    public function test_pagina_nao_carrega_nada_de_cdn_externo(): void
    {
        $this->assertDoesNotMatchRegularExpression('#(?:src|href)="https?://#', $this->html());
    }

    public function test_localizacao_so_e_pedida_depois_do_aceite_explicito(): void
    {
        $html = $this->html();
        $js = $this->bundle();

        $this->assertStringContainsString('id="explorarConsentimento"', $html);
        $this->assertStringContainsString('id="explorarUsarLocalizacao"', $html);

        $funcao = strpos($js, 'function pedirLocalizacaoExplorar');
        $this->assertNotFalse($funcao);
        $primeiroUso = strpos($js, 'getCurrentPosition', $funcao);
        $this->assertNotFalse($primeiroUso);
        $this->assertStringContainsString("winvo_localizacao_aceita", $js);
    }

    public function test_categorias_do_explorar_vem_da_api_e_nao_do_html(): void
    {
        $html = $this->html();

        $this->assertStringContainsString('id="explorarChips"', $html);
        $this->assertDoesNotMatchRegularExpression('/data-category-key="restaurantes"/', $html);
    }

    public function test_dock_do_cliente_aponta_para_explorar(): void
    {
        $js = $this->bundle();

        $this->assertMatchesRegularExpression("#label: 'Explorar', icon: '[a-z_]+', href: '/explorar\.html'#", $js);
    }

    public function test_bundle_ligou_a_pagina_explorar_no_mapa_de_handlers(): void
    {
        $this->assertMatchesRegularExpression('/\n\s+explorar: cliente\.explorar,/', $this->bundle());
    }

    public function test_config_do_mapa_usa_openstreetmap_fora_de_producao(): void
    {
        config(['services.mapas.tiles_url' => null]);

        $resposta = $this->getJson('/api/mapa/config')->assertOk();

        $this->assertStringContainsString('{z}/{x}/{y}', $resposta->json('tiles_url'));
        $this->assertStringContainsString('OpenStreetMap', $resposta->json('attribution'));
    }

    public function test_config_do_mapa_exige_provedor_em_producao(): void
    {
        config(['services.mapas.tiles_url' => null]);
        $this->app->detectEnvironment(fn () => 'production');

        $this->getJson('/api/mapa/config')->assertOk()->assertJsonPath('tiles_url', null);
    }

    public function test_config_do_mapa_respeita_variavel_do_provedor(): void
    {
        config(['services.mapas.tiles_url' => 'https://tiles.exemplo.test/{z}/{x}/{y}.png', 'services.mapas.attribution' => '© Exemplo']);
        $this->app->detectEnvironment(fn () => 'production');

        $this->getJson('/api/mapa/config')->assertOk()
            ->assertJsonPath('tiles_url', 'https://tiles.exemplo.test/{z}/{x}/{y}.png')
            ->assertJsonPath('attribution', '© Exemplo');
    }

    public function test_geocodificar_texto_devolve_coordenadas(): void
    {
        Http::fake(['*' => Http::response([['lat' => '-23.5614', 'lon' => '-46.6559']], 200)]);

        $this->getJson('/api/geocodificar?q=' . urlencode('Avenida Paulista, São Paulo'))
            ->assertOk()
            ->assertJsonPath('lat', -23.5614)
            ->assertJsonPath('lng', -46.6559);
    }

    public function test_geocodificar_tem_limite_global_para_nao_estourar_o_nominatim(): void
    {
        Http::fake(['*' => Http::response([['lat' => '-23.5', 'lon' => '-46.6']], 200)]);

        $this->getJson('/api/geocodificar?q=' . urlencode('Rua Um, 100, Sao Paulo'))->assertOk();
        $this->getJson('/api/geocodificar?q=' . urlencode('Rua Dois, 200, Sao Paulo'))->assertStatus(429);
        $this->getJson('/api/geocodificar?q=' . urlencode('Rua Um, 100, Sao Paulo'))->assertOk();

        Http::assertSentCount(1);
    }

    public function test_geocodificar_texto_curto_retorna_422(): void
    {
        Http::fake();

        $this->getJson('/api/geocodificar?q=ab')->assertStatus(422);
        $this->getJson('/api/geocodificar')->assertStatus(422);

        Http::assertNothingSent();
    }

    public function test_geocodificar_endereco_desconhecido_retorna_404(): void
    {
        Http::fake(['*' => Http::response([], 200)]);

        $this->getJson('/api/geocodificar?q=' . urlencode('lugar nenhum xyz'))->assertStatus(404)->assertJsonPath('success', false);
    }

    public function test_lista_de_empresas_aceita_slug_da_categoria(): void
    {
        $id = Categoria::query()->where('slug', 'padarias')->value('id');
        Empresa::factory()->create(['nome' => 'Pao Quente', 'categoria' => 'Padaria', 'ramo' => null, 'categoria_id' => $id]);
        Empresa::factory()->create(['nome' => 'Outra Loja', 'categoria' => 'Mercado', 'ramo' => null]);

        $nomes = array_column($this->getJson('/api/empresas?categoria=padarias')->assertOk()->json('data'), 'nome');

        $this->assertSame(['Pao Quente'], $nomes);
    }
}
