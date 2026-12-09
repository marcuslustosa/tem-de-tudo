<?php

namespace App\Services;

use App\Models\Ponto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class IndicacaoService
{
    public const PONTOS_QUEM_INDICOU = 50;
    public const PONTOS_INDICADO = 25;

    // Chamado depois de cada compra validada; paga uma unica vez, na primeira.
    public function liberarNaPrimeiraCompra(int $clienteId): void
    {
        try {
            DB::transaction(function () use ($clienteId): void {
                $cliente = User::query()->lockForUpdate()->find($clienteId);
                if (!$cliente || !$cliente->referred_by) {
                    return;
                }

                $jaPago = Ponto::query()->where('user_id', $cliente->id)->where('tipo', 'bonus_indicado')->exists();
                $quemIndicou = User::query()->find($cliente->referred_by);
                if ($jaPago || !$quemIndicou) {
                    return;
                }

                $this->creditar($quemIndicou, self::PONTOS_QUEM_INDICOU, 'bonus_indicacao', "Bônus por indicar {$cliente->name}");
                $this->creditar($cliente, self::PONTOS_INDICADO, 'bonus_indicado', 'Bônus da primeira compra por indicação');
            });
        } catch (\Throwable $e) {
            // A compra ja foi validada no balcao: falha no bonus nao pode desfaze-la.
            Log::error('Falha ao liberar bônus de indicação', ['cliente_id' => $clienteId, 'error' => $e->getMessage()]);
        }
    }

    private function creditar(User $usuario, int $pontos, string $tipo, string $descricao): void
    {
        Ponto::query()->create([
            'user_id' => $usuario->id,
            'pontos' => $pontos,
            'tipo' => $tipo,
            'descricao' => $descricao,
        ]);
        User::query()->whereKey($usuario->id)->incrementEach(['pontos' => $pontos, 'pontos_lifetime' => $pontos]);
    }
}
