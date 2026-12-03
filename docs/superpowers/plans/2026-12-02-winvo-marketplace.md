# Winvo Marketplace Fase 1 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Entregar descoberta de lojas por localização, 30 categorias, plano de R$ 79, vendedores com comissão, agenda, LGPD e cara de app nativo, sobre uma base que aguente 10 a 15 mil acessos simultâneos, tudo na Railway.

**Architecture:** Laravel existente (API em `backend/routes/api.php`, páginas estáticas em `backend/public`, bundle `public/js/stitch-app.js`). A base de carga vem primeiro (Nginx + PHP-FPM, Redis, pooler, CDN). A distância é calculada em PHP depois de um filtro por caixa delimitadora no banco, porque o SQLite local não tem funções trigonométricas garantidas e o Postgres de produção não precisa de PostGIS nesta escala.

**Tech Stack:** Laravel 11, PHP 8.2, PostgreSQL (Railway), SQLite local, Redis, Nginx + PHP-FPM, Leaflet (hospedado localmente), PHPUnit, k6.

**Spec:** `docs/superpowers/specs/2026-12-02-winvo-marketplace-design.md`

## Global Constraints

- Produção segue em `winvo.up.railway.app`; tudo roda na Railway (app, Postgres, Redis, worker).
- Plano de **R$ 79/mês**; campo reservado `taxa_entrega_centavos` = 100, **sem cobrança ativa** nesta fase.
- Fora do escopo: pedido/entrega, entregador, pagamento do cliente, R$ 1 por entrega, rastreio em tempo real, Google Agenda de duas vias, app de loja.
- Migrations à prova de falha (`try/catch`), idempotentes e pg-safe: booleanos via macros `whereTrue`/`whereFalse`, trait `PgSafeBooleans` e `'true'`/`'false'` em `DB::table()`; buscas de texto com `LOWER(col) LIKE ?`.
- Comentário de código: no máximo uma linha, sem narrar histórico.
- Textos de interface em pt-BR com acentuação correta; tema azul `--accent`, claro e escuro.
- Depois de editar `public/js/stitch-app.js`: `node --check`, regerar `public/dist/stitch-app.min.js` com terser e subir o `?v=` em todos os HTML. Classe Tailwind nova: regerar `tdt-utilities.css`. Ícone novo: regerar a fonte de ícones.
- Nenhuma ação de commit, push, merge ou mudança em produção/Railway sem pedido literal do usuário na hora. Cada mudança paga na Railway (réplica, Redis, pooler, backup) pede confirmação antes.
- Dados de teste fictícios; nada de dado real de cliente em teste ou log.
- Critérios de aceite do spec: k6 com 15 mil usuários virtuais, p95 abaixo de 500 ms e erros abaixo de 1%; busca "perto de mim" abaixo de 300 ms com 70 mil empresas e cache frio; suíte atual (190 testes) verde a cada tarefa.
- Decisão em aberto: **valor da comissão do vendedor** não está no spec. Fica em `config('winvo.comissao_centavos')` com padrão 0 até o usuário informar.

## Review Focus

Entradas que o spec não menciona e que mais provavelmente quebram, com o teste na tarefa dona:

1. Coordenadas inválidas (fora de -90/90 e -180/180, não numéricas, ausentes): 422 claro, nunca erro 500 (Task 5).
2. Empresa sem latitude/longitude: não aparece no mapa nem quebra a ordenação (Task 5).
3. Horário que cruza a meia-noite (bar aberto das 18h às 02h) e dia sem expediente (Task 4).
4. Dois clientes reservando o mesmo horário ao mesmo tempo, e reserva em horário passado (Task 11).
5. Texto com `%`, `_`, aspas e acentos na busca `q` e no `.ics` (Tasks 5 e 11).

---

## File Structure

| Arquivo | Responsabilidade |
|---|---|
| `Dockerfile`, `backend/docker/nginx.conf`, `backend/docker/php-fpm.conf`, `backend/docker/start-railway.sh` | Imagem Nginx + PHP-FPM e script de boot (hoje o script está embutido no Dockerfile) |
| `backend/app/Support/Geo.php` | `distanciaKm`, `caixa`, validação de coordenadas |
| `backend/app/Services/DescobrirService.php` | Consulta "perto de você" com filtros e cache |
| `backend/app/Services/AberturaService.php` | "Aberto agora" a partir de `empresa_horarios` |
| `backend/app/Services/GeocodificacaoService.php` | Endereço para coordenada (Nominatim) |
| `backend/app/Services/AgendamentoService.php`, `backend/app/Support/IcsBuilder.php` | Reserva sem conflito e arquivo `.ics` |
| `backend/app/Services/ComissaoService.php` | Comissão por empresa ativada |
| `backend/app/Services/ConsentimentoService.php` | Aceite versionado de termos e localização |
| `backend/app/Http/Controllers/DescobrirController.php`, `AgendamentoController.php`, `EventoEmpresaController.php` | Camada HTTP fina, só valida e delega |
| `backend/public/explorar.html`, `termos.html`, `privacidade.html`, `offline.html`, `sw.js` | Telas e service worker |
| `backend/public/js/lib/leaflet/` | Leaflet hospedado localmente (CSP) |
| `backend/scripts/carga/descobrir.js`, `backend/app/Console/Commands/SeedCarga.php` | Teste de carga k6 e massa de dados local |

---

### Task 1: Servidor Nginx + PHP-FPM

Observação: o `start-railway.sh` atual já usa `PHP_CLI_SERVER_WORKERS=4`, mas continua sendo o servidor de desenvolvimento do PHP, sem fila de conexões nem controle de processos.

**Files:**
- Modify: `Dockerfile` (base `php:8.2-fpm`, instala `nginx`, copia as configs, extrai o script de boot)
- Create: `backend/docker/nginx.conf`, `backend/docker/php-fpm.conf`, `backend/docker/start-railway.sh`
- Test: `backend/tests/Feature/ServidorProducaoTest.php`

**Interfaces:**
- Produces: variáveis `PHP_FPM_MAX_CHILDREN` (padrão 20), `NGINX_WORKER_CONNECTIONS` (padrão 4096); rota `/health` mantida para o healthcheck.

- [ ] **Step 1: Write the failing test** `test_dockerfile_sobe_nginx_e_fpm_sem_artisan_serve`: o Dockerfile e o `start-railway.sh` contêm `php-fpm` e `nginx` e **não** contêm `artisan serve`; `test_nginx_serve_estaticos_com_cache_longo`: `nginx.conf` tem `expires 1y` e `immutable` para `/dist/`, `/css/`, `/fonts/`, `/img/` e `Cache-Control: no-cache` para `*.html`; `test_nginx_encaminha_api_para_o_fpm`: contém `fastcgi_pass` e `try_files $uri /index.php`.
- [ ] **Step 2: Run** `cd backend && php vendor/phpunit/phpunit/phpunit --filter ServidorProducaoTest` — Expected: FAIL.
- [ ] **Step 3: Implement** a imagem. `php-fpm.conf` com `pm = dynamic` e `pm.max_children = ${PHP_FPM_MAX_CHILDREN}`; OPcache ligado com `validate_timestamps=0`. O script de boot mantém o que já faz hoje (migrate, `app:ensure-demo-access`, seed opcional, scheduler) e termina em `exec supervisord`-equivalente simples: sobe o FPM em segundo plano e `exec nginx -g 'daemon off;'`. A porta vem de `${PORT}`.
- [ ] **Step 4: Run** o teste — Expected: PASS. Rodar também `DeployAutomationTest` e ajustar as asserções que citam `artisan serve`.
- [ ] **Step 5: Verificação local da imagem** (se Docker estiver disponível): build e `curl /health` retornam 200. Se não houver Docker, registrar que a verificação real será o deploy na Railway.
- [ ] **Gate Railway:** o deploy só acontece com o pedido do usuário para publicar. Antes, o usuário confirma o `PHP_FPM_MAX_CHILDREN` contra a memória do plano contratado.

### Task 2: Redis para cache, sessão e fila

**Files:**
- Modify: `backend/config/cache.php`, `backend/config/session.php`, `backend/config/queue.php`, `backend/config/database.php` (conexão `redis` lendo `REDIS_URL`), `backend/composer.json` (`predis/predis`)
- Test: `backend/tests/Feature/RedisConfigTest.php`

**Interfaces:**
- Produces: com `REDIS_URL` definida, `CACHE_STORE`, `SESSION_DRIVER` e `QUEUE_CONNECTION` passam a `redis` por padrão; sem ela, o comportamento atual continua (arquivo/banco).

- [ ] **Step 1: Write the failing test** `test_sem_redis_url_mantem_drivers_atuais` e `test_com_redis_url_usa_redis_como_padrao` (define a env em teste e recarrega a config).
- [ ] **Step 2: Run** `--filter RedisConfigTest` — Expected: FAIL.
- [ ] **Step 3: Implement** os defaults condicionais em config e a conexão redis; o worker de fila entra como segundo processo opcional do boot (`RUN_QUEUE_WORKER=true`).
- [ ] **Step 4: Run** o teste e a suíte inteira (`timeout 580 php vendor/phpunit/phpunit/phpunit --no-coverage`) — Expected: 0 falhas.
- [ ] **Gate Railway:** criar o serviço Redis e a variável `REDIS_URL` só com a confirmação do custo pelo usuário.

### Task 3: Cabeçalhos de cache para CDN e pooler de conexões

**Files:**
- Modify: `backend/docker/nginx.conf` (já na Task 1), `backend/config/database.php` (pgsql com `sslmode`, `PDO::ATTR_PERSISTENT` desligado e porta do pooler via `DB_POOLER_URL`)
- Create: `docs/infra/cdn-e-pooler.md` (passo a passo do Cloudflare e do PgBouncer na Railway)
- Test: `backend/tests/Feature/CabecalhosDeCacheTest.php`

**Interfaces:**
- Consumes: `nginx.conf` da Task 1.
- Produces: assets versionados (`?v=`) com `Cache-Control: public, max-age=31536000, immutable`.

- [ ] **Step 1: Write the failing test** `test_html_nunca_e_cacheado_e_assets_versionados_sao_imutaveis` (lê `nginx.conf`) e `test_banco_usa_pooler_quando_configurado` (com `DB_POOLER_URL`, `config('database.connections.pgsql.host')` aponta para o pooler).
- [ ] **Step 2–4:** rodar, implementar, rodar — Expected: PASS.
- [ ] **Gate Railway/Cloudflare:** o usuário cria a conta e aponta o DNS; sem domínio próprio o CDN fica documentado e desligado.

### Task 4: Categorias em árvore, catálogo e horários

**Files:**
- Create: `backend/database/migrations/2026_12_03_000001_marketplace_categorias_catalogo.php`, `backend/app/Models/EmpresaHorario.php`, `backend/app/Services/AberturaService.php`
- Modify: `backend/app/Models/Categoria.php` (se existir; senão criar), `backend/app/Models/Produto.php`, `backend/app/Models/Empresa.php`
- Test: `backend/tests/Feature/CategoriasEHorariosTest.php`

**Interfaces:**
- Produces: `categorias.parent_id`, `categorias.icone`, `categorias.tipo`; `produtos.tipo` (`produto|servico`), `produtos.duracao_min`; tabela `empresa_horarios(empresa_id, dia_semana 0-6, abre, fecha)`; `empresas.categoria_id`; `AberturaService::abertoAgora(Empresa $empresa, \Carbon\CarbonInterface $agora): bool`.

- [ ] **Step 1: Write the failing tests:** `test_migration_cria_as_30_categorias_do_spec_sem_duplicar` (roda duas vezes, conta 30 `slug` únicos); `test_aberto_agora_dentro_do_expediente`; `test_aberto_agora_cruzando_meia_noite` (18:00–02:00, às 01:00 de terça vale o expediente de segunda); `test_fechado_em_dia_sem_expediente`; `test_empresa_sem_horarios_conta_como_nao_informado` (retorna `false` e o filtro "aberto agora" a exclui).
- [ ] **Step 2: Run** `--filter CategoriasEHorariosTest` — Expected: FAIL.
- [ ] **Step 3: Implement** a migration em `try/catch`, mantendo as 13 categorias atuais e substituindo pela lista do Anexo A via `updateOrInsert` por `slug`. Associar empresas existentes a `categoria_id` pelo nome do campo `categoria` quando houver correspondência.
- [ ] **Step 4: Run** o teste — Expected: PASS. Rodar `RotasPublicasAjustesTest` para garantir que `/api/categorias` segue respondendo.
- [ ] **Step 5:** `php -l` em cada PHP novo.

### Task 5: Endpoint "Perto de você"

**Files:**
- Create: `backend/database/migrations/2026_12_03_000002_empresas_localizacao.php`, `backend/app/Support/Geo.php`, `backend/app/Services/DescobrirService.php`, `backend/app/Http/Controllers/DescobrirController.php`
- Modify: `backend/routes/api.php` (rota pública `GET /descobrir` com `throttle:60,1`)
- Test: `backend/tests/Feature/DescobrirTest.php`, `backend/tests/Unit/GeoTest.php`

**Interfaces:**
- Produces: `Geo::distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float`; `Geo::caixa(float $lat, float $lng, float $raioKm): array{lat_min: float, lat_max: float, lng_min: float, lng_max: float}`; `DescobrirService::buscar(float $lat, float $lng, array $filtros, int $pagina = 1, int $porPagina = 20): array{data: list<array>, pagina: int, tem_mais: bool}`.
- Filtros aceitos: `raio_km` (padrão 5, máximo 50), `categoria` (slug), `q`, `aberto_agora`, `com_promocao`.
- Resposta por item: `id, nome, categoria, logo, distancia_km (1 casa), latitude, longitude, avaliacao_media, aberto_agora, tem_promocao`.

- [ ] **Step 1: Write the failing tests** (unit): `test_distancia_sao_paulo_rio_fica_perto_de_360_km` (tolerância 5 km); `test_caixa_contem_ponto_dentro_do_raio`. (feature): `test_lista_ordenada_por_distancia`; `test_respeita_raio`; `test_filtra_categoria_por_slug`; `test_busca_q_ignora_maiusculas_e_acentos_basicos`; `test_q_com_percentual_e_underscore_e_tratado_como_texto_literal`; `test_lat_fora_do_intervalo_retorna_422`; `test_lat_nao_numerica_retorna_422`; `test_empresa_sem_coordenada_nao_aparece`; `test_empresa_inativa_ou_pendente_nao_aparece`; `test_por_pagina_acima_de_50_e_limitado`; `test_resposta_vem_do_cache_na_segunda_chamada` (mesma célula de ~1 km e mesmos filtros, `DB::getQueryLog()` vazio).
- [ ] **Step 2: Run** `--filter "DescobrirTest|GeoTest"` — Expected: FAIL.
- [ ] **Step 3: Implement.** Migration: `empresas.latitude`/`longitude` decimal(10,7) nulos e índice `(latitude, longitude)`, só se faltarem. Serviço: filtro por caixa no banco com no máximo 500 candidatos, distância em PHP, ordenação, paginação, cache de 60 s com chave `descobrir:{lat2casas}:{lng2casas}:{hash dos filtros}`. A busca `q` escapa `%` e `_` e usa `LOWER(col) LIKE ? ESCAPE '\'`. Ativo via `whereTrue('ativo')`.
- [ ] **Step 4: Run** os testes — Expected: PASS.
- [ ] **Step 5:** `php -l` e suíte completa.

### Task 6: Geocodificação no cadastro da loja

**Files:**
- Create: `backend/app/Services/GeocodificacaoService.php`
- Modify: `backend/app/Http/Controllers/EmpresaController.php` e `RevendaController::criarEmpresa` (chamam o serviço depois de salvar o endereço)
- Test: `backend/tests/Feature/GeocodificacaoTest.php`

**Interfaces:**
- Produces: `GeocodificacaoService::coordenadas(string $endereco): ?array{lat: float, lng: float}`; devolve `null` em qualquer falha e **nunca lança**.

- [ ] **Step 1: Write the failing tests** com `Http::fake()`: `test_endereco_valido_retorna_coordenadas`; `test_resposta_vazia_retorna_null`; `test_timeout_retorna_null_e_cadastro_continua`; `test_envia_user_agent_generico_sem_dados_pessoais`; `test_nao_chama_o_servico_duas_vezes_para_o_mesmo_endereco` (cache de 30 dias).
- [ ] **Step 2–4:** rodar, implementar (Nominatim, 1 requisição por segundo via `RateLimiter`, timeout de 3 s), rodar.
- [ ] **Step 5:** `test_cadastro_de_empresa_salva_coordenadas_quando_geocodifica` em `PublicCompanyRegistrationTest`.

### Task 7: Tela Explorar com mapa

**Files:**
- Create: `backend/public/explorar.html`, `backend/public/js/lib/leaflet/leaflet.js`, `leaflet.css`, imagens e `LICENSE`
- Modify: `backend/public/js/stitch-app.js` (módulo da página `explorar`), `backend/app/Http/Middleware/SecurityHeadersMiddleware.php` (`img-src` com o host em `config('services.mapas.tiles_host')`), `backend/config/services.php`, dock de `home.html` e `dashboard-cliente.html`
- Test: `backend/tests/Feature/ExplorarTest.php`

**Interfaces:**
- Consumes: `GET /api/descobrir` (Task 5) e `GET /api/categorias`.
- Produces: `MAPA_TILES_URL` e `MAPA_TILES_HOST` por variável de ambiente; sem elas, usa os tiles do OpenStreetMap só em ambiente não produtivo.

- [ ] **Step 1: Write the failing tests:** `test_pagina_explorar_existe_e_carrega_bundle_e_leaflet_local`; `test_csp_inclui_o_host_de_tiles_configurado`; `test_csp_nao_libera_cdn_externo_de_scripts`; `test_dock_do_cliente_tem_link_para_explorar`; `test_explorar_pede_permissao_de_localizacao_apenas_depois_do_aceite` (o JS referencia o consentimento antes de `geolocation`).
- [ ] **Step 2: Run** `--filter ExplorarTest` — Expected: FAIL.
- [ ] **Step 3: Implement** a tela: alternar mapa/lista, chips de categoria, filtros "aberto agora" e "com promoção", botão "Como chegar" por link universal, esqueleto de carregamento, estado vazio e estado "sem permissão de localização" (pede a cidade por texto). Sem coordenadas do usuário, nada é chamado.
- [ ] **Step 4:** `node --check`, regerar o bundle, subir `?v=`, regerar `tdt-utilities.css` se houver classe nova; rodar o teste.
- [ ] **Step 5:** varredura visual no claro e no escuro (`shots-tool/varredura.js`) incluindo `explorar.html`.

### Task 8: Métricas leves por loja

**Files:**
- Create: `backend/database/migrations/2026_12_03_000003_empresa_eventos.php`, `backend/app/Http/Controllers/EventoEmpresaController.php`
- Modify: `backend/routes/api.php` (`POST /empresas/{id}/eventos`, `throttle:30,1`), `backend/public/js/stitch-app.js`, `backend/public/dashboard_parceiro.html`
- Test: `backend/tests/Feature/EventosEmpresaTest.php`

**Interfaces:**
- Produces: `empresa_eventos(id, empresa_id, tipo, created_at)` com `tipo` em `visualizacao|whatsapp|rota`; o painel mostra totais dos últimos 7 dias.

- [ ] **Step 1: Write the failing tests:** `test_registra_evento_valido`; `test_tipo_desconhecido_retorna_422`; `test_empresa_inexistente_retorna_404`; `test_nao_guarda_ip_nem_usuario` (a tabela não tem essas colunas); `test_painel_da_empresa_soma_ultimos_7_dias`.
- [ ] **Step 2–4:** rodar, implementar, rodar.

### Task 9: Plano de R$ 79

**Files:**
- Create: `backend/database/migrations/2026_12_03_000004_plano_winvo_79.php`
- Modify: `backend/database/seeders/ProductionDemoSeeder.php`, `backend/app/Models/SubscriptionPlan.php`, `backend/app/Http/Controllers/RevendaController.php` (plano padrão), `backend/public/criar_conta.html` (se exibir preços)
- Test: `backend/tests/Feature/PlanoWinvoTest.php`

**Interfaces:**
- Produces: `subscription_plans` com `name = winvo`, `display_name = 'Winvo'`, `monthly_price_cents = 7900`, `taxa_entrega_centavos = 100` (coluna nova, sem uso em cobrança).

- [ ] **Step 1: Write the failing tests:** `test_migration_cria_plano_de_79_reais_uma_vez`; `test_taxa_de_entrega_fica_reservada_e_nao_entra_na_fatura` (`BillingService` ignora o campo); `test_empresa_sem_assinatura_ativa_continua_bloqueada_pelo_subscription_check`.
- [ ] **Step 2–4:** rodar, implementar (`try/catch`, `updateOrInsert` por `name`), rodar `BillingServiceTest` junto.

### Task 10: Vendedores e comissão

**Files:**
- Create: `backend/database/migrations/2026_12_03_000005_vendedores_comissoes.php`, `backend/app/Models/Comissao.php`, `backend/app/Services/ComissaoService.php`, `backend/config/winvo.php`
- Modify: `backend/app/Http/Controllers/RevendaController.php`, `backend/routes/api.php`, `backend/public/revenda_painel.html`, `backend/public/js/stitch-app.js`
- Test: `backend/tests/Feature/VendedorComissaoTest.php`

**Interfaces:**
- Produces: `empresas.revenda_id` (nulo), `users.codigo_indicacao` (único, para perfil revenda), tabela `comissoes(id, revenda_id, empresa_id, valor_centavos, status pendente|paga, competencia)`; `ComissaoService::registrarAtivacao(Empresa $empresa): ?Comissao` (idempotente por empresa); `GET /api/revenda/comissoes` com totais do mês.
- Consumes: `config('winvo.comissao_centavos')`, padrão 0.

- [ ] **Step 1: Write the failing tests:** `test_empresa_criada_pelo_vendedor_nasce_vinculada`; `test_cadastro_com_codigo_de_indicacao_vincula_o_vendedor`; `test_codigo_inexistente_nao_bloqueia_o_cadastro`; `test_ativacao_gera_uma_unica_comissao` (chamar duas vezes não duplica); `test_comissao_zero_nao_cria_registro_quando_valor_nao_configurado`; `test_vendedor_so_enxerga_as_proprias_comissoes`; `test_admin_nao_perde_acesso_ao_painel_de_revenda`.
- [ ] **Step 2–4:** rodar, implementar, rodar.
- [ ] **Step 5:** `differential-review` neste diff por tocar autorização e dinheiro.

### Task 11: Agenda e `.ics`

**Files:**
- Create: `backend/database/migrations/2026_12_03_000006_agendamentos.php`, `backend/app/Models/Agendamento.php`, `backend/app/Services/AgendamentoService.php`, `backend/app/Support/IcsBuilder.php`, `backend/app/Http/Controllers/AgendamentoController.php`
- Modify: `backend/routes/api.php`, `backend/public/detalhe_do_parceiro.html`, `backend/public/js/stitch-app.js`, `backend/public/gest_o_de_ofertas_parceiro.html` (horários e feed)
- Test: `backend/tests/Feature/AgendamentoTest.php`, `backend/tests/Unit/IcsBuilderTest.php`

**Interfaces:**
- Produces: `AgendamentoService::reservar(Empresa $empresa, User $cliente, Produto $servico, \Carbon\CarbonInterface $inicio): Agendamento` (lança `HorarioIndisponivel`); `IcsBuilder::evento(string $uid, string $titulo, CarbonInterface $inicio, CarbonInterface $fim, string $local, string $descricao): string`; rotas `POST /api/cliente/agendamentos`, `GET /api/cliente/agendamentos/{id}.ics`, `GET /api/empresas/{id}/horarios-livres?data=`, `GET /api/agenda/{token}.ics` (feed da loja, token por loja).
- Restrição de banco: índice único `(empresa_id, inicio)` e checagem de sobreposição dentro de transação com `lockForUpdate`.

- [ ] **Step 1: Write the failing tests:** `test_reserva_cria_agendamento_com_fim_pela_duracao_do_servico`; `test_dois_clientes_no_mesmo_horario_so_um_reserva`; `test_horario_sobreposto_e_recusado`; `test_horario_no_passado_e_recusado`; `test_horario_fora_do_expediente_e_recusado`; `test_ics_escapa_virgula_ponto_e_virgula_e_quebra_de_linha`; `test_ics_dobra_linhas_acima_de_75_octetos_com_acentos`; `test_ics_usa_utc_e_uid_estavel`; `test_feed_com_token_invalido_retorna_404`; `test_cliente_nao_baixa_ics_de_agendamento_alheio`.
- [ ] **Step 2: Run** `--filter "AgendamentoTest|IcsBuilderTest"` — Expected: FAIL.
- [ ] **Step 3: Implement** em transação; fuso `America/Sao_Paulo` na entrada, UTC no `.ics`; `Content-Type: text/calendar; charset=utf-8`.
- [ ] **Step 4:** rodar os testes — Expected: PASS; regerar bundle e subir `?v=`.
- [ ] **Step 5:** `differential-review` por tocar autorização por dono do recurso.

### Task 12: Termos, privacidade e consentimento

**Files:**
- Create: `backend/database/migrations/2026_12_03_000007_consentimentos.php`, `backend/app/Models/Consentimento.php`, `backend/app/Services/ConsentimentoService.php`, `backend/public/privacidade.html`
- Modify: `backend/public/termos.html` (termos de cliente e de empresa separados), `backend/public/criar_conta.html`, `backend/app/Http/Controllers/PrivacyController.php`, `backend/routes/api.php`, `backend/public/js/stitch-app.js`
- Test: `backend/tests/Feature/ConsentimentoTest.php`

**Interfaces:**
- Produces: `ConsentimentoService::registrar(User $user, string $tipo, string $versao): Consentimento` com `tipo` em `termos|privacidade|localizacao`; constante `ConsentimentoService::VERSAO_ATUAL`; `POST /api/consentimentos`; o cadastro exige o aceite de termos e privacidade.

- [ ] **Step 1: Write the failing tests:** `test_cadastro_sem_aceite_retorna_422`; `test_aceite_grava_tipo_versao_e_data`; `test_nova_versao_pede_novo_aceite`; `test_localizacao_so_e_pedida_depois_do_consentimento`; `test_exclusao_de_conta_remove_consentimentos` (junto do fluxo de `ExcluirContaTest`); `test_paginas_de_termos_e_privacidade_existem_e_citam_lgpd`.
- [ ] **Step 2–4:** rodar, implementar, rodar. Os textos são rascunho técnico em linguagem simples e levam, no topo do arquivo de entrega, o aviso de que precisam de revisão jurídica antes de uso com cliente real.
- [ ] **Step 5:** `differential-review` por tocar dados pessoais.

### Task 13: Cara de app nativo

**Escopo visual (confirmado pelo usuário: o app deve parecer nativo também na aparência, não só se comportar como tal):**
- Barra de abas inferior fixa em todas as telas de cliente e de empresa, com ícone, rótulo e estado ativo em pílula, respeitando a área segura do iPhone.
- Cabeçalho com título grande que encolhe ao rolar, no lugar de barra de site.
- Listas em células nativas (ícone, título, subtítulo, seta, separador fino); cartões sem sombra pesada.
- Folhas inferiores (bottom sheets, com arrastar para fechar) no lugar de modais centralizados.
- Controles no padrão do sistema: segmentado, interruptor, chips; alvos de toque de pelo menos 44 px.
- Transições entre telas (View Transitions API com alternativa sem ela), animação curta e `prefers-reduced-motion` respeitado.
- Nada com cara de site: sem rolagem elástica da página, sem seleção de texto na interface, sem links sublinhados em botões, barra de status integrada ao tema (`theme-color` por tema).
- Testes adicionais: `test_telas_de_cliente_e_empresa_tem_barra_de_abas`, `test_modais_usam_folha_inferior`, `test_alvos_de_toque_tem_minimo_de_44px`, `test_animacoes_respeitam_reduced_motion`; mais captura de tela em 390 px nos dois temas, revisada por mim e depois por você no aparelho.

**Files:**
- Create: `backend/public/sw.js`, `backend/public/offline.html`, imagens de abertura do iOS em `backend/public/img/splash/`
- Modify: `backend/public/js/stitch-app.js` (registro do SW em `sw.js`, pull-to-refresh, esqueletos, vibração, compartilhar), `backend/public/css/tdt-ui.css` (área segura, `overscroll-behavior`, `-webkit-tap-highlight-color`, transições, esqueleto), todos os HTML (`apple-touch-startup-image`, subir `?v=`), `backend/public/sw-push.js` (importado pelo `sw.js`)
- Test: `backend/tests/Feature/AppNativoTest.php`

**Interfaces:**
- Produces: `sw.js` com `importScripts('/sw-push.js')`, estratégia `stale-while-revalidate` para estáticos versionados e rede primeiro com cache curto para GETs públicos de `/api/descobrir`, `/api/categorias`; fallback para `/offline.html` em navegação.
- O registro do push (hoje `/sw-push.js` nas linhas ~1338 e ~2255 do bundle) passa a usar `/sw.js`.

- [ ] **Step 1: Write the failing tests:** `test_service_worker_existe_e_importa_o_de_push`; `test_service_worker_tem_fallback_offline`; `test_nao_cacheia_rotas_autenticadas` (o SW ignora `Authorization`); `test_bundle_registra_sw_js_e_nao_mais_sw_push_direto`; `test_todas_as_paginas_tem_splash_e_theme_color` (estende `AtalhoNaTelaInicialTest`); `test_css_tem_area_segura_e_sem_realce_de_toque`; `test_identidade_visual_continua_sem_gradiente_rosa` (suíte `IdentidadeVisualTest` segue verde).
- [ ] **Step 2–4:** rodar, implementar, rodar; `node --check` e bundle.
- [ ] **Step 5:** varredura visual nos dois temas e teste manual no celular (instalar, abrir offline, receber push); o teste em aparelho real é do usuário.

### Task 14: Teste de carga

**Files:**
- Create: `backend/scripts/carga/descobrir.js` (k6), `backend/app/Console/Commands/SeedCarga.php`, `docs/infra/teste-de-carga.md`
- Test: `backend/tests/Feature/SeedCargaTest.php`

**Interfaces:**
- Produces: `php artisan app:seed-carga --empresas=70000` (recusa rodar fora de `APP_ENV=local`/`testing`); o script k6 lê `BASE_URL` e simula 15 mil usuários virtuais com tempo de leitura, mistura de estáticos e `/api/descobrir`, com limiares `http_req_duration{p(95)}<500` e `http_req_failed<0.01`.

- [ ] **Step 1: Write the failing tests:** `test_seed_carga_recusa_ambiente_de_producao`; `test_seed_carga_cria_a_quantidade_pedida_com_coordenadas_validas` (usa 200 no teste).
- [ ] **Step 2–4:** rodar, implementar, rodar.
- [ ] **Step 5: Medição local:** com 70 mil empresas no SQLite local, medir `/api/descobrir` com cache frio e registrar o tempo em `docs/infra/teste-de-carga.md`; critério: abaixo de 300 ms. Se falhar, otimizar o índice ou reduzir o teto de candidatos antes de seguir.
- [ ] **Gate Railway:** a execução do k6 contra produção (que gera carga real e custo) só acontece com ordem do usuário, em horário combinado.

### Task 15: Backup e fechamento

- [ ] **Step 1:** Com a confirmação de custo do usuário, ligar o backup agendado do Postgres pela Railway e confirmar que existe pelo menos um backup listado.
- [ ] **Step 2:** Atualizar `CLAUDE.md` do repositório (servidor, Redis, categorias, agenda, SW) e a memória do projeto.
- [ ] **Step 3:** Rodar a suíte completa, `php -l` em tudo que mudou e a varredura visual; apresentar o resultado e perguntar "posso commitar/pushar isso?".

## Self-Review

- **Cobertura do spec:** 4.1 nas Tasks 1–3, 14 e 15; 4.2 na Task 4; 4.3 nas Tasks 5–8; 4.4 nas Tasks 9–10; 4.5 na Task 11; 4.6 na Task 12; 4.7 na Task 13; critérios de aceite na Task 14.
- **Consistência de tipos:** `DescobrirService::buscar`, `Geo::distanciaKm`/`caixa`, `AberturaService::abertoAgora`, `AgendamentoService::reservar`, `IcsBuilder::evento`, `ComissaoService::registrarAtivacao` e `ConsentimentoService::registrar` aparecem com a mesma assinatura onde são consumidos.
- **Pendência declarada:** valor da comissão (Global Constraints). Nada foi inventado.
