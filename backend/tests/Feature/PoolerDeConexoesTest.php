<?php

namespace Tests\Feature;

use Tests\TestCase;

class PoolerDeConexoesTest extends TestCase
{
    private function pgsql(array $env): array
    {
        $guardado = [];

        foreach (['DB_POOLER_URL', 'DB_URL', 'DATABASE_URL'] as $chave) {
            $guardado[$chave] = [$_ENV[$chave] ?? null, $_SERVER[$chave] ?? null, getenv($chave)];
            unset($_ENV[$chave], $_SERVER[$chave]);
            putenv($chave);
        }

        foreach ($env as $chave => $valor) {
            $_ENV[$chave] = $_SERVER[$chave] = $valor;
            putenv("{$chave}={$valor}");
        }

        try {
            return (require config_path('database.php'))['connections']['pgsql'];
        } finally {
            foreach ($guardado as $chave => [$doEnv, $doServer, $doGetenv]) {
                unset($_ENV[$chave], $_SERVER[$chave]);
                putenv($chave);
                $doEnv === null ?: $_ENV[$chave] = $doEnv;
                $doServer === null ?: $_SERVER[$chave] = $doServer;
                $doGetenv === false ?: putenv("{$chave}={$doGetenv}");
            }
        }
    }

    public function test_banco_usa_pooler_quando_configurado(): void
    {
        $config = $this->pgsql([
            'DATABASE_URL' => 'postgresql://u:p@banco.internal:5432/app',
            'DB_POOLER_URL' => 'postgresql://u:p@pooler.internal:6432/app',
        ]);

        $this->assertSame('postgresql://u:p@pooler.internal:6432/app', $config['url']);
    }

    public function test_sem_pooler_usa_a_url_direta(): void
    {
        $config = $this->pgsql(['DATABASE_URL' => 'postgresql://u:p@banco.internal:5432/app']);

        $this->assertSame('postgresql://u:p@banco.internal:5432/app', $config['url']);
    }

    public function test_pooler_em_modo_transacao_exige_prepares_emulados(): void
    {
        $config = $this->pgsql([]);

        if (! extension_loaded('pdo_pgsql')) {
            $this->markTestSkipped('pdo_pgsql ausente neste PHP.');
        }

        $this->assertTrue($config['options'][\PDO::ATTR_EMULATE_PREPARES]);
        $this->assertFalse($config['options'][\PDO::ATTR_PERSISTENT]);
    }

    public function test_assets_com_cache_imutavel_sao_sempre_referenciados_com_versao(): void
    {
        $sem = [];

        foreach (glob(public_path('*.html')) ?: [] as $arquivo) {
            preg_match_all('#(?:src|href)="(/(?:dist|css)/[^"?]+)(\?[^"]*)?"#', (string) file_get_contents($arquivo), $m, PREG_SET_ORDER);

            foreach ($m as $achado) {
                if (($achado[2] ?? '') === '' || ! str_contains($achado[2], 'v=')) {
                    $sem[] = basename($arquivo) . ' -> ' . $achado[1];
                }
            }
        }

        $this->assertSame([], $sem);
    }

    public function test_fontes_nao_sao_imutaveis_pois_o_nome_do_arquivo_nao_muda(): void
    {
        $nginx = (string) file_get_contents(base_path('docker/nginx.conf'));

        $this->assertDoesNotMatchRegularExpression('#location\s+[^{]*/fonts/[^{]*\{[^}]*immutable#s', $nginx);
        $this->assertMatchesRegularExpression('#location\s+~\*\s+\^/\([^)]*fonts[^)]*\)/\s*\{[^}]*expires\s+7d#s', $nginx);
    }
}
