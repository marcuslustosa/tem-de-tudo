<?php

namespace App\Http\Controllers;

use App\Services\DescobrirService;
use App\Support\Geo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DescobrirController extends Controller
{
    public function index(Request $request, DescobrirService $servico): JsonResponse
    {
        $dados = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'raio_km' => ['nullable', 'numeric', 'min:0.1'],
            'categoria' => ['nullable', 'string', 'max:80'],
            'q' => ['nullable', 'string', 'max:80'],
            'aberto_agora' => ['nullable', 'boolean'],
            'com_promocao' => ['nullable', 'boolean'],
            'pagina' => ['nullable', 'integer', 'min:1'],
            'por_pagina' => ['nullable', 'integer', 'min:1'],
        ]);

        $lat = (float) $dados['lat'];
        $lng = (float) $dados['lng'];

        if (! Geo::valida($lat, $lng)) {
            throw ValidationException::withMessages(['lat' => 'Coordenadas inválidas.']);
        }

        $resultado = $servico->buscar($lat, $lng, $dados, (int) ($dados['pagina'] ?? 1), (int) ($dados['por_pagina'] ?? 20));

        return response()->json(['success' => true] + $resultado);
    }

    public function promocoes(Request $request, DescobrirService $servico): JsonResponse
    {
        $dados = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'raio_km' => ['nullable', 'numeric', 'min:0.1'],
            'pagina' => ['nullable', 'integer', 'min:1'],
            'por_pagina' => ['nullable', 'integer', 'min:1'],
        ]);

        $resultado = $servico->promocoesPerto(
            (float) $dados['lat'],
            (float) $dados['lng'],
            (float) ($dados['raio_km'] ?? 5),
            (int) ($dados['pagina'] ?? 1),
            (int) ($dados['por_pagina'] ?? 20),
        );

        return response()->json(['success' => true] + $resultado);
    }
}
