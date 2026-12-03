<?php

namespace Tests\Feature;

use Tests\TestCase;

class OfertasEmAbasTest extends TestCase
{
    public function test_gestao_de_ofertas_organiza_ferramentas_em_abas(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));
        $css = (string) file_get_contents(public_path('css/tdt-ui.css'));
        $html = (string) file_get_contents(public_path('gest_o_de_ofertas_parceiro.html'));

        $this->assertStringContainsString('organizarAbasDeOfertas();', $js);
        $this->assertStringContainsString('.tdt-aba-oculta { display: none !important; }', $css);
        foreach (['formOferta', 'bonusAdesaoSection', 'cartaoFidelidadeSection', 'birthdayBonusSection', 'returnReminderSection'] as $id) {
            $this->assertStringContainsString("href=\"#{$id}\"", $html);
            $this->assertStringContainsString("id=\"{$id}\"", $html);
        }
    }
}
