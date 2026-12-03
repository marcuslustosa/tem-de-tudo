<?php

namespace App\Support;

class Geo
{
    private const RAIO_TERRA_KM = 6371.0088;
    private const KM_POR_GRAU = 111.32;

    public static function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * self::RAIO_TERRA_KM * asin(min(1.0, sqrt($a)));
    }

    /** @return array{lat_min: float, lat_max: float, lng_min: float, lng_max: float} */
    public static function caixa(float $lat, float $lng, float $raioKm): array
    {
        $dLat = $raioKm / self::KM_POR_GRAU;
        $cos = cos(deg2rad($lat));
        $volta = $cos < 0.01;
        $dLng = $volta ? 180.0 : $raioKm / (self::KM_POR_GRAU * $cos);

        return [
            'lat_min' => max(-90.0, $lat - $dLat),
            'lat_max' => min(90.0, $lat + $dLat),
            'lng_min' => $volta ? -180.0 : max(-180.0, $lng - $dLng),
            'lng_max' => $volta ? 180.0 : min(180.0, $lng + $dLng),
        ];
    }

    public static function valida(float $lat, float $lng): bool
    {
        if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
            return false;
        }

        // 0,0 e o valor que sobra quando a coordenada nao foi informada.
        return ! ($lat === 0.0 && $lng === 0.0);
    }
}
