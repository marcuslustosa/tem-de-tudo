<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_distancia_sao_paulo_rio_fica_perto_de_360_km(): void
    {
        $km = Geo::distanciaKm(-23.5505, -46.6333, -22.9068, -43.1729);

        $this->assertEqualsWithDelta(360.0, $km, 5.0);
    }

    public function test_distancia_do_ponto_para_ele_mesmo_e_zero(): void
    {
        $this->assertSame(0.0, Geo::distanciaKm(-23.55, -46.63, -23.55, -46.63));
    }

    public function test_caixa_contem_ponto_dentro_do_raio(): void
    {
        $caixa = Geo::caixa(-23.5505, -46.6333, 5.0);

        // ponto a ~3 km ao norte e ~3 km ao leste
        $this->assertGreaterThanOrEqual($caixa['lat_min'], -23.5235);
        $this->assertLessThanOrEqual($caixa['lat_max'], -23.5235);
        $this->assertGreaterThanOrEqual($caixa['lng_min'], -46.6033);
        $this->assertLessThanOrEqual($caixa['lng_max'], -46.6033);
    }

    public function test_caixa_perto_do_polo_nao_gera_divisao_por_zero(): void
    {
        $caixa = Geo::caixa(89.999, 10.0, 5.0);

        $this->assertSame(-180.0, $caixa['lng_min']);
        $this->assertSame(180.0, $caixa['lng_max']);
        $this->assertLessThanOrEqual(90.0, $caixa['lat_max']);
    }

    public function test_coordenadas_validas(): void
    {
        $this->assertTrue(Geo::valida(-23.5, -46.6));
        $this->assertFalse(Geo::valida(91.0, 0.0));
        $this->assertFalse(Geo::valida(0.0, -181.0));
        $this->assertFalse(Geo::valida(0.0, 0.0), 'ponto 0,0 e coordenada ausente salva como zero');
    }
}
