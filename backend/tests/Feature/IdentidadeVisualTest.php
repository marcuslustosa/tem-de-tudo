<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class IdentidadeVisualTest extends TestCase
{
    private const DEGRADE = '/(?:linear|radial|conic)-gradient(\((?:[^()]|(?1))*\))|from-primary|to-tertiary|<linearGradient[^>]*id="(?!sparkFill)/';

    private const ROXOS = '/#(?:4a1450|3b1140|241830|3b0d6b|17131f|6d28d9|7c3aed|8b5cf6|a78bfa)(?![0-9a-f])|rgba?\(\s*76\s*,\s*29\s*,\s*149|(?:bg|text|border)-(?:fuchsia|violet|purple|indigo)-\d/i';

    public function test_nenhum_degrade_em_tom_rosa_ou_roxo(): void
    {
        $achados = [];

        foreach ($this->arquivosVisuais() as $nome => $conteudo) {
            preg_match_all(self::DEGRADE, $conteudo, $degrades);

            foreach ($degrades[0] as $degrade) {
                if (preg_match('/accent|hero-bg|from-primary|to-tertiary|<linearGradient/', $degrade) || $this->temTomRosado($degrade)) {
                    $achados[] = "{$nome}: {$degrade}";
                }
            }
        }

        $this->assertSame([], $achados);
    }

    public function test_nenhuma_sombra_rosa_em_volta_dos_elementos(): void
    {
        $achados = [];

        foreach ($this->arquivosVisuais() as $nome => $conteudo) {
            preg_match_all('/(?:box-shadow|--shadow[a-z0-9-]*)\s*:[^;}]+/i', $conteudo, $sombras);

            foreach ($sombras[0] as $sombra) {
                // Anel de foco (sem desfoque) continua, por acessibilidade.
                preg_match_all('/\d+px\s+(?:[1-9]\d*)px[^,;]*?(rgba?\([^)]*\))/', $sombra, $desfocadas);

                if ($this->temTomRosado(implode(' ', $desfocadas[1]))) {
                    $achados[] = "{$nome}: {$sombra}";
                }
            }
        }

        $this->assertSame([], $achados);
    }

    public function test_folha_de_estilos_e_paginas_nao_usam_o_roxo_antigo(): void
    {
        $achados = [];

        foreach ($this->arquivosVisuais() as $nome => $conteudo) {
            if (preg_match(self::ROXOS, $conteudo, $cor)) {
                $achados[] = "{$nome}: {$cor[0]}";
            }
        }

        $this->assertSame([], $achados);
    }

    public function test_cartoes_e_menu_acompanham_o_tema_sem_blocos_escuros(): void
    {
        $css = (string) file_get_contents(public_path('css/tdt-ui.css'));

        preg_match_all('/--hero-bg\s*:\s*([^;]+);/', $css, $fundos);
        $this->assertSame(['var(--surface)'], array_values(array_unique($fundos[1])));
        $this->assertDoesNotMatchRegularExpression('/--dock-bg\s*:\s*rgba\(20, 20, 27/', $css);

        foreach ($this->arquivosVisuais() as $nome => $conteudo) {
            $this->assertDoesNotMatchRegularExpression('/#1b1b20|winvo-marca--(?:escuro|branco)/i', $conteudo, $nome);
        }
    }

    public function test_telas_de_entrada_usam_o_anel_do_logo(): void
    {
        $this->assertFileExists(public_path('img/winvo-anel.svg'));
        $this->assertStringContainsString('/img/winvo-anel.svg', (string) file_get_contents(public_path('css/tdt-ui.css')));
    }

    private function temTomRosado(string $trecho): bool
    {
        preg_match_all('/#([0-9a-f]{6})(?![0-9a-f])/i', $trecho, $hex);
        preg_match_all('/rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)/', $trecho, $rgb, PREG_SET_ORDER);

        $cores = array_map(fn (string $cor) => array_map('hexdec', str_split($cor, 2)), $hex[1]);

        foreach ($rgb as $cor) {
            $cores[] = [(int) $cor[1], (int) $cor[2], (int) $cor[3]];
        }

        foreach ($cores as [$r, $g, $b]) {
            $maior = max($r, $g, $b);
            $delta = $maior - min($r, $g, $b);

            if ($delta === 0 || $delta / $maior < 0.25) {
                continue;
            }

            $matiz = match ($maior) {
                $r => fmod(($g - $b) / $delta, 6),
                $g => ($b - $r) / $delta + 2,
                default => ($r - $g) / $delta + 4,
            };
            $matiz = fmod($matiz * 60 + 360, 360);

            if ($matiz >= 250 && $matiz <= 345) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    private function arquivosVisuais(): array
    {
        $caminhos = [
            ...glob(public_path('*.html')) ?: [],
            public_path('css/tdt-ui.css'),
            public_path('js/stitch-app.js'),
        ];

        foreach (File::allFiles(resource_path('views')) as $arquivo) {
            $caminhos[] = $arquivo->getPathname();
        }

        $arquivos = [];

        foreach ($caminhos as $caminho) {
            $arquivos[basename($caminho)] = (string) file_get_contents($caminho);
        }

        return $arquivos;
    }
}
