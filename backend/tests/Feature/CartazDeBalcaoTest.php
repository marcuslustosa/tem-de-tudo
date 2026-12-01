<?php

namespace Tests\Feature;

use Tests\TestCase;

class CartazDeBalcaoTest extends TestCase
{
    public function test_painel_e_tela_do_qr_da_loja_levam_ao_cartaz(): void
    {
        $this->assertStringContainsString('/cartaz_loja.html', (string) file_get_contents(public_path('dashboard_parceiro.html')));
        $this->assertStringContainsString('/cartaz_loja.html', (string) file_get_contents(public_path('js/stitch-app.js')));
        $this->assertStringContainsString('/cartaz_loja.html', (string) file_get_contents(public_path('dist/stitch-app.min.js')));
    }

    public function test_cartaz_abre_e_nao_depende_do_google(): void
    {
        $this->assertFileExists(public_path('cartaz_loja.html'));
        $this->assertDoesNotMatchRegularExpression('#fonts\.g(?:oogleapis|static)\.com#', (string) file_get_contents(public_path('cartaz_loja.html')));
    }
}
