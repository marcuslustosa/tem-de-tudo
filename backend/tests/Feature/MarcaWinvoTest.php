<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

class MarcaWinvoTest extends TestCase
{
    private const AZUL = '#7022e8';

    private const CORES_ANTIGAS = ['#b01774', '#e91e85', '#f472b6', '#764ba2', '#667eea', '#d317a4', '#e024ad', '#f06ccb', '#a51280'];

    private const RGB_ANTIGOS = ['176,23,116', '233,30,133', '211,23,164', '224,36,173'];

    public function test_nenhuma_tela_ou_mensagem_mostra_o_nome_antigo(): void
    {
        // Enderecos em minusculas (e-mails e arquivos) continuam como estao.
        $this->assertSame([], $this->ocorrencias('/Tem [Dd]e [Tt]udo|TEM DE TUDO|TemDeTudo|tem de tudo/'));
    }

    public function test_nenhuma_tela_ou_mensagem_troca_o_nome_por_prime_tela(): void
    {
        $this->assertSame([], $this->ocorrencias('/[Pp]rime [Tt]ela|PRIME TELA/'));
    }

    public function test_nenhuma_cor_da_marca_antiga_sobrou(): void
    {
        $hex = implode('|', array_map(fn (string $cor) => preg_quote($cor, '/'), self::CORES_ANTIGAS));
        $rgb = implode('|', array_map(fn (string $cor) => str_replace(',', '[ ,]+', $cor), self::RGB_ANTIGOS));

        $this->assertSame([], $this->ocorrencias("/({$hex})(?![0-9a-f])|rgba?\\(\\s*({$rgb})(?![0-9])/i"));
    }

    public function test_icones_do_app_usam_o_logo_oficial_no_tamanho_declarado(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Prime Clube', $manifest['short_name']);
        $this->assertSame(self::AZUL, $manifest['theme_color']);

        $icones = [
            'img/icon-192.png' => 192,
            'img/icon-512.png' => 512,
            'img/icon-96.png' => 96,
            'img/apple-touch-icon.png' => 180,
        ];

        foreach ($icones as $arquivo => $lado) {
            $imagem = imagecreatefrompng(public_path($arquivo));
            $this->assertSame([$lado, $lado], [imagesx($imagem), imagesy($imagem)], $arquivo);
            $cor = imagecolorat($imagem, 2, 2);
            [$r, $g, $b] = [($cor >> 16) & 0xFF, ($cor >> 8) & 0xFF, $cor & 0xFF];
            $this->assertTrue($r > 220 && $b < 60, "{$arquivo} nao comeca no laranja da marca");
        }
    }

    public function test_toda_pagina_usa_o_favicon_novo_e_os_logos_existem(): void
    {
        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            $html = (string) file_get_contents($arquivo);

            $this->assertStringContainsString('/img/winvo-favicon.png', $html, basename($arquivo));
            $this->assertDoesNotMatchRegularExpression('#<link[^>]+(rel="(shortcut )?icon"[^>]+/img/logo\.png|/img/logo\.png[^>]+rel="(shortcut )?icon")#', $html, basename($arquivo));
        }

        foreach (['winvo-claro.svg', 'winvo-escuro.svg', 'winvo-branco.svg'] as $logo) {
            $this->assertFileExists(public_path("img/{$logo}"));
        }
    }

    /**
     * @return array<int, string>
     */
    private function ocorrencias(string $padrao): array
    {
        $arquivos = [
            ...glob(public_path('*.{html,js,json,php,svg}'), GLOB_BRACE) ?: [],
            ...glob(public_path('{css,js,dist}/*.{css,js}'), GLOB_BRACE) ?: [],
            config_path('app_simple.php'),
        ];

        foreach ([app_path(), resource_path('views'), database_path('seeders')] as $pasta) {
            foreach (File::allFiles($pasta) as $arquivo) {
                $arquivos[] = $arquivo->getPathname();
            }
        }

        $achados = [];

        foreach ($arquivos as $arquivo) {
            if (preg_match($padrao, (string) file_get_contents($arquivo), $trecho)) {
                $achados[] = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $arquivo) . ': ' . $trecho[0];
            }
        }

        return $achados;
    }
}
