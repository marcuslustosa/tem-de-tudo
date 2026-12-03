<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppNativoTest extends TestCase
{
    private function arquivo(string $caminho): string
    {
        $this->assertFileExists(public_path($caminho));

        return (string) file_get_contents(public_path($caminho));
    }

    /** @return array<string, string> */
    private function paginas(): array
    {
        $paginas = [];
        foreach (glob(public_path('*.html')) ?: [] as $caminho) {
            $paginas[basename($caminho)] = (string) file_get_contents($caminho);
        }

        return $paginas;
    }

    public function test_service_worker_junta_push_e_cache_offline(): void
    {
        $sw = $this->arquivo('sw-push.js');

        foreach (["addEventListener('push'", "addEventListener('notificationclick'", 'skipWaiting', 'clients.claim', '/offline.html', 'caches.open'] as $trecho) {
            $this->assertStringContainsString($trecho, $sw);
        }
    }

    public function test_service_worker_nunca_guarda_resposta_autenticada(): void
    {
        $sw = $this->arquivo('sw-push.js');

        $this->assertStringContainsString("headers.has('Authorization')", $sw);
        $this->assertStringNotContainsString('/api/descobrir', $sw, 'buscas por perto levam coordenadas na URL e nao devem ficar guardadas no aparelho');
        $this->assertStringContainsString('/api/categorias', $sw);
        $this->assertStringNotContainsString('/api/cliente', $sw);
        $this->assertStringNotContainsString('/api/empresa/', $sw);
    }

    public function test_pagina_offline_existe_sem_depender_do_bundle_nem_de_cdn(): void
    {
        $html = $this->arquivo('offline.html');

        $this->assertStringContainsString('Tentar de novo', $html);
        $this->assertStringNotContainsString('stitch-app', $html);
        $this->assertDoesNotMatchRegularExpression('#(?:src|href)="https?://#', $html);
    }

    public function test_todas_as_paginas_tem_area_segura_e_imagem_de_abertura(): void
    {
        foreach ($this->paginas() as $nome => $html) {
            $this->assertStringContainsString('viewport-fit=cover', $html, "{$nome} sem viewport-fit=cover");
            $this->assertGreaterThanOrEqual(16, substr_count($html, 'apple-touch-startup-image'), "{$nome} sem imagens de abertura");
            $this->assertStringContainsString('name="theme-color"', $html, "{$nome} sem theme-color");
        }

        $this->assertCount(16, glob(public_path('img/splash/*.png')) ?: []);
    }

    public function test_css_tem_o_comportamento_de_app(): void
    {
        $css = $this->arquivo('css/tdt-ui.css');

        foreach (['@view-transition', 'overscroll-behavior', '-webkit-tap-highlight-color: transparent', 'env(safe-area-inset-top', '.tdt-ptr'] as $trecho) {
            $this->assertStringContainsString($trecho, $css);
        }
    }

    public function test_animacoes_respeitam_reduced_motion(): void
    {
        $css = $this->arquivo('css/tdt-ui.css');

        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\) \{\s*\*,\s*\*::before,\s*\*::after \{[^}]*animation-duration: 0\.01ms !important/s', $css);
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\) \{[^@]*::view-transition/s', $css);
    }

    public function test_modais_viram_folha_inferior_no_celular(): void
    {
        $css = $this->arquivo('css/tdt-ui.css');

        $this->assertMatchesRegularExpression('/@media \(max-width: 640px\) \{[^@]*\.tdt-modal-overlay \{[^}]*align-items: flex-end/s', $css);
        $this->assertMatchesRegularExpression('/\.tdt-modal-dialog \{[^}]*border-radius: 22px 22px 0 0/s', $css);
        $this->assertStringContainsString('.tdt-modal-dialog::before', $css);
    }

    public function test_alvos_de_toque_tem_no_minimo_44px(): void
    {
        $css = $this->arquivo('css/tdt-ui.css');
        $abaixo = [];

        foreach (['.tdt-btn', '.tdt-btn--sm', '.tdt-chip', '.tdt-icon-btn', '.tdt-segmented button', '.tdt-slot', '.app-mobile-dock__item', '.tdt-searchbar button'] as $seletor) {
            preg_match_all('/(?:^|\})\s*' . preg_quote($seletor, '/') . '\s*\{([^}]*)\}/m', $css, $regras);
            $this->assertNotEmpty($regras[1], "regra {$seletor} nao encontrada");

            $maior = 0;
            foreach ([end($regras[1])] as $corpo) {
                preg_match_all('/(?<![-\w])(?:min-)?height:\s*(\d+)px/', $corpo, $alturas);
                $maior = max(array_map('intval', $alturas[1] ?: [0]));
            }

            if ($maior < 44) {
                $abaixo[] = "{$seletor}: {$maior}px";
            }
        }

        $this->assertSame([], $abaixo);
    }

    public function test_bundle_liga_os_gestos_e_nao_registra_outro_service_worker(): void
    {
        $js = $this->arquivo('js/stitch-app.js');

        foreach (['function ativarPuxarParaAtualizar', 'function ativarFolhas', 'function ativarVibracaoLeve', 'function ativarBarraNoScroll'] as $funcao) {
            $this->assertStringContainsString($funcao, $js);
            $nome = substr($funcao, strlen('function '));
            $this->assertStringContainsString("    {$nome}();", $js, "{$nome} nao e chamada na inicializacao");
        }

        $this->assertStringNotContainsString("register('/sw.js'", $js);
    }

    public function test_tema_e_theme_color_sincronizados_no_inicio(): void
    {
        $js = $this->arquivo('js/tdt-app.js');

        $this->assertStringContainsString("meta[name=\"theme-color\"]", $js);
    }
}
