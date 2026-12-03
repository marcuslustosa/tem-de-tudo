<?php

namespace Tests\Feature;

use Tests\TestCase;

class RedisConfigTest extends TestCase
{
    private const CHAVES = ['REDIS_URL', 'CACHE_STORE', 'SESSION_DRIVER', 'QUEUE_CONNECTION', 'REDIS_CLIENT'];

    /**
     * Carrega um arquivo de config com o ambiente dado, sem as variaveis do phpunit.xml.
     */
    private function carregar(string $arquivo, array $env = []): array
    {
        $guardado = [];

        foreach (self::CHAVES as $chave) {
            $guardado[$chave] = [$_ENV[$chave] ?? null, $_SERVER[$chave] ?? null, getenv($chave)];
            unset($_ENV[$chave], $_SERVER[$chave]);
            putenv($chave);
        }

        foreach ($env as $chave => $valor) {
            $_ENV[$chave] = $_SERVER[$chave] = $valor;
            putenv("{$chave}={$valor}");
        }

        try {
            return require config_path($arquivo);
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

    public function test_sem_redis_url_mantem_drivers_atuais(): void
    {
        $this->assertSame('file', $this->carregar('cache.php')['default']);
        $this->assertSame('file', $this->carregar('session.php')['driver']);
        $this->assertSame('database', $this->carregar('queue.php')['default']);
    }

    public function test_com_redis_url_usa_redis_como_padrao(): void
    {
        $env = ['REDIS_URL' => 'redis://default:segredo@redis.internal:6379'];

        $this->assertSame('redis', $this->carregar('cache.php', $env)['default']);
        $this->assertSame('redis', $this->carregar('session.php', $env)['driver']);
        $this->assertSame('redis', $this->carregar('queue.php', $env)['default']);
    }

    public function test_variavel_explicita_vence_o_padrao_redis(): void
    {
        $env = ['REDIS_URL' => 'redis://redis.internal:6379', 'CACHE_STORE' => 'array'];

        $this->assertSame('array', $this->carregar('cache.php', $env)['default']);
    }

    public function test_cliente_redis_padrao_e_predis_sem_extensao_no_php(): void
    {
        $this->assertSame('predis', $this->carregar('database.php')['redis']['client']);
        $this->assertTrue(class_exists(\Predis\Client::class));
    }
}
