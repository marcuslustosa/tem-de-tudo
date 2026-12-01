<?php

namespace Tests\Feature;

use Tests\TestCase;

class IdentidadeTelaInicialTest extends TestCase
{
    public function test_tela_inicial_do_cliente_nao_fixa_cor_no_html(): void
    {
        $html = (string) file_get_contents(public_path('meus_pontos.html'));

        preg_match_all('/#(?:e024ad|f06ccb|f7c948)/i', $html, $fixas);

        $this->assertSame([], $fixas[0]);
    }
}
