# CDN e pooler de conexões

## Cache nas bordas

- `/dist/` e `/css/`: um ano, imutável. Toda página referencia esses arquivos com `?v=`; ao mudar o conteúdo, suba o `?v=` (há teste que trava referência sem versão).
- `/img/`, `/js/`, `/icons/`, `/assets/`, `/fonts/`: 7 dias (o nome do arquivo não muda quando o conteúdo muda).
- `*.html`, `sw.js`, `sw-push.js`: `no-cache`, sempre revalidados.

### Cloudflare (precisa de domínio próprio)

Aponte o DNS do domínio para o serviço da Railway com o proxy ligado. Regras: respeitar o `Cache-Control` do servidor e **não** cachear `/api/*`.

## Pooler (PgBouncer)

1. Adicione um serviço PgBouncer na Railway (modo `transaction`) apontando para o Postgres.
2. No serviço web, defina `DB_POOLER_URL` com a URL do pooler. Ela tem prioridade sobre `DATABASE_URL`.
3. Migrations: rode o pre-deploy com `DB_POOLER_URL` vazia, direto no Postgres.

O app já usa `ATTR_EMULATE_PREPARES` e conexão não persistente, que o modo `transaction` exige.
