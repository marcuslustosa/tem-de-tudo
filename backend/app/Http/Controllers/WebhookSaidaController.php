<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\WebhookSaida;
use App\Models\WebhookLog;
use App\Services\WebhookService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class WebhookSaidaController extends Controller
{
    /** Lista webhooks da empresa do usuario */
    public function index(Request $request)
    {
        $empresa = $this->empresaDoUsuario();

        return response()->json([
            'success' => true,
            'data' => WebhookSaida::where('empresa_id', $empresa->id)->get(),
        ]);
    }

    /** Cadastra novo webhook */
    public function store(Request $request)
    {
        $empresa = $this->empresaDoUsuario();

        $request->validate([
            'url'     => ['required', 'url', $this->regraUrlPublica()],
            'eventos' => 'required|array|min:1',
            'eventos.*' => 'in:checkin,resgate,nivel_up,badge,nps,desafio_concluido',
        ]);

        $webhook = WebhookSaida::create([
            'empresa_id' => $empresa->id,
            'url'        => $request->url,
            'segredo'    => Str::random(40),
            'eventos'    => $request->eventos,
            'ativo'      => true,
        ]);

        return response()->json([
            'success' => true,
            'data'    => array_merge($webhook->toArray(), ['segredo' => $webhook->segredo]), // mostrar só na criação
        ], 201);
    }

    /** Atualiza webhook */
    public function update(Request $request, $id)
    {
        $webhook = $this->webhookDaEmpresa($id);

        $request->validate([
            'url'     => ['sometimes', 'url', $this->regraUrlPublica()],
            'eventos' => 'sometimes|array|min:1',
            'eventos.*' => 'in:checkin,resgate,nivel_up,badge,nps,desafio_concluido',
            'ativo'   => 'sometimes|boolean',
        ]);

        $webhook->update($request->only(['url', 'eventos', 'ativo']));

        return response()->json(['success' => true, 'data' => $webhook]);
    }

    /** Remove webhook */
    public function destroy($id)
    {
        $this->webhookDaEmpresa($id)->delete();

        return response()->json(['success' => true]);
    }

    /** Histórico de envios */
    public function logs($id)
    {
        $webhook = $this->webhookDaEmpresa($id);

        $logs = WebhookLog::where('webhook_id', $webhook->id)
            ->orderByDesc('enviado_em')
            ->limit(50)
            ->get();

        return response()->json(['success' => true, 'data' => $logs]);
    }

    /** Gera novo segredo para o webhook */
    public function rotacionarSegredo($id)
    {
        $webhook = $this->webhookDaEmpresa($id);

        $segredo = Str::random(40);
        $webhook->update(['segredo' => $segredo]);

        return response()->json(['success' => true, 'segredo' => $segredo]);
    }

    private function empresaDoUsuario(): Empresa
    {
        $empresa = Auth::user()->empresa;
        abort_unless($empresa instanceof Empresa, 403, 'Apenas empresas gerenciam webhooks.');

        return $empresa;
    }

    private function webhookDaEmpresa($id): WebhookSaida
    {
        return WebhookSaida::where('id', $id)
            ->where('empresa_id', $this->empresaDoUsuario()->id)
            ->firstOrFail();
    }

    private function regraUrlPublica(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (!is_string($value) || !WebhookService::urlPublica($value)) {
                $fail('A URL do webhook precisa usar https e apontar para um endereço público.');
            }
        };
    }
}
