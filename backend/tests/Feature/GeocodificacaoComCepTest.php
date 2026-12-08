<?php

namespace Tests\Feature;

use App\Services\GeocodificacaoService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GeocodificacaoComCepTest extends TestCase
{
    public function test_tenta_de_novo_sem_cep_e_complemento(): void
    {
        Http::fake(fn ($pedido) => Http::response(
            str_contains(urldecode($pedido->url()), '40000') ? [] : [['lat' => '-12.99', 'lon' => '-38.51']]
        ));

        $achado = app(GeocodificacaoService::class)->coordenadas('Rua das Flores, 10, loja 2, Salvador - BA, 40000-000');

        $this->assertSame(['lat' => -12.99, 'lng' => -38.51], $achado);
    }

    public function test_nao_reduz_o_endereco_a_so_a_cidade(): void
    {
        Http::fake(['*' => Http::response([])]);

        $this->assertNull(app(GeocodificacaoService::class)->coordenadas('Rua Que Nao Existe, Salvador'));
        Http::assertSentCount(1);
    }
}
