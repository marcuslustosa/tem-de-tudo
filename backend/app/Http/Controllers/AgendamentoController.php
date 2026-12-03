<?php

namespace App\Http\Controllers;

use App\Exceptions\HorarioIndisponivel;
use App\Models\Agendamento;
use App\Models\Empresa;
use App\Models\Produto;
use App\Services\AgendamentoService;
use App\Support\IcsBuilder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class AgendamentoController extends Controller
{
    private const FUSO = 'America/Sao_Paulo';

    public function horariosLivres(Request $request, int $id, AgendamentoService $servico): JsonResponse
    {
        $dados = $request->validate([
            'data' => ['required', 'date_format:Y-m-d'],
            'servico_id' => ['required', 'integer'],
        ]);

        $empresa = Empresa::query()->publiclyVisible()->whereKey($id)->first();
        $item = $empresa ? Produto::query()->where('empresa_id', $empresa->id)->whereKey($dados['servico_id'])->first() : null;

        if ($empresa === null || $item === null) {
            return response()->json(['success' => false, 'message' => 'Serviço não encontrado.'], 404);
        }

        $dia = Carbon::createFromFormat('Y-m-d', $dados['data'], self::FUSO)->startOfDay();

        return response()->json(['success' => true, 'data' => $servico->horariosLivres($empresa, $item, $dia)]);
    }

    public function criar(Request $request, AgendamentoService $servico): JsonResponse
    {
        $dados = $request->validate([
            'empresa_id' => ['required', 'integer'],
            'servico_id' => ['required', 'integer'],
            'inicio' => ['required', 'date'],
        ]);

        $empresa = Empresa::query()->publiclyVisible()->whereKey($dados['empresa_id'])->first();
        $item = $empresa ? Produto::query()->where('empresa_id', $empresa->id)->whereKey($dados['servico_id'])->first() : null;

        if ($empresa === null || $item === null) {
            return response()->json(['success' => false, 'message' => 'Serviço não encontrado.'], 404);
        }

        try {
            $agendamento = $servico->reservar($empresa, $request->user(), $item, Carbon::parse($dados['inicio'], self::FUSO));
        } catch (HorarioIndisponivel $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'motivo' => $e->motivo], 422);
        }

        return response()->json(['success' => true, 'data' => $this->resumo($agendamento->load(['empresa:id,nome', 'servico:id,nome,duracao_min']))], 201);
    }

    public function listar(Request $request): JsonResponse
    {
        $itens = Agendamento::query()
            ->where('user_id', $request->user()->id)
            ->where('status', Agendamento::CONFIRMADO)
            ->where('fim', '>=', now())
            ->with(['empresa:id,nome', 'servico:id,nome,duracao_min'])
            ->orderBy('inicio')
            ->limit(50)
            ->get();

        return response()->json(['success' => true, 'data' => $itens->map(fn (Agendamento $a) => $this->resumo($a))->all()]);
    }

    public function cancelar(Request $request, int $id): JsonResponse
    {
        $agendamento = Agendamento::query()->where('user_id', $request->user()->id)->whereKey($id)->first();

        if ($agendamento === null) {
            return response()->json(['success' => false, 'message' => 'Agendamento não encontrado.'], 404);
        }

        $agendamento->update(['status' => Agendamento::CANCELADO]);

        return response()->json(['success' => true]);
    }

    public function icsDoCliente(Request $request, int $id, IcsBuilder $ics): Response|JsonResponse
    {
        $agendamento = Agendamento::query()
            ->where('user_id', $request->user()->id)
            ->where('status', Agendamento::CONFIRMADO)
            ->with(['empresa:id,nome,endereco', 'servico:id,nome'])
            ->find($id);

        if ($agendamento === null) {
            return response()->json(['success' => false, 'message' => 'Agendamento não encontrado.'], 404);
        }

        $titulo = trim(($agendamento->servico?->nome ?? 'Serviço') . ' - ' . ($agendamento->empresa?->nome ?? ''), ' -');

        return $this->calendario($ics->evento(
            "agendamento-{$agendamento->id}@winvo",
            $titulo,
            $agendamento->inicio,
            $agendamento->fim,
            (string) ($agendamento->empresa?->endereco ?? ''),
            'Agendado pelo Prime Clube',
        ), "agendamento-{$agendamento->id}.ics");
    }

    public function feedDaLoja(string $token, IcsBuilder $ics): Response|JsonResponse
    {
        $empresa = Empresa::query()->publiclyVisible()->where('agenda_token', $token)->first();

        if ($empresa === null) {
            return response()->json(['success' => false, 'message' => 'Agenda não encontrada.'], 404);
        }

        $eventos = Agendamento::query()
            ->where('empresa_id', $empresa->id)
            ->where('status', Agendamento::CONFIRMADO)
            ->where('fim', '>=', now()->subDay())
            ->with(['cliente:id,name', 'servico:id,nome'])
            ->orderBy('inicio')
            ->limit(500)
            ->get()
            ->map(function (Agendamento $a) use ($empresa) {
                $primeiroNome = Str::of((string) $a->cliente?->name)->trim()->before(' ')->toString();

                return [
                    "agendamento-{$a->id}@winvo",
                    trim(($a->servico?->nome ?? 'Serviço') . ' - ' . $primeiroNome, ' -'),
                    $a->inicio,
                    $a->fim,
                    (string) $empresa->endereco,
                    'Agendado pelo Prime Clube',
                ];
            })->all();

        return $this->calendario($ics->calendario('Agenda - ' . $empresa->nome, $eventos), 'agenda.ics');
    }

    private function calendario(string $conteudo, string $arquivo): Response
    {
        return response($conteudo, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "inline; filename=\"{$arquivo}\"",
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** @return array<string, mixed> */
    private function resumo(Agendamento $a): array
    {
        return [
            'id' => $a->id,
            'status' => $a->status,
            'inicio' => $a->inicio->copy()->setTimezone(self::FUSO)->toIso8601String(),
            'fim' => $a->fim->copy()->setTimezone(self::FUSO)->toIso8601String(),
            'empresa' => ['id' => $a->empresa?->id, 'nome' => $a->empresa?->nome],
            'servico' => ['id' => $a->servico?->id, 'nome' => $a->servico?->nome, 'duracao_min' => $a->servico?->duracao_min],
            'ics_url' => url("/api/cliente/agendamentos/{$a->id}.ics"),
        ];
    }
}
