<?php

namespace App\Http\Controllers;

use App\Models\CartaoFidelidadeMovimento;
use App\Models\Empresa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class VisitasEmpresaController extends Controller
{
    private const DIAS = 7;
    private const FUSO = 'America/Sao_Paulo';

    /** Visitas dos ultimos 7 dias: por dia, conta o cliente distinto que ganhou ponto. */
    public function resumo(Request $request): JsonResponse
    {
        $empresa = Empresa::query()->where('owner_id', $request->user()->id)->first();

        if ($empresa === null) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
        }

        $hoje = Carbon::now(self::FUSO)->startOfDay();
        $primeiroDia = $hoje->copy()->subDays(self::DIAS - 1);

        $porDia = [];
        for ($i = 0; $i < self::DIAS; $i++) {
            $porDia[$primeiroDia->copy()->addDays($i)->toDateString()] = [];
        }

        $linhas = CartaoFidelidadeMovimento::query()
            ->where('empresa_id', $empresa->id)
            ->where('tipo', CartaoFidelidadeMovimento::TYPE_EARNED)
            ->where('created_at', '>=', $primeiroDia->copy()->utc())
            ->select('user_id', 'created_at')
            ->cursor();

        $clientes = [];
        foreach ($linhas as $linha) {
            $dia = $linha->created_at->copy()->setTimezone(self::FUSO)->toDateString();

            if (isset($porDia[$dia])) {
                $porDia[$dia][(int) $linha->user_id] = true;
                $clientes[(int) $linha->user_id] = true;
            }
        }

        $dias = [];
        foreach ($porDia as $data => $ids) {
            $dias[] = ['data' => $data, 'visitas' => count($ids)];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'dias' => $dias,
                'visitas_semana' => array_sum(array_column($dias, 'visitas')),
                'clientes_semana' => count($clientes),
            ],
        ]);
    }
}
