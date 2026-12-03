<?php

namespace Tests\Feature;

use Tests\TestCase;

class IdentidadeVisualTest extends TestCase
{
    public function test_telas_de_entrada_usam_o_anel_do_logo(): void
    {
        $this->assertFileExists(public_path('img/winvo-anel.svg'));
        $this->assertStringContainsString('/img/winvo-anel.svg', (string) file_get_contents(public_path('css/tdt-ui.css')));
    }

    public function test_paleta_fica_em_variaveis_para_trocar_num_lugar_so(): void
    {
        $css = (string) file_get_contents(public_path('css/tdt-ui.css'));

        foreach (['--accent:', '--accent-2:', '--degrade-app:', '--azul-fundo:'] as $variavel) {
            $this->assertStringContainsString($variavel, $css);
        }
    }
}
