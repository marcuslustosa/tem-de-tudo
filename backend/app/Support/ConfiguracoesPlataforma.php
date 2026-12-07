<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ConfiguracoesPlataforma
{
    private const TABELA = 'configuracoes_plataforma';

    private const CHAVE = 'admin';

    private const ARQUIVO_ANTIGO = 'admin-settings.json';

    /** Valores salvos pelo admin; vazio quando nada foi salvo. */
    public static function ler(?Filesystem $disco = null): array
    {
        try {
            $valor = DB::table(self::TABELA)->where('chave', self::CHAVE)->value('valor');
        } catch (\Throwable) {
            $valor = null;
        }

        if ($valor === null) {
            $disco ??= Storage::disk('local');
            $valor = $disco->exists(self::ARQUIVO_ANTIGO) ? $disco->get(self::ARQUIVO_ANTIGO) : null;
        }

        $dados = json_decode((string) $valor, true);

        return is_array($dados) ? $dados : [];
    }

    public static function salvar(array $dados): void
    {
        DB::table(self::TABELA)->updateOrInsert(
            ['chave' => self::CHAVE],
            ['valor' => json_encode($dados, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]
        );
    }
}
