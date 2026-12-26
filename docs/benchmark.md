# Benchmark — base sintética 10×

**Medido em 26/12/2026** no ambiente local: PostgreSQL 16 em `127.0.0.1:55433`, base
`diretorio_bench` (clone descartável do `diretorio`, schema e índices da `main`), PHP 8.6.0 com
servidor embutido (`php -S`), um processo. Fecha o item **09** do `backlog-ideias.md` sem inventar
número: o gerador, o roteiro e as duas medições (HTTP e SQL) ficam no repositório.

## O que mede — e o que não mede

- **HTTP** (`scripts/benchmark.py`, stdlib): latência por rota, cliente **sequencial** (uma
  requisição de cada vez), 20 medições + 5 de aquecimento por rota, contra `/diretorio_bench` com
  18.020 contatos. Inclui o boot do Laravel a cada requisição, porque o servidor é de desenvolvimento.
- **SQL** (`db/medir-busca.sql`): a consulta canônica que `db/verificar-plano.sql` guarda
  (`busca_texto ILIKE '%' || norm_texto(:termo) || '%'`), 30 execuções por padrão, com o índice GIN
  `ix_contatos_busca_trgm` e sem ele. O `-v indice=0` derruba o índice **dentro de uma transação** e
  desfaz tudo no `ROLLBACK`; o banco não fica sem índice.
- **Não mede** produção (Render free), concorrência, throughput nem cache: é uma **régua** para
  comparar duas execuções na mesma máquina. `k6`/`locust` não estão instalados e ficariam fora do
  repositório; a stdlib basta para o p50/p95 que o item pedia.

## A base sintética

`db/gerar-base-sintetica.py --escala 10 --out seed_10x.json` (seed padrão 2718) emite o mesmo JSON
que o `db/carregar-seed.py` de sempre lê. A escala 1 reproduz o seed mascarado do v2 (69 comarcas +
Sede, 72 fóruns, 856 nós, 1.802 contatos, 11 úteis); a escala 10 dá **690 comarcas + Sede, 720
fóruns, 8.560 nós, 18.020 contatos e 110 telefones úteis**. A mesma semente gera o mesmo arquivo
(dois arquivos conferidos com `sha256sum`).

Nada é copiado do seed real: nomes de comarca são municípios do Espírito Santo (lista pública), o
resto é rótulo institucional inventado ("Fórum Cível", "Vara Cível 3", "Balcão de Protocolo") e
valores mascarados com `X` (`(27) 3XXX-XXXX`, `XXXX0000`, `contato00001@exemplo.jus.br`). Não há
nome de pessoa, telefone, e-mail ou endereço real. A carga foi feita em `diretorio_bench` com
`TRUNCATE … RESTART IDENTITY CASCADE` e o `carregar-seed.py` — o schema não mudou.

## Latência HTTP por rota (p50 / p95, ms)

Duas execuções completas do mesmo roteiro: **com** o índice GIN e **sem** ele (`DROP INDEX
ix_contatos_busca_trgm`, recriado ao fim). Todas as respostas HTTP 200.

| Rota | p50 com índice | p95 com índice | p50 sem índice | p95 sem índice |
| :--- | ---: | ---: | ---: | ---: |
| `/busca?q=vara` | 1.471,4 | 1.560,3 | 1.460,5 | 1.593,8 |
| `/busca?q=vara&pagina=2` | 1.439,0 | 1.580,9 | 1.503,8 | 1.628,1 |
| `/api/v1/busca?q=vara&limite=20` | 207,8 | 229,3 | 222,9 | 243,6 |
| `/api/v1/contatos?tipo=Telefone&pagina=2` | 135,0 | 146,2 | 131,1 | 197,0 |
| `/api/v1/contatos?tipo=Telefone&q=secretaria` | 278,9 | 396,9 | 281,0 | 311,9 |
| `/api/v1/locais/FOR0001/nos` | 98,8 | 107,4 | 100,6 | 104,7 |
| `/local/FOR0001` | 1.364,1 | 1.532,5 | 1.339,2 | 1.420,8 |
| `/comarca/MUN0001` | 1.393,7 | 1.554,0 | 1.351,9 | 1.456,0 |

## Consulta canônica trigram (p50 / p95, ms)

`db/medir-busca.sql` com `-v repeticoes=30`; as duas condições devolvem as mesmas contagens.

| Termo | Linhas | p50 com índice | p95 com índice | p50 sem índice | p95 sem índice |
| :--- | ---: | ---: | ---: | ---: | ---: |
| `secretaria` | 774 | 1,27 | 3,16 | 7,29 | 7,52 |
| `contadoria` | 540 | 0,85 | 1,69 | 7,29 | 9,20 |

`EXPLAIN (ANALYZE, BUFFERS, COSTS OFF)` confirma o plano: com o índice, **Bitmap Index Scan on
ix_contatos_busca_trgm** (≈ 0,8 ms, 17 buffers); sem ele, **Seq Scan on contatos** (≈ 13,7 ms,
412 buffers). É o ganho que o `verificar-plano.sql` defende — e que **nenhuma rota HTTP está usando
hoje** (achado 1).

## Achados

1. **O índice GIN não é exercitado pelas rotas.** Depois de `pg_stat_reset()` e das 8 rotas × 25
   requisições (medidas + aquecimento), `pg_stat_user_indexes.idx_scan` ficou em **0** para
   `ix_contatos_busca_trgm` e para `ix_contatos_busca_dig`. As colunas com/sem índice andam dentro
   da dispersão, como esperado. O `Buscar` calcula `word_similarity` sobre um texto derivado em CTE
   (não usa `ILIKE` na coluna indexada); `/api/v1/contatos?q=` também filtra sobre o texto derivado.
   O índice só aparece quando a consulta usa `busca_texto ILIKE …` — como faz o `medir-busca.sql`.
2. **O custo das telas de busca está no ranking, não no tamanho da página.** `/busca?q=vara` custa
   ~1,47 s; a página 2 custa o mesmo (~1,44 s com índice; ~1,50 s sem), então a paginação está
   implementada mas não é o gargalo. `/api/v1/busca` responde em ~210 ms. O gasto é o
   `word_similarity` linha a linha sobre 18.020 contatos + 8.560 nós + locais + comarcas — a
   consulta canônica indexada custa ~1,3 ms, três ordens de grandeza menos.
3. **`/local` e `/comarca` têm outro gargalo, também fora do índice.** O log do Postgres
   (`log_min_duration_statement = 40`) registrou, por requisição de `/local/FOR0001`, **uma única
   consulta lenta (~1,17 s)**: a agregação de contagens por local/comarca com
   `WITH RECURSIVE arvore`. As demais consultas somam menos de 40 ms. É a conta que domina o tempo
   das duas telas na base 10×.
4. **Paginação da API e filtros ficam bem abaixo das telas**: listagem paginada ~135 ms, filtro de
   texto ~279 ms, nós do local ~99 ms — todas abaixo de 300 ms no servidor de desenvolvimento.

Nenhuma otimização foi feita neste item: o benchmark só mede. Candidatos, em ordem de impacto
(para decisão separada, não viram issue sozinhos): (a) fazer a busca usar o índice que já existe
(`ILIKE` antes do `word_similarity`, ou `word_similarity` com LIMIT); (b) trocar a agregação de
contagens por local/comarca por uma consulta só ou cachear por request; (c) revisar o filtro
`q=` da listagem da API, que paga `word_similarity` sem índice.

## Reproduzir

```bash
# banco descartável: clone do local com o mesmo schema/índices (ou o teste do db/)
psql postgres -c "CREATE DATABASE diretorio_bench TEMPLATE diretorio"
psql diretorio_bench -c "TRUNCATE contatos, telefones_uteis, locais_geo, nos, locais, comarcas RESTART IDENTITY CASCADE"
python3 db/gerar-base-sintetica.py --escala 10 --out seed_10x.json
python3 db/carregar-seed.py seed_10x.json | psql -d diretorio_bench -v ON_ERROR_STOP=1 -q

# servidor embutido (rodar de apps/web/public)
cd apps/web/public && DB_DATABASE=diretorio_bench APP_URL=http://127.0.0.1:8011 \
  php -S 127.0.0.1:8011 -t . ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php

# noutro terminal
python3 scripts/benchmark.py --base http://127.0.0.1:8011 --repeticoes 20
psql -d diretorio_bench -v termo=secretaria -v repeticoes=30 -v indice=1 -f db/medir-busca.sql
psql -d diretorio_bench -v termo=contadoria -v repeticoes=30 -v indice=0 -f db/medir-busca.sql
```

O `benchmark.py` sai com erro se alguma rota responder fora de 200. O `medir-busca.sql` pode ser
apontado para qualquer base do schema (inclusive a produção de demonstração) porque não altera nada
fora da transação desfeita no `ROLLBACK`.
