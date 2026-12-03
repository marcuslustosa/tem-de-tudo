# Servidor de produção (Nginx + PHP-FPM)

A imagem sobe Nginx na porta `PORT` e PHP-FPM em `127.0.0.1:9000`. Se um dos dois cair, o contêiner sai e a Railway o reinicia.

## Variáveis

| Variável | Padrão | Efeito |
|---|---|---|
| `ROLE` | `all` | `all` = tudo no mesmo contêiner (como antes); `web` = só atende requisições; `worker` = só fila e agendador |
| `PHP_FPM_MAX_CHILDREN` | 20 | Processos PHP simultâneos por réplica (mínimo 3). Cada um usa de 30 a 60 MB; ajuste pela memória do plano |
| `NGINX_WORKER_CONNECTIONS` | 4096 | Conexões simultâneas por processo do Nginx |

## Várias réplicas

1. Serviço **web**: `ROLE=web`. Escale as réplicas pela Railway.
2. Serviço **worker** (mesmo repositório e imagem, **uma única réplica**): `ROLE=worker`. Ele roda a fila e o agendador; mais de uma réplica duplicaria os agendamentos.
3. Migrations: com `ROLE=web` elas não rodam no boot. Mantenha o comando de pre-deploy da Railway (`php artisan migrate --force`).
4. Cache, sessão e fila precisam estar no Redis antes de ter mais de uma réplica (ver `docs/infra/redis.md`).

## Geocodificação das lojas

Ao cadastrar ou trocar o endereço de uma loja, um job (`GeocodificarEmpresa`) busca as coordenadas no Nominatim, no máximo 1 por segundo. Variáveis: `GEOCODER_ENABLED` (padrão `true`), `GEOCODER_URL`, `GEOCODER_USER_AGENT`. Para lojas que já existem sem coordenadas, rode uma vez `php artisan empresas:geocodificar --limite=500`.
