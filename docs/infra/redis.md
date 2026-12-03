# Redis (cache, sessão e fila)

O app usa Redis quando a variável `REDIS_URL` existe; sem ela continua com arquivo/banco. Variáveis explícitas (`CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`) sempre vencem o padrão.

1. Na Railway, adicione o serviço **Redis** ao projeto.
2. No serviço web (e no worker), crie `REDIS_URL` apontando para a URL **interna** do Redis (referência de variável do próprio serviço).
3. Reimplante. O cliente é o `predis` (PHP puro, sem extensão).

Efeito: cache compartilhado entre réplicas, sessões fora do disco e fila processada pelo worker (`ROLE=worker`).
