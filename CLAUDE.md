# CLAUDE.md

Guia para trabalhar neste repositório. Edite à vontade.

## O que é o projeto

**Prime Clube** (antes Winvo e "Tem de Tudo"; esses nomes seguem no repositório e nas chaves internas, como `winvo-marca`, `winvo_*` e o plano `winvo`). O logo é o oficial do cliente (escrito "prime club", com o símbolo Prime Tela no ícone); o nome do app continua Prime Clube — plataforma de programa de fidelidade que conecta **clientes** e
**estabelecimentos (empresas)**. Cliente acumula/resgata pontos, bônus e benefícios;
empresa cria ofertas e valida no balcão; **admin master** aprova empresas e gerencia tudo.

## Stack e estrutura

- **Backend:** Laravel (PHP 8.2) em [backend/](backend/). API em [backend/routes/api.php](backend/routes/api.php).
- **Frontend:** páginas **HTML estáticas** + Tailwind (via CDN) em [backend/public/](backend/public/),
  com um bundle JS único: fonte [backend/public/js/stitch-app.js](backend/public/js/stitch-app.js)
  → servido minificado em [backend/public/dist/stitch-app.min.js](backend/public/dist/stitch-app.min.js).
  Todas as páginas carregam o **`/dist/stitch-app.min.js`**.
- **Banco:** local = **SQLite**; produção (Railway) = **PostgreSQL**.

## Comandos essenciais

```bash
# Setup local (sem isso, o app cai em pgsql+SSL e dá 500):
cp backend/.env.local backend/.env        # configura SQLite
cd backend && php artisan migrate --force # cria/atualiza tabelas
php artisan serve                          # sobe o servidor local

# Após editar o JS (public/js/stitch-app.js), SEMPRE regerar o bundle servido:
node --check public/js/stitch-app.js       # valida sintaxe
npx --yes terser public/js/stitch-app.js --compress --mangle --output public/dist/stitch-app.min.js --comments false

# O app NAO carrega o Tailwind: as classes utilitarias usadas pelas paginas vem de
# public/css/tdt-utilities.css (gerado). Ao usar uma classe nova, regerar a partir de backend/:
npx --yes tailwindcss@3 -c resources/tailwind/utilities.config.cjs -i resources/tailwind/utilities.css -o public/css/tdt-utilities.css --minify
# Cores claras (bg-white, bg-slate-*) tem mapeamento do tema escuro no fim do tdt-ui.css.

# Lint PHP antes de commitar:
php -l caminho/do/arquivo.php
```

## Fontes e ícones (sem Google)

- Inter, Poppins, Fredoka (títulos) e os ícones vêm de `backend/public/fonts/` e `css/fonts.css`; nenhuma página chama o Google.
- Ícone novo em HTML, JS, seeders ou migrations: regerar a fonte com `python backend/scripts/gerar_fonte_de_icones.py <pasta>/node_modules/material-symbols`
  (precisa de `pip install fonttools brotli` e `npm i material-symbols`). Ícone que não entra na fonte aparece como texto.

## ⚠️ Gotchas críticos (PostgreSQL em produção)

O app foi desenvolvido para **SQLite/MySQL** (tolerantes) mas roda em **PostgreSQL**
(estrito) no Railway. Isso causa duas classes de bug que JÁ apareceram várias vezes:

1. **Boolean ≠ integer.** Enviar `1`/`0` ou PHP `true`/`false` (Laravel converte bool→int)
   para coluna `boolean` do pg estoura (`SQLSTATE 42804/42883`).
   - **Leitura (WHERE):** use os macros `whereTrue('col')` / `whereFalse('col')`
     (registrados em [AppServiceProvider](backend/app/Providers/AppServiceProvider.php)) em vez de `where('col', true)`.
   - **Escrita (INSERT/UPDATE via model):** use o trait
     [PgSafeBooleans](backend/app/Models/Concerns/PgSafeBooleans.php) no model (mutators
     gravam `'true'`/`'false'` no pg). NÃO usar em models cujo fluxo já converte manualmente
     (ex.: `User` no register) para evitar dupla conversão.
   - **Escrita via `DB::table()` ou mass-update:** use string pg-safe (`'true'`/`'false'`)
     ou `DB::raw('false')` — o trait/mutator NÃO é aplicado nesses casos.

2. **`LIKE` é case-sensitive no pg.** Busca por "sushi" não acha "Makoto Sushi".
   - Use `whereRaw('LOWER(col) LIKE ?', ['%'.mb_strtolower($termo).'%'])` em buscas de texto.

## Deploy (Railway)

- Push no `main` do GitHub → **deploy automático**.
- O **Pre-deploy Command** (nas Settings do serviço Railway) roda `php artisan migrate --force`
  (e seed). **Se ele falhar, o deploy inteiro falha** e a versão antiga continua no ar.
  → **Migrations novas devem ser à prova de falha** (envolver em `try/catch`), pois uma
  migration que quebra no pg derruba todos os deploys.
- Variáveis relevantes: `SEED_ON_START` (roda seed em todo deploy se `true`),
  `RUN_MIGRATIONS_ON_START`. Banco via `DATABASE_URL` / `DB_SSLMODE=prefer`.

## Winvo como vitrine local (fase 1)

- **Servidor:** Nginx + PHP-FPM ([Dockerfile](Dockerfile), [backend/docker/](backend/docker/)); `ROLE=all|web|worker` separa web de fila/agendador (só um `worker`). Detalhes em [docs/infra/](docs/infra/).
- **Redis** só entra se `REDIS_URL` existir (cache, sessão, fila); sem ele tudo segue em arquivo/banco. Pooler de conexões: `DB_POOLER_URL`.
- **Busca por perto:** `GET /api/descobrir` ([DescobrirService](backend/app/Services/DescobrirService.php)): caixa no banco, distância em PHP, cache de 60 s por célula de ~1 km. Lojas ganham coordenadas por job (`GeocodificarEmpresa`, Nominatim, 1/s); lojas antigas: `php artisan empresas:geocodificar`. Mapa: Leaflet local + `MAPA_TILES_URL` (sem ela, em produção o mapa some e a lista continua).
- **Categorias:** 30 fixas (migration `marketplace_categorias_catalogo`); texto livre vira `categoria_id` por [CategoriaPorTexto](backend/app/Support/CategoriaPorTexto.php). O cadastro público grava por `DB::table()`, então chama `Empresa::aposCadastro()` à mão.
- **Plano** `winvo` (R$ 79); `taxa_entrega_centavos` fica reservada, sem cobrança. Vendedor: `users.codigo_indicacao`, `empresas.revenda_id`, comissão em `WINVO_COMISSAO_CENTAVOS` (0 = desligada), gerada na primeira fatura paga da loja.
- **Agenda:** `AgendamentoService` (reserva sem conflito, índice parcial único) e `.ics` por `IcsBuilder`; feed assinável `/api/agenda/{token}.ics`.
- **Campanhas:** `promocoes.inicio_em`/`fim_em` ficam em UTC (entrada em America/Sao_Paulo); registro só com `validade` vale até 23:59:59 de Brasília. `promocoes:enviar-agendadas` (a cada minuto, `envio_agendado_em` trava o reenvio) manda o push no início; `bonus:aniversario` roda às 10h e usa `BonusAniversarioService::sendToEligibleCustomers`, um aviso por cliente/loja/ano.
- **Cardápio e pedidos:** itens são `produtos` com `tipo` produto (serviço fica na agenda); pedido em `pedidos`/`pedido_itens` com preço do banco, status `recebido→preparando→pronto→entregue` (ou `cancelado`) em [PedidoService](backend/app/Services/PedidoService.php). Sem pagamento no app. Telas: `cardapio_loja`, `pedidos_loja`, `meus_pedidos`.
- **Demo completo:** `php artisan db:seed --class="Database\Seeders\PrimeClubeDemoSeeder"` cria 3 lojas por categoria (dados em `database/seeders/Dados/CatalogoDemo.php`, ilustrações em `App\Support\Ilustracoes`), 12 clientes, vendedor, pedidos e mensagens; tudo em contas `@demo.local`. Para entregar limpo: `php artisan demo:limpar --confirmar`. No Railway roda com `SEED_ON_START=true` e `DEMO_SEEDER_CLASS` (em segundo plano no start).
- **Arquivos enviados:** sem volume no Railway; com `UPLOADS_BUCKET` (+ `UPLOADS_ACCESS_KEY_ID`, `UPLOADS_SECRET_ACCESS_KEY`, `UPLOADS_ENDPOINT`, `UPLOADS_REGION`) o disco `public` vira o bucket e o app serve `/storage/...` por [ArquivoPublicoController](backend/app/Http/Controllers/ArquivoPublicoController.php) (bucket do Railway não é público). Sem a variável, segue em disco local (some a cada deploy).
- **Facebook:** login só de cliente por [FacebookLoginService](backend/app/Services/FacebookLoginService.php); liga com `FACEBOOK_CLIENT_ID`/`FACEBOOK_CLIENT_SECRET`; state e código presos ao cookie `fb_nav`; conta já existente com o mesmo e-mail não é vinculada.
- **Vários cartões:** a loja pode ter vários cartões ativos; `customerCardSnapshot` mantém os campos do cartão único e traz `cartoes` com todos. O atendente escolhe o cartão em `validar_resgate.html`.
- **Perto de você:** `GET /api/descobrir/promocoes` (5 km, máx. 10) reaproveita o `DescobrirService`; `empresas.latitude/longitude` vêm do endereço ou de "usar minha localização" (`PUT /api/empresa/perfil`); `empresas.cor_marca` (#RRGGBB) é a capa quando não há imagem.
- **LGPD:** aceite versionado em `consentimentos` (`ConsentimentoService::VERSAO_ATUAL`; mudar os textos = subir a versão). Dados do controlador vêm de `LEGAL_CONTROLADOR_NOME`, `LEGAL_CONTROLADOR_CNPJ`, `LEGAL_ENCARREGADO_EMAIL`.
- **App:** `public/sw-push.js` é o único service worker (push + cache offline; nunca guarda resposta com `Authorization`). Imagens de abertura do iOS em `public/img/splash/`.
- Teste de carga e massa de dados: [docs/infra/teste-de-carga.md](docs/infra/teste-de-carga.md).

## Convenções

- Mensagens de commit **nunca** levam linha de co-autoria (sem `Co-Authored-By` de IA).
- Frontend: textos em pt-BR **com acentuação correta**; marca segue o protótipo Prime Clube: **roxo #7022e8**, roxo profundo #3a0e8c, **laranja #ff6500** e o degradê `--degrade-app`; Fredoka nos títulos e Poppins nos textos; topo branco, menu do cliente com 5 ícones e abas do lojista no topo. Tudo em variáveis no fim do [tdt-ui.css](backend/public/css/tdt-ui.css) (bloco LAYOUT PRIME), a folha que todas
  as páginas carregam. Logo: `.winvo-marca` (variantes `--escuro` e `--branco`) e os SVG em [backend/public/img/](backend/public/img/): `winvo-claro/escuro/branco.svg` são o logo "prime club" do cliente (claro = laranja e roxo; escuro e branco = branco), `winvo-anel.svg` o ícone (símbolo branco no laranja) e `prime-tela-simbolo.svg` o símbolo roxo.
- Models com mutator boolean próprio (não duplicar): `Promocao` (ativo), `NotificacaoPush`
  (enviado), `BonusAdesaoResgate` (resgatado), `InscricaoEmpresa`.
