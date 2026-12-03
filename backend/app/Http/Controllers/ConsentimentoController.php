<?php

namespace App\Http\Controllers;

use App\Services\ConsentimentoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ConsentimentoController extends Controller
{
    public function index(Request $request, ConsentimentoService $servico): JsonResponse
    {
        return response()->json(['success' => true, 'data' => [
            'versao' => ConsentimentoService::VERSAO_ATUAL,
            'pendentes' => $servico->pendentes($request->user()),
        ]]);
    }

    public function store(Request $request, ConsentimentoService $servico): JsonResponse
    {
        $dados = $request->validate(['tipo' => ['required', Rule::in(ConsentimentoService::TIPOS)]]);

        $aceite = $servico->registrar($request->user(), $dados['tipo']);

        return response()->json(['success' => true, 'data' => [
            'tipo' => $aceite->tipo,
            'versao' => $aceite->versao,
            'aceito_em' => $aceite->aceito_em->toIso8601String(),
        ]], 201);
    }

    /** Versao dos textos e dados do controlador, para as paginas legais; so devolve o que estiver configurado. */
    public function legal(): JsonResponse
    {
        $controlador = (array) config('privacy.controlador', []);

        return response()->json([
            'versao' => ConsentimentoService::VERSAO_ATUAL,
            'controlador' => [
                'nome' => $controlador['nome'] ?? null,
                'cnpj' => $controlador['cnpj'] ?? null,
                'encarregado_email' => $controlador['encarregado_email'] ?? null,
            ],
        ]);
    }
}
