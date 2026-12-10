<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Services\CardapioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardapioController extends Controller
{
    public function __construct(private readonly CardapioService $cardapio)
    {
    }

    public function ordenar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'secoes' => 'present|array|max:30',
            'secoes.*' => 'required|string|max:100',
        ]);
        $empresa = $this->lojaDoUsuario($request);
        if (!$empresa) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
        }

        return response()->json(['success' => true, 'data' => $this->cardapio->ordenar($empresa, $dados['secoes'])]);
    }

    public function renomear(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'de' => 'required|string|max:100',
            'para' => 'required|string|max:100',
        ]);
        $empresa = $this->lojaDoUsuario($request);
        if (!$empresa) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
        }

        return response()->json(['success' => true, 'data' => $this->cardapio->renomear($empresa, $dados['de'], $dados['para'])]);
    }

    private function lojaDoUsuario(Request $request): ?Empresa
    {
        return Empresa::query()->where('owner_id', $request->user()->id)->first();
    }
}
