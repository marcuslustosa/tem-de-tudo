<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendEscapeContractTest extends TestCase
{
    private const CAMPOS_DE_DADO = 'nome|name|titulo|title|descricao|description|email|mensagem|message|comentario|responsavel|endereco|telefone';

    public function test_bundle_nao_interpola_campo_de_dado_em_html_sem_escape(): void
    {
        $this->assertSame([], self::interpolacoesSemEscape(public_path('js/stitch-app.js')));
    }

    /** @return list<string> */
    public static function interpolacoesSemEscape(string $arquivo): array
    {
        $campoCru = '/\.(?:' . self::CAMPOS_DE_DADO . ')\b/';
        $chamadaEscapada = '/\b(?:escapeHtml|safeHtml|safeUrl)\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\)/';
        $achados = [];
        foreach (file($arquivo) as $numero => $linha) {
            if (!str_contains($linha, '<') || !preg_match_all('/\$\{[^{}`]*\}/', $linha, $m)) {
                continue;
            }
            foreach ($m[0] as $trecho) {
                if (preg_match($campoCru, preg_replace($chamadaEscapada, '', $trecho))) {
                    $achados[] = ($numero + 1) . ': ' . $trecho;
                }
            }
        }

        return $achados;
    }
}
