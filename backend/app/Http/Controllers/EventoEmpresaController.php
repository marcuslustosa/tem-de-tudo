<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\EmpresaEvento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventoEmpresaController extends Controller
{
    private const DIAS_DO_RESUMO = 7;

    public function store(Request $request, int $id): JsonResponse
    {
        $dados = $request->validate(['tipo' => ['required', Rule::in(EmpresaEvento::TIPOS)]]);

        if (! Empresa::query()->publiclyVisible()->whereKey($id)->exists()) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
        }

        EmpresaEvento::create(['empresa_id' => $id, 'tipo' => $dados['tipo']]);

        return response()->json(['success' => true], 201);
    }

    public function resumo(Request $request): JsonResponse
    {
        $empresa = Empresa::query()->where('owner_id', $request->user()->id)->first();

        if ($empresa === null) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
        }

        $totais = EmpresaEvento::query()
            ->where('empresa_id', $empresa->id)
            ->where('created_at', '>=', now()->subDays(self::DIAS_DO_RESUMO))
            ->selectRaw('tipo, COUNT(*) AS total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        return response()->json([
            'success' => true,
            'data' => [
                'visualizacoes' => (int) ($totais['visualizacao'] ?? 0),
                'whatsapp' => (int) ($totais['whatsapp'] ?? 0),
                'rota' => (int) ($totais['rota'] ?? 0),
                'dias' => self::DIAS_DO_RESUMO,
            ],
        ]);
    }
}
