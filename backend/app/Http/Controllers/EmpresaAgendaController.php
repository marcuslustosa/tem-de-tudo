<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\EmpresaHorario;
use App\Models\Produto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmpresaAgendaController extends Controller
{
    public function horarios(Request $request): JsonResponse
    {
        $empresa = $this->daLoja($request);

        if ($empresa === null) {
            return $this->semLoja();
        }

        $linhas = EmpresaHorario::query()->where('empresa_id', $empresa->id)->orderBy('dia_semana')->orderBy('abre')->get();

        return response()->json(['success' => true, 'data' => $linhas->map(fn (EmpresaHorario $h) => [
            'dia_semana' => (int) $h->dia_semana,
            'abre' => substr((string) $h->abre, 0, 5),
            'fecha' => substr((string) $h->fecha, 0, 5),
        ])->all()]);
    }

    public function salvarHorarios(Request $request): JsonResponse
    {
        $empresa = $this->daLoja($request);

        if ($empresa === null) {
            return $this->semLoja();
        }

        $dados = $request->validate([
            'horarios' => ['present', 'array', 'max:28'],
            'horarios.*.dia_semana' => ['required', 'integer', 'between:0,6'],
            'horarios.*.abre' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'horarios.*.fecha' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ]);

        foreach ($dados['horarios'] as $i => $linha) {
            if ($linha['abre'] === $linha['fecha']) {
                throw ValidationException::withMessages(["horarios.{$i}.fecha" => 'O horário de fechar deve ser diferente do de abrir.']);
            }
        }

        DB::transaction(function () use ($empresa, $dados) {
            EmpresaHorario::query()->where('empresa_id', $empresa->id)->delete();

            foreach ($dados['horarios'] as $linha) {
                EmpresaHorario::query()->create([
                    'empresa_id' => $empresa->id,
                    'dia_semana' => $linha['dia_semana'],
                    'abre' => $linha['abre'],
                    'fecha' => $linha['fecha'],
                ]);
            }
        });

        return response()->json(['success' => true]);
    }

    public function servicos(Request $request): JsonResponse
    {
        $empresa = $this->daLoja($request);

        if ($empresa === null) {
            return $this->semLoja();
        }

        $itens = Produto::query()->where('empresa_id', $empresa->id)->where('tipo', 'servico')->orderBy('nome')->get(['id', 'nome', 'preco', 'duracao_min']);

        return response()->json(['success' => true, 'data' => $itens->all()]);
    }

    public function agenda(Request $request): JsonResponse
    {
        $empresa = $this->daLoja($request);

        if ($empresa === null) {
            return $this->semLoja();
        }

        $itens = $empresa->agendamentos()
            ->where('status', 'confirmado')
            ->where('fim', '>=', now())
            ->with(['cliente:id,name', 'servico:id,nome'])
            ->orderBy('inicio')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'link_assinatura' => 'webcal://' . preg_replace('#^https?://#', '', rtrim((string) config('app.url'), '/')) . "/api/agenda/{$empresa->tokenDaAgenda()}.ics",
            'data' => $itens->map(fn ($a) => [
                'id' => $a->id,
                'inicio' => $a->inicio->copy()->setTimezone('America/Sao_Paulo')->toIso8601String(),
                'cliente' => (string) $a->cliente?->name,
                'servico' => (string) $a->servico?->nome,
            ])->all(),
        ]);
    }

    private function daLoja(Request $request): ?Empresa
    {
        return Empresa::query()->where('owner_id', $request->user()->id)->first();
    }

    private function semLoja(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Empresa não encontrada.'], 404);
    }
}
