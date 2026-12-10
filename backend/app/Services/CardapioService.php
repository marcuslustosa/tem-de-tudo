<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Produto;
use App\Support\CategoriaPorTexto;
use Illuminate\Support\Facades\DB;

class CardapioService
{
    private const CATEGORIAS_DE_COMIDA = [
        'restaurantes', 'lanchonetes-e-hamburguerias', 'pizzarias', 'padarias',
        'cafeterias', 'docerias-e-sorveterias', 'bares-e-conveniencias',
    ];

    /** Como a loja vende: tipo produto|servico|ambos e o nome da aba de itens (Cardápio só para comida). */
    public function vitrine(Empresa $empresa): array
    {
        $categoria = $empresa->categoria_id ? DB::table('categorias')->where('id', $empresa->categoria_id)->first(['slug', 'tipo']) : null;
        $slug = $categoria->slug ?? CategoriaPorTexto::slug((string) ($empresa->ramo ?: $empresa->categoria));
        $tipo = $categoria->tipo ?? ($slug ? DB::table('categorias')->where('slug', $slug)->value('tipo') : null);

        return [
            'tipo' => in_array($tipo, ['produto', 'servico', 'ambos'], true) ? $tipo : 'ambos',
            'catalogo' => in_array($slug, self::CATEGORIAS_DE_COMIDA, true) ? 'Cardápio' : 'Produtos',
        ];
    }

    public function temProdutos(Empresa $empresa): bool
    {
        return Produto::query()->where('empresa_id', $empresa->id)
            ->where(fn ($q) => $q->whereNull('tipo')->orWhere('tipo', '!=', 'servico'))
            ->exists();
    }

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
