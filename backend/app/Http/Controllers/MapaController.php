<?php

namespace App\Http\Controllers;

use App\Services\GeocodificacaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class MapaController extends Controller
{
    private const TILES_OSM = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    public function config(): JsonResponse
    {
        $url = config('services.mapas.tiles_url') ?: (app()->environment('production') ? null : self::TILES_OSM);

        return response()->json([
            'success' => true,
            'tiles_url' => $url,
            'attribution' => (string) config('services.mapas.attribution'),
        ]);
    }

    public function geocodificar(Request $request, GeocodificacaoService $servico): JsonResponse
    {
        $dados = $request->validate(['q' => ['required', 'string', 'min:5', 'max:200']]);

        // Uma consulta nova por segundo no total (regra do Nominatim); o que ja esta em cache nao conta.
        if (! $servico->emCache($dados['q']) && ! RateLimiter::attempt('geocodificar-web', 1, fn () => true, 1)) {
            return response()->json(['success' => false, 'message' => 'Muitas buscas ao mesmo tempo. Tente de novo em instantes.'], 429);
        }

        $coordenadas = $servico->coordenadas($dados['q']);

        if ($coordenadas === null) {
            return response()->json(['success' => false, 'message' => 'Não encontramos esse endereço. Tente incluir a cidade.'], 404);
        }

        return response()->json(['success' => true] + $coordenadas);
    }
}
