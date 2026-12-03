<?php

namespace Tests\Feature;

use Tests\TestCase;

class PrimeAppTelasTest extends TestCase
{
    public function test_app_do_cliente_tem_as_telas_do_prototipo(): void
    {
        $html = (string) file_get_contents(public_path('app.html'));
        $js = (string) file_get_contents(public_path('js/prime-app.js'));

        $this->assertStringContainsString('id="scr"', $html);
        $this->assertStringContainsString('/js/prime-app.js', $html);
        foreach (['splash', 'cad', 'login', 'home', 'lojas', 'busca', 'loja', 'promo', 'msgs', 'perfil', 'pedidos', 'hist'] as $tela) {
            $this->assertStringContainsString("V.{$tela} = ", $js, "tela {$tela}");
        }
        foreach (['/cliente/pedidos', '/cliente/meu-qrcode', '/cliente/cartao-fidelidade/progresso', '/notifications'] as $endpoint) {
            $this->assertStringContainsString($endpoint, $js);
        }
    }

    public function test_painel_do_lojista_tem_as_secoes_do_prototipo_e_as_nossas(): void
    {
        $js = (string) file_get_contents(public_path('js/prime-painel.js'));

        foreach (['dash', 'camp', 'fid', 'menu', 'ped', 'cli', 'aniv', 'aval', 'agenda', 'loja', 'qr'] as $secao) {
            $this->assertMatchesRegularExpression("/\['{$secao}', '[a-z]+', '[^']+'\]/u", $js, "secao {$secao}");
        }
        $this->assertStringContainsString('/empresa/clientes/qrcode/consultar', $js);
    }

    public function test_paginas_antigas_levam_cada_perfil_para_a_tela_nova(): void
    {
        $bundle = (string) file_get_contents(public_path('js/stitch-app.js'));
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true);

        $this->assertStringContainsString("window.location.replace(`/app.html#\${destino}`)", $bundle);
        $this->assertStringContainsString("window.location.replace(`/painel.html#\${secoes[page]}`)", $bundle);
        $this->assertSame('/app.html', $manifest['start_url']);
    }
}
