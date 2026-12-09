<?php

namespace App\Services;

use App\Support\Geo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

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

        foreach ($this->variacoes($endereco) as $i => $consulta) {
            if ($i > 0) {
                Sleep::for(1)->second();
            }

            try {
                $resposta = Http::timeout(3)
                    ->acceptJson()
                    ->withHeaders(['User-Agent' => (string) config('services.geocoder.user_agent'), 'Accept-Language' => 'pt-BR'])
                    ->get((string) config('services.geocoder.url'), ['format' => 'jsonv2', 'limit' => 1, 'countrycodes' => 'br', 'q' => $consulta]);
            } catch (\Throwable $e) {
                Log::warning('geocodificacao indisponível: ' . $e->getMessage());

                return null;
            }

            if (! $resposta->successful()) {
                Log::warning('geocodificacao recusada', ['status' => $resposta->status()]);

                return null;
            }

            $primeiro = $resposta->json(0);
            $lat = is_array($primeiro) && isset($primeiro['lat']) ? (float) $primeiro['lat'] : null;
            $lng = is_array($primeiro) && isset($primeiro['lon']) ? (float) $primeiro['lon'] : null;

            if ($lat !== null && $lng !== null && Geo::valida($lat, $lng)) {
                break;
            }

            $lat = $lng = null;
        }

        if ($lat === null) {
            Cache::put($chave, self::NAO_ENCONTRADO, self::TTL_NAO_ACHADO);

            return null;
        }

        $coordenadas = ['lat' => $lat, 'lng' => $lng];
        Cache::put($chave, $coordenadas, self::TTL_ACHADO);

        return $coordenadas;
    }

    /** @return list<string> Do mais completo ao mais simples, sem nunca sobrar só a cidade. */
    private function variacoes(string $endereco): array
    {
        $semCep = (string) preg_replace('/(?:CEP:?\s*)?\b\d{5}-?\d{3}\b/iu', '', $endereco);
        $partes = array_values(array_filter(array_map(
            fn ($p) => trim($p, " \t-"),
            preg_split('/,|\s-\s/u', $semCep) ?: []
        ), fn ($p) => $p !== '' && ! preg_match('/^(?:loja|sala|apto?|apartamento|bloco|andar|quadra|lote)\b/iu', $p)));

        $lista = [$endereco];

        if (count($partes) >= 3) {
            $lista[] = implode(', ', $partes);
            $fimDaCidade = mb_strlen(end($partes)) === 2 ? 2 : 1;
            $inicio = isset($partes[1]) && preg_match('/^\d+/', $partes[1]) ? 2 : 1;
            $lista[] = implode(', ', array_merge(array_slice($partes, 0, $inicio), array_slice($partes, -$fimDaCidade)));
        }

        return array_values(array_unique($lista));
    }
}
