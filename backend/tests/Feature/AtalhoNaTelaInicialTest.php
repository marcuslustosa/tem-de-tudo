<?php

namespace Tests\Feature;

use Tests\TestCase;

class AtalhoNaTelaInicialTest extends TestCase
{
    public function test_toda_pagina_tem_o_necessario_para_abrir_como_app(): void
    {
        $faltando = [];

        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            $html = (string) file_get_contents($arquivo);

            foreach (['rel="manifest"', 'apple-touch-icon', 'name="theme-color"'] as $marca) {
                if (!str_contains($html, $marca)) {
                    $faltando[] = basename($arquivo) . ' sem ' . $marca;
                }
            }

            // O tdt-app.js so ajusta a cor da barra se a meta vier antes dele.
            $meta = strpos($html, 'name="theme-color"');
            $script = strpos($html, '/js/tdt-app.js');
            if ($meta !== false && $script !== false && $meta > $script) {
                $faltando[] = basename($arquivo) . ' com theme-color depois do tdt-app.js';
            }
        }

        $this->assertSame([], $faltando, implode("\n", $faltando));
    }

    public function test_manifest_abre_o_app_sem_cor_antiga_nem_funcoes_que_nao_existem(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertFileExists(public_path(ltrim($manifest['start_url'], '/')));
        $this->assertSame('#7022e8', $manifest['theme_color']);
        $this->assertSame('#ffffff', $manifest['background_color']);
        $this->assertArrayNotHasKey('share_target', $manifest);
        $this->assertArrayNotHasKey('shortcuts', $manifest);

        foreach ($manifest['icons'] as $icone) {
            $this->assertFileExists(public_path(ltrim(strtok($icone['src'], '?'), '/')));
        }
    }
}
