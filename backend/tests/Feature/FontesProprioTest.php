<?php

namespace Tests\Feature;

use Tests\TestCase;

class FontesProprioTest extends TestCase
{
    public function test_paginas_usam_fontes_do_proprio_site_e_nao_do_google(): void
    {
        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            $html = (string) file_get_contents($arquivo);

            $this->assertDoesNotMatchRegularExpression('#fonts\.g(?:oogleapis|static)\.com#', $html, basename($arquivo));
        }

        $css = (string) file_get_contents(public_path('css/fonts.css'));

        foreach (['inter-latin-wght-normal.woff2', 'inter-latin-ext-wght-normal.woff2', 'material-symbols-winvo.woff2'] as $fonte) {
            $this->assertStringContainsString("/fonts/{$fonte}", $css);
            $this->assertFileExists(public_path("fonts/{$fonte}"));
        }
    }

    public function test_toda_tela_carrega_a_folha_de_fontes(): void
    {
        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            $html = (string) file_get_contents($arquivo);

            if (str_contains($html, 'tdt-ui.css')) {
                $this->assertStringContainsString('/css/fonts.css', $html, basename($arquivo));
            }
        }
    }
}
