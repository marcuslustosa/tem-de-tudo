# Winvo – Descoberta por localização, planos e app nativo (Fase 1)

Data: 2026-12-02 · Status: rascunho para revisão

## 1. Objetivo

Transformar o Winvo de "programa de fidelidade" em plataforma de descoberta local: o cliente abre o app, filtra por tipo de produto/serviço e vê o que há perto dele; a empresa paga um plano barato e ganha vitrine e alcance; 20 vendedores vendem a solução.

Metas de negócio: 20 vendedores x 10 empresas/dia = 200 empresas/dia (~6 mil/mês); 10 a 15 mil acessos simultâneos sem lentidão nem queda.

## 2. Decisões já tomadas

- Produção continua em winvo.up.railway.app por ora.
- Mapas: o melhor gratuito que escale (Leaflet + provedor de tiles trocável).
- Começar com 30 categorias.
- Entrega com motoboys próprios, R$ 1,00 por entrega cobrado da empresa, e o cliente final paga a entrega ao entregador. **Isso é Fase 2** e fica fora deste spec, exceto pela previsão de campos.
- Pagamento dentro do app não entra agora.
- Termos e LGPD serão escritos por mim; revisão jurídica é obrigatória antes de cliente real.

## 3. Fora do escopo (Fase 2)

Pedido/entrega, perfil entregador, despacho, pagamento do cliente, cobrança do R$ 1 por entrega, rastreio em tempo real, Google Agenda de duas vias, app nativo de loja.

## 4. Escopo da Fase 1

### 4.1 Base que aguenta a carga (primeiro)

- Servidor: trocar `php artisan serve` por **Nginx + PHP-FPM** (processos dinâmicos, OPcache ligado). Octane/FrankenPHP fica como evolução, porque exige código sem estado estático compartilhado e não foi auditado para isso.
- Várias réplicas do app na Railway, atrás do balanceador.
- **Redis** para cache, sessão e fila; um worker de fila separado.
- **Pooler de conexões** (PgBouncer) na frente do Postgres; índices e paginação obrigatória em toda lista.
- **CDN** (Cloudflare) na frente dos estáticos, com cabeçalhos de cache longos e arquivos com versão.
- Rate limit por IP e por usuário nas rotas públicas novas.
- Backup agendado do Postgres (requisito de entrada para clientes reais).
- Teste de carga com k6 como critério de aceite (seção 7).

### 4.2 Categorias e catálogo

- `categorias` passa a ter `parent_id`, `icone`, `tipo` (produto, servico, ambos). 30 categorias iniciais (lista no anexo A).
- `produtos` ganha `tipo` (produto|servico) e `duracao_min` (serviços).
- `empresa_horarios` (empresa_id, dia_semana, abre, fecha) para "aberto agora".

### 4.3 Descobrir perto de você

- `empresas` ganha `latitude`, `longitude`, `categoria_id` e índice composto. Hoje o model declara as colunas mas nenhuma migration as cria em `empresas`.
- `GET /api/descobrir?lat&lng&raio_km&categoria&q&aberto_agora&com_promocao&pagina`: filtro por caixa delimitadora no banco e distância (haversine) calculada em seguida, ordenado por distância, paginado, com cache curto por célula de grade (~1 km) e filtros.
- Geocodificação do endereço no cadastro da loja (Nominatim, só no cadastro; falha não bloqueia o cadastro, a loja fica sem pino até corrigir).
- Tela **Explorar**: mapa/lista alternáveis, chips de categoria, filtros, "Como chegar" por link (Google Maps/Waze/Apple Maps), sem API paga.
- Mapa: Leaflet + provedor de tiles configurável por variável de ambiente. Tiles do provedor externo entram na CSP.
- Métrica leve por empresa: visualizações, toques em WhatsApp, toques em rota (`empresa_eventos`), para a empresa enxergar o valor do plano.

### 4.4 Planos e vendedores

- Plano **R$ 79/mês** como `Plan`/`SubscriptionPlan` padrão, ligado ao `subscription.check` existente. Campo reservado `taxa_entrega_centavos` (100) sem cobrança ativa.
- Vendedor (perfil revenda já existente): código/link de indicação, empresa nasce vinculada ao vendedor, `comissoes` (revenda_id, empresa_id, valor, status) e painel simples com empresas ativadas e comissão do mês.

### 4.5 Agenda

- Serviços com agendamento: a loja define horários; o cliente reserva em `agendamentos` (empresa, cliente, item, inicio, fim, status) sem conflito de horário (restrição no banco).
- "Adicionar ao calendário" em arquivo `.ics` para cliente e loja.
- Agenda assinável da loja (`webcal://`, token por loja, somente leitura).

### 4.6 Termos e LGPD

- Política de privacidade e termos separados para cliente e empresa, em páginas servidas pelo app.
- Consentimento explícito de localização antes de pedir a permissão do navegador; a localização exata não é gravada no servidor, só usada na consulta.
- `consentimentos` (user_id, tipo, versao, aceito_em) com aceite versionado.
- Reaproveitar `DataPrivacyRequest`/`PrivacyController` para exportação e exclusão.

### 4.7 Cara de app nativo

- Service worker próprio: estáticos com cache (stale-while-revalidate), GETs de API públicos com cache curto e rede primeiro, página offline.
- Navegação inferior fixa, transições entre telas, áreas seguras do iPhone, sem rolagem elástica da página, sem realce de toque, esqueletos de carregamento no lugar de "carregando…".
- Pull-to-refresh, compartilhar pelo sistema, vibração leve em ações, ícone com contador onde o navegador permitir, telas de abertura (splash) do iOS.
- Mantém o tema claro/escuro e a identidade azul atual.

## 5. Dados e migrações

Todas as migrations novas são à prova de falha (`try/catch`) e idempotentes, conforme o CLAUDE.md do projeto, por rodarem no pre-deploy da Railway. Booleanos seguem as regras pg-safe. Buscas de texto usam `LOWER(...) LIKE`.

## 6. Testes

- Cada comportamento novo nasce com teste (TDD): distância e ordenação, raio, filtros combinados, aberto agora, conflito de agendamento, geração do `.ics`, vínculo vendedor-empresa, aceite de termos.
- Suíte atual (190 testes) segue verde a cada etapa.
- Varredura visual no claro e no escuro nas telas novas.

## 7. Critérios de aceite

- Teste de carga k6 com 15 mil usuários virtuais (com tempo de leitura entre ações) nas rotas de descoberta e nos estáticos: p95 abaixo de 500 ms e erros abaixo de 1%; resultado anexado ao repositório.
- Busca "perto de mim" com 70 mil empresas de teste: resposta abaixo de 300 ms com cache frio.
- PWA instala no Android e no iPhone, abre offline com a página de aviso e exibe splash.
- Nenhum dado real de paciente/cliente em testes ou logs.

## 8. Riscos

- Capacidade só é afirmada depois da medição; se o teste falhar, o ajuste vem antes de funções novas.
- Custo da Railway (réplicas, Redis, worker, pooler) cresce com o uso; estimar depois do primeiro teste.
- Textos jurídicos exigem revisão de advogado.
- Geocodificação gratuita tem limite; cadastro em massa dos vendedores pode precisar de fila.
- Acesso à agenda do aparelho não existe no PWA; só `.ics` e assinatura de calendário.

## 9. Ordem de entrega

1. Base de carga e teste k6 (4.1).
2. Categorias, catálogo e horários (4.2).
3. Descobrir perto de você (4.3).
4. Planos e vendedores (4.4).
5. Agenda (4.5).
6. Termos e LGPD (4.6) e app nativo (4.7), em paralelo desde a etapa 3.

## Anexo A – 30 categorias iniciais

Restaurantes · Lanchonetes e hamburguerias · Pizzarias · Padarias · Cafeterias · Docerias e sorveterias · Bares e conveniências · Mercados e hortifruti · Açougues e peixarias · Farmácias · Moda e acessórios · Calçados · Eletrônicos e celulares · Casa e decoração · Material de construção · Papelaria e livraria · Floriculturas e presentes · Salões e barbearias · Estética e spa · Clínicas e consultórios · Dentistas · Academias e esportes · Pet shops e veterinários · Óticas · Postos de combustível · Oficinas e autopeças · Lava-jato · Corretores e imobiliárias · Reparos e manutenção · Educação e cursos
