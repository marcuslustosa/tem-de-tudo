<?php

namespace App\Services;

use App\Models\Comissao;
use App\Models\Empresa;
use App\Models\User;
use Illuminate\Support\Str;

class ComissaoService
{
    private const ALFABETO = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Codigo que o vendedor divulga; e gerado na primeira consulta e nunca muda. */
    public function codigoDoVendedor(User $vendedor): string
    {
        if (filled($vendedor->codigo_indicacao)) {
            return (string) $vendedor->codigo_indicacao;
        }

        do {
            $codigo = '';
            for ($i = 0; $i < 8; $i++) {
                $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
            }
        } while (User::query()->where('codigo_indicacao', $codigo)->exists());

        $vendedor->forceFill(['codigo_indicacao' => $codigo])->saveQuietly();

        return $codigo;
    }

    public function vendedorPorCodigo(?string $codigo): ?User
    {
        $codigo = Str::upper(trim((string) $codigo));

        if ($codigo === '') {
            return null;
        }

        return User::query()->where('codigo_indicacao', $codigo)->where('perfil', 'revenda')->first();
    }

    /** Uma comissao por loja, criada quando a primeira fatura dela e paga; devolve null quando nao se aplica. */
    public function registrarPrimeiroPagamento(Empresa $empresa): ?Comissao
    {
        $valor = (int) config('winvo.comissao_centavos', 0);

        if (! $empresa->revenda_id || $valor <= 0 || ! (bool) $empresa->ativo || $empresa->operationalStatus() !== Empresa::STATUS_ACTIVE) {
            return null;
        }

        return Comissao::query()->firstOrCreate(
            ['empresa_id' => $empresa->id],
            ['revenda_id' => $empresa->revenda_id, 'valor_centavos' => $valor, 'status' => 'pendente', 'competencia' => now()->format('Y-m')],
        );
    }
}
