# Teste de carga

Meta do produto: 10 a 15 mil acessos simultâneos, com 95% das respostas abaixo de 500 ms e menos de 1% de erros; busca "perto de mim" abaixo de 300 ms com 70 mil lojas e cache frio.

## Massa de dados local

```bash
cd backend
# use um banco SEPARADO do de desenvolvimento (o comando recusa produção e homologação)
DB_DATABASE=/caminho/carga.sqlite php artisan migrate --force
DB_DATABASE=/caminho/carga.sqlite php artisan app:seed-carga --empresas=70000
DB_DATABASE=/caminho/carga.sqlite php artisan app:seed-carga --limpar
```

As lojas de teste usam CNPJ começando em `99.` e um dono `carga@seed.local`; a opção `--limpar` remove só isso.

## Medição da busca (SQLite local, 70.000 lojas, cache frio)

| Consulta | Mediana | Pior de 12 |
|---|---|---|
| raio 5 km | 191 ms | 285 ms |
| raio 10 km | 190 ms | 211 ms |
| busca por texto | 133 ms | 270 ms |
| com promoção, raio 25 km | 222 ms | 291 ms |

Dentro da meta de 300 ms, com pouca folga no pior caso. Em produção (PostgreSQL com o índice `idx_empresas_lat_lng`) ainda não foi medido, e quase toda resposta real sai do cache de 60 segundos por célula de ~1 km.

## k6 (carga HTTP)

O k6 não está instalado nesta máquina. Para rodar de outra máquina:

```bash
k6 run -e BASE_URL=https://winvo.up.railway.app -e VUS=15000 backend/scripts/carga/descobrir.js
```

Antes de apontar para produção: combinar o horário (a carga gera custo e pode derrubar a demonstração), ter o app com Nginx + PHP-FPM, Redis e réplicas no ar, e começar com `-e VUS=500` para ver o comportamento.
