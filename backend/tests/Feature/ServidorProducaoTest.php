<?php

namespace Tests\Feature;

use Tests\TestCase;

class ServidorProducaoTest extends TestCase
{
    private function ler(string $caminho): string
    {
        $this->assertFileExists($caminho);

        return (string) file_get_contents($caminho);
    }

    public function test_dockerfile_sobe_nginx_e_fpm_sem_artisan_serve(): void
    {
        $dockerfile = $this->ler(base_path('../Dockerfile'));
        $script = $this->ler(base_path('docker/start-railway.sh'));

        $this->assertStringContainsString('php:8.2-fpm', $dockerfile);
        $this->assertStringContainsString('nginx', $dockerfile);
        $this->assertStringContainsString('php-fpm', $script);
        $this->assertStringContainsString('nginx', $script);
        $this->assertStringNotContainsString('artisan serve', $dockerfile);
        $this->assertStringNotContainsString('artisan serve', $script);
        $this->assertStringNotContainsString('apache', strtolower($script));
    }

    public function test_nginx_serve_estaticos_versionados_com_cache_longo(): void
    {
        $nginx = $this->ler(base_path('docker/nginx.conf'));

        foreach (['dist', 'css'] as $pasta) {
            $this->assertMatchesRegularExpression(
                '#location\s+[^{]*/' . $pasta . '/[^{]*\{[^}]*expires\s+1y;[^}]*immutable#s',
                $nginx,
                "/{$pasta}/ sem cache imutavel"
            );
        }
    }

    public function test_nginx_nunca_guarda_html_em_cache(): void
    {
        $nginx = $this->ler(base_path('docker/nginx.conf'));

        $this->assertMatchesRegularExpression('#location\s+~\*?\s+\\\.html\$\s*\{[^}]*no-cache#s', $nginx);
    }

    public function test_nginx_encaminha_api_para_o_fpm(): void
    {
        $nginx = $this->ler(base_path('docker/nginx.conf'));

        $this->assertStringContainsString('fastcgi_pass', $nginx);
        $this->assertStringContainsString('try_files $uri /index.php?$query_string', $nginx);
        $this->assertStringContainsString('root /var/www/html/public', $nginx);
    }

    public function test_porta_e_limites_vem_do_ambiente(): void
    {
        $nginx = $this->ler(base_path('docker/nginx.conf'));
        $fpm = $this->ler(base_path('docker/php-fpm.conf'));
        $script = $this->ler(base_path('docker/start-railway.sh'));

        $this->assertStringContainsString('__PORT__', $nginx);
        $this->assertStringContainsString('__WORKER_CONNECTIONS__', $nginx);
        $this->assertStringContainsString('pm = dynamic', $fpm);
        $this->assertStringContainsString('${PHP_FPM_MAX_CHILDREN}', $fpm);
        $this->assertStringContainsString('PHP_FPM_MAX_CHILDREN:-20', $script);
        $this->assertStringContainsString('NGINX_WORKER_CONNECTIONS:-4096', $script);
        $this->assertStringContainsString('__PORT__', $script);
    }

    public function test_papel_do_processo_separa_web_de_worker(): void
    {
        $script = $this->ler(base_path('docker/start-railway.sh'));

        $this->assertStringContainsString('ROLE="${ROLE:-all}"', $script);
        $this->assertMatchesRegularExpression('/ROLE.*web/', $script);
        $this->assertMatchesRegularExpression('/ROLE.*worker/', $script);
    }

    public function test_opcache_ligado_em_producao(): void
    {
        $dockerfile = $this->ler(base_path('../Dockerfile'));

        $this->assertStringContainsString('opcache', $dockerfile);
        $this->assertStringContainsString('opcache.validate_timestamps=0', $dockerfile);
    }
}
