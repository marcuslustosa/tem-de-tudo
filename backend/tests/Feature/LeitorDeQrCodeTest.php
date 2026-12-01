<?php

namespace Tests\Feature;

use Tests\TestCase;

class LeitorDeQrCodeTest extends TestCase
{
    private const LEITOR = '/js/lib/jsQR.min.js';

    public function test_toda_pagina_que_decodifica_qr_carrega_o_leitor_antes_de_usar(): void
    {
        $paginasComLeitura = [];

        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            $html = (string) file_get_contents($arquivo);
            $uso = strpos($html, 'jsQR(');
            if ($uso === false) {
                continue;
            }

            $paginasComLeitura[] = basename($arquivo);
            $carga = strpos($html, '<script src="' . self::LEITOR);
            $this->assertNotFalse($carga, basename($arquivo) . ' usa jsQR sem carregar o leitor');
            $this->assertLessThan($uso, $carga, basename($arquivo) . ' carrega o leitor depois de usar');
        }

        $this->assertContains('validar_resgate.html', $paginasComLeitura);
        $this->assertFileExists(public_path(ltrim(self::LEITOR, '/')));
    }

}
