<?php

namespace Tests\Unit;

use App\Support\Ilustracoes;
use PHPUnit\Framework\TestCase;

class IlustracoesTest extends TestCase
{
    public function test_cada_categoria_tem_icone_proprio_em_quadro_e_faixa(): void
    {
        $categorias = Ilustracoes::categorias();

        $this->assertCount(30, $categorias);
        foreach ($categorias as $slug) {
            $icone = Ilustracoes::icone($slug);
            $this->assertNotSame(Ilustracoes::icone('loja'), $icone, $slug);
            $this->assertStringContainsString($icone, Ilustracoes::bloco($slug));
            $this->assertStringContainsString($icone, Ilustracoes::faixa($slug));
        }
    }

    public function test_categoria_desconhecida_usa_icone_de_loja(): void
    {
        $this->assertSame(Ilustracoes::icone('loja'), Ilustracoes::icone('nao-existe'));
    }

    public function test_logo_usa_iniciais_e_cor_da_loja_escapadas(): void
    {
        $svg = Ilustracoes::logo('Makoto Sushi Bar', '#7022E8"/><script>');

        $this->assertStringContainsString('>MS<', $svg);
        $this->assertStringContainsString('#7022E8&quot;', $svg);
        $this->assertStringNotContainsString('<script>', $svg);
    }
}
