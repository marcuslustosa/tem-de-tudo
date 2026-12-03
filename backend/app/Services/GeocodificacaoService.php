<?php

namespace App\Services;

use App\Support\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeocodificacaoService
{
    private const NAO_ENCONTRADO = 'nao-encontrado';
    private const TTL_ACHADO = 60 * 60 * 24 * 30;
    private const TTL_NAO_ACHADO = 60 * 60 * 24;

    public function emCache(string $endereco): bool
    {
        $normalizado = mb_strtolower((string) preg_replace('/\s+/', ' ', trim($endereco)));

        return $normalizado !== '' && Cache::has('geocode:' . md5($normalizado));
    }

    /** @return array{lat: float, lng: float}|null Nunca lanca: falha de rede ou resposta ruim devolve null. */
    public function coordenadas(string $endereco): ?array
    {
        $normalizado = mb_strtolower((string) preg_replace('/\s+/', ' ', trim($endereco)));

        if ($normalizado === '') {
            return null;
        }

        $chave = 'geocode:' . md5($normalizado);
        $guardado = Cache::get($chave);

        if (is_array($guardado)) {
            return $guardado;
        }

        if ($guardado === self::NAO_ENCONTRADO) {
            return null;
        }

        try {
            $resposta = Http::timeout(3)
                ->acceptJson()
                ->withHeaders(['User-Agent' => (string) config('services.geocoder.user_agent'), 'Accept-Language' => 'pt-BR'])
                ->get((string) config('services.geocoder.url'), ['format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'br', 'q' => $endereco]);
        } catch (\Throwable $e) {
            Log::info('geocodificacao indisponivel: ' . $e->getMessage());

            return null;
        }

        if (! $resposta->successful()) {
            return null;
        }

        $primeiro = $resposta->json(0);
        $lat = is_array($primeiro) && isset($primeiro['lat']) ? (float) $primeiro['lat'] : null;
        $lng = is_array($primeiro) && isset($primeiro['lon']) ? (float) $primeiro['lon'] : null;

        if ($lat === null || $lng === null || ! Geo::valida($lat, $lng)) {
            Cache::put($chave, self::NAO_ENCONTRADO, self::TTL_NAO_ACHADO);

            return null;
        }

        $coordenadas = ['lat' => $lat, 'lng' => $lng];
        Cache::put($chave, $coordenadas, self::TTL_ACHADO);

        return $coordenadas;
    }
}
