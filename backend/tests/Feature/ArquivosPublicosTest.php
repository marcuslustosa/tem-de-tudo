<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArquivosPublicosTest extends TestCase
{
    public function test_imagem_guardada_e_servida_pelo_app_com_cache(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produtos/abc123.jpg', 'conteudo-jpg');

        $resposta = $this->get('/storage/produtos/abc123.jpg')->assertOk();

        $this->assertSame('conteudo-jpg', $resposta->streamedContent());
        $this->assertStringContainsString('max-age=', (string) $resposta->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $resposta->headers->get('X-Content-Type-Options'));
    }

    public function test_todas_as_pastas_onde_o_app_grava_imagem_sao_servidas(): void
    {
        Storage::fake('public');
        foreach (['produtos', 'empresas', 'promocoes', 'banners', 'bonus_adesao', 'bonus_aniversario', 'lembrete_retorno', 'cartao_fidelidade'] as $pasta) {
            Storage::disk('public')->put("{$pasta}/foto.jpg", 'x');
            $this->get("/storage/{$pasta}/foto.jpg")->assertOk();
        }
    }

    public function test_svg_nao_executa_script(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('qrcodes/q.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

        $csp = (string) $this->get('/storage/qrcodes/q.svg')->assertOk()->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'none'", $csp);
        $this->assertStringContainsString('sandbox', $csp);
    }

    public function test_arquivo_inexistente_ou_caminho_fora_da_pasta_da_404(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produtos/a.jpg', 'x');

        $this->get('/storage/produtos/nao-existe.jpg')->assertNotFound();
        $this->get('/storage/produtos/../../composer.json')->assertNotFound();
        $this->get('/storage/produtos/a.php')->assertNotFound();
        $this->get('/storage/privado/a.jpg')->assertNotFound();
    }

    public function test_disco_publico_vai_para_o_bucket_quando_configurado(): void
    {
        $config = require config_path('filesystems.php');
        $this->assertSame('local', $config['disks']['public']['driver']);

        putenv('UPLOADS_BUCKET=winvo-arquivos');
        $_ENV['UPLOADS_BUCKET'] = 'winvo-arquivos';
        $_SERVER['UPLOADS_BUCKET'] = 'winvo-arquivos';
        try {
            $config = require config_path('filesystems.php');
        } finally {
            putenv('UPLOADS_BUCKET');
            unset($_ENV['UPLOADS_BUCKET'], $_SERVER['UPLOADS_BUCKET']);
        }

        $this->assertSame('s3', $config['disks']['public']['driver']);
        $this->assertSame('winvo-arquivos', $config['disks']['public']['bucket']);
        $this->assertStringEndsWith('/storage', $config['disks']['public']['url']);
    }
}
