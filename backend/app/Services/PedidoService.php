<?php

namespace App\Services;

use App\Jobs\SendWebPushJob;
use App\Models\Empresa;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PedidoService
{
    private const TITULOS_STATUS = [
        'preparando' => 'Seu pedido está sendo preparado',
        'pronto' => 'Seu pedido está pronto',
        'entregue' => 'Pedido entregue',
        'cancelado' => 'Pedido cancelado pela loja',
    ];

    /** @param list<array{produto_id:int, quantidade:int}> $itens */
    public function criar(User $cliente, int $empresaId, array $itens, ?string $observacao): Pedido
    {
        $empresa = Empresa::query()->find($empresaId);
        if (! $empresa || ! $empresa->isPubliclyVisible()) {
            throw new DomainException('Esta loja não está recebendo pedidos agora.');
        }

        $ids = array_map(fn (array $item) => (int) $item['produto_id'], $itens);
        $produtos = Produto::query()
            ->where('empresa_id', $empresa->id)
            ->whereIn('id', $ids)
            ->whereTrue('ativo')
            ->where(fn ($q) => $q->whereNull('tipo')->orWhere('tipo', '!=', 'servico'))
            ->get()
            ->keyBy('id');

        $linhas = [];
        foreach ($itens as $item) {
            $produto = $produtos->get((int) $item['produto_id']);
            if (! $produto) {
                throw new DomainException('Um dos itens não está mais disponível no cardápio desta loja.');
            }
            $linhas[] = [
                'produto_id' => $produto->id,
                'nome' => $produto->nome,
                'preco_centavos' => (int) round(((float) $produto->preco) * 100),
                'quantidade' => (int) $item['quantidade'],
            ];
        }

        $pedido = DB::transaction(function () use ($cliente, $empresa, $linhas, $observacao) {
            $pedido = Pedido::create([
                'empresa_id' => $empresa->id,
                'cliente_id' => $cliente->id,
                'status' => 'recebido',
                'total_centavos' => array_sum(array_map(fn ($l) => $l['preco_centavos'] * $l['quantidade'], $linhas)),
                'observacao' => $observacao !== null && trim($observacao) !== '' ? trim($observacao) : null,
            ]);
            $pedido->itens()->createMany($linhas);

            return $pedido;
        });

        $this->avisar([(int) $empresa->owner_id], 'Novo pedido', "{$cliente->name} fez um pedido de " . $this->reais($pedido->total_centavos) . '.', '/pedidos_loja.html');

        return $pedido->load('itens');
    }

    public function mudarStatus(Empresa $empresa, Pedido $pedido, string $status): Pedido
    {
        if ((int) $pedido->empresa_id !== (int) $empresa->id) {
            throw new DomainException('Pedido não encontrado.');
        }
        if (! in_array($status, Pedido::PROXIMOS[$pedido->status] ?? [], true)) {
            throw new DomainException('Este pedido não pode ir para esse status agora.');
        }

        $pedido->update(['status' => $status]);
        $this->avisar([(int) $pedido->cliente_id], $empresa->tituloDoAviso(self::TITULOS_STATUS[$status] ?? 'Pedido atualizado'),"Pedido em {$empresa->nome}.", '/meus_pedidos.html', $empresa);

        return $pedido->load('itens');
    }

    public function cancelarPeloCliente(User $cliente, Pedido $pedido): Pedido
    {
        if ($pedido->status !== 'recebido') {
            throw new DomainException('A loja já começou este pedido. Fale com ela para cancelar.');
        }
        $pedido->update(['status' => 'cancelado']);
        $this->avisar([(int) $pedido->empresa()->value('owner_id')], 'Pedido cancelado', "{$cliente->name} cancelou o pedido #{$pedido->id}.", '/pedidos_loja.html');

        return $pedido->load('itens');
    }

    private function avisar(array $userIds, string $titulo, string $texto, string $url, ?Empresa $loja = null): void
    {
        $dados = ['url' => $url, 'tipo' => 'pedido'];
        if ($loja) {
            $dados['empresa_id'] = $loja->id;
            if ($loja->logo) {
                $dados['icon'] = $loja->logo;
            }
        }
        try {
            SendWebPushJob::dispatch($titulo, $texto, $dados, array_values(array_filter($userIds)));
        } catch (\Throwable $e) {
            Log::warning('Aviso de pedido não enviado: ' . $e->getMessage());
        }
    }

    private function reais(int $centavos): string
    {
        return 'R$ ' . number_format($centavos / 100, 2, ',', '.');
    }
}
