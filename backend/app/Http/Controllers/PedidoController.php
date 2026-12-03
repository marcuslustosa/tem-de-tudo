<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\Pedido;
use App\Services\PedidoService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    public function __construct(private PedidoService $pedidos)
    {
    }

    public function criar(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'empresa_id' => 'required|integer',
            'itens' => 'required|array|min:1|max:30',
            'itens.*.produto_id' => 'required|integer',
            'itens.*.quantidade' => 'required|integer|min:1|max:50',
            'observacao' => 'nullable|string|max:280',
        ]);

        try {
            $pedido = $this->pedidos->criar($request->user(), (int) $dados['empresa_id'], $dados['itens'], $dados['observacao'] ?? null);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $this->formatar($pedido->load('empresa:id,nome'))], 201);
    }

    public function meus(Request $request): JsonResponse
    {
        $pedidos = Pedido::query()
            ->where('cliente_id', $request->user()->id)
            ->with(['itens', 'empresa:id,nome'])
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json(['success' => true, 'data' => $pedidos->map(fn (Pedido $p) => $this->formatar($p))->values()]);
    }

    public function cancelar(Request $request, int $id): JsonResponse
    {
        $pedido = Pedido::query()->where('cliente_id', $request->user()->id)->find($id);
        if (! $pedido) {
            return response()->json(['success' => false, 'message' => 'Pedido não encontrado.'], 404);
        }

        try {
            $pedido = $this->pedidos->cancelarPeloCliente($request->user(), $pedido);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $this->formatar($pedido->load('empresa:id,nome'))]);
    }

    public function daLoja(Request $request): JsonResponse
    {
        $empresa = $this->lojaDoUsuario($request);
        if (! $empresa) {
            return response()->json(['success' => false, 'message' => 'Loja não encontrada.'], 404);
        }

        $filtro = $request->query('filtro', 'abertos');
        $pedidos = Pedido::query()
            ->where('empresa_id', $empresa->id)
            ->when($filtro === 'abertos', fn ($q) => $q->whereIn('status', ['recebido', 'preparando', 'pronto']))
            ->when($filtro === 'concluidos', fn ($q) => $q->whereIn('status', ['entregue', 'cancelado']))
            ->with(['itens', 'cliente:id,name,telefone'])
            ->latest('id')
            ->limit(100)
            ->get();

        return response()->json(['success' => true, 'data' => $pedidos->map(fn (Pedido $p) => $this->formatar($p))->values()]);
    }

    public function mudarStatus(Request $request, int $id): JsonResponse
    {
        $dados = $request->validate(['status' => 'required|string|in:' . implode(',', Pedido::STATUS)]);
        $empresa = $this->lojaDoUsuario($request);
        $pedido = $empresa ? Pedido::query()->where('empresa_id', $empresa->id)->find($id) : null;
        if (! $pedido) {
            return response()->json(['success' => false, 'message' => 'Pedido não encontrado.'], 404);
        }

        try {
            $pedido = $this->pedidos->mudarStatus($empresa, $pedido, $dados['status']);
        } catch (DomainException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true, 'data' => $this->formatar($pedido->load('cliente:id,name,telefone'))]);
    }

    private function lojaDoUsuario(Request $request): ?Empresa
    {
        return Empresa::query()->where('owner_id', $request->user()->id)->first();
    }

    private function formatar(Pedido $pedido): array
    {
        return [
            'id' => $pedido->id,
            'status' => $pedido->status,
            'proximos' => Pedido::PROXIMOS[$pedido->status] ?? [],
            'total_centavos' => $pedido->total_centavos,
            'observacao' => $pedido->observacao,
            'criado_em' => optional($pedido->created_at)->toIso8601String(),
            'empresa' => $pedido->relationLoaded('empresa') && $pedido->empresa ? ['id' => $pedido->empresa->id, 'nome' => $pedido->empresa->nome] : null,
            'cliente' => $pedido->relationLoaded('cliente') && $pedido->cliente ? ['nome' => $pedido->cliente->name, 'telefone' => $pedido->cliente->telefone] : null,
            'itens' => $pedido->itens->map(fn ($i) => [
                'nome' => $i->nome,
                'quantidade' => $i->quantidade,
                'preco_centavos' => $i->preco_centavos,
            ])->values(),
        ];
    }
}
