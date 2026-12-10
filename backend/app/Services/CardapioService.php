<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Produto;
use Illuminate\Support\Facades\DB;

class CardapioService
{
    public function secoes(Empresa $empresa): array
    {
        $salvas = json_decode((string) ($empresa->secoes_cardapio ?? ''), true);

        return is_array($salvas) ? array_values(array_filter($salvas, 'is_string')) : [];
    }

    public function ordenar(Empresa $empresa, array $secoes): array
    {
        $limpas = array_values(array_unique(array_filter(array_map(fn ($s) => trim((string) $s), $secoes), fn ($s) => $s !== '')));
        $empresa->forceFill(['secoes_cardapio' => json_encode($limpas, JSON_UNESCAPED_UNICODE)])->save();

        return $limpas;
    }

    public function renomear(Empresa $empresa, string $de, string $para): array
    {
        $de = trim($de);
        $para = trim($para);

        return DB::transaction(function () use ($empresa, $de, $para) {
            Produto::query()->where('empresa_id', $empresa->id)->where('categoria', $de)->update(['categoria' => $para]);
            $secoes = array_map(fn ($s) => $s === $de ? $para : $s, $this->secoes($empresa));

            return $this->ordenar($empresa, $secoes);
        });
    }
}
