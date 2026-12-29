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
   (não usa `ILIKE` na coluna indexada); `/api/v1/contatos?q=` também filtrava sobre o texto
   derivado — a Otimização (c), abaixo, resolveu isso. O índice só aparece quando a consulta usa
   `busca_texto ILIKE …` — como faz o `medir-busca.sql`.
2. **O custo das telas de busca não está no ranking nem no tamanho da página.** `/busca?q=vara`
   custa ~1,47 s; a página 2 custa o mesmo (~1,44 s com índice; ~1,50 s sem), então a paginação está
   implementada mas não é o gargalo. `/api/v1/busca` responde em ~210 ms. O log do Postgres
   (`log_min_duration_statement = 40`) mostra que a tela gasta **duas** consultas: o `WITH trechos`
   do `Buscar` (~105 ms — o `word_similarity` linha a linha sobre 18.020 contatos + 8.560 nós +
   locais + comarcas) e a agregação `WITH RECURSIVE arvore` do `ListarComarcas` (~1,17 s), a mesma
   de `/`, `/local` e `/comarca`. O ranking é ~7% do tempo da tela; a consulta canônica indexada
   custa ~1,3 ms.
3. **O gargalo das telas com lista de comarcas é a agregação recursiva, fora do índice.** O log do
   Postgres registrou, por requisição de `/local/FOR0001`, **uma única consulta lenta (~1,17 s)**:
   a agregação de contagens por local/comarca com `WITH RECURSIVE arvore`. As demais consultas
   somam menos de 40 ms. É a conta que domina o tempo de `/`, `/busca`, `/local` e `/comarca` na
   base 10× (resolvida na *Otimização (b)*, abaixo).
4. **Paginação da API e filtros ficam bem abaixo das telas**: listagem paginada ~135 ms, filtro de
   texto ~279 ms, nós do local ~99 ms — todas abaixo de 300 ms no servidor de desenvolvimento
   (medidos antes da Otimização (c): hoje a listagem fica em ~114 ms com ou sem `q=secretaria`).

Nenhuma otimização foi feita neste item: o benchmark só mede. Candidatos, em ordem de impacto
(para decisão separada, não viram issue sozinhos): (a) fazer a busca usar o índice que já existe
— **feito em 26/12/2026, ver a seção seguinte**; (b) trocar a agregação de contagens por
local/comarca por uma consulta só ou cachear por request — **feito em 26/12/2026, ver a seção
seguinte**; (c) revisar o filtro `q=` da listagem da API, que parecia pagar `word_similarity` sem
index — **feito em 26/12/2026, ver a seção seguinte**: a listagem não chamava `word_similarity`;
normalizava o texto derivado linha a linha, três vezes por requisição; (d) criar índices de
expressão nos braços `nos`, `locais` e `comarcas`, que ainda varrem a tabela inteira — **feito em
26/12/2026, ver a última seção: fecha o benchmark**.

## Otimização (a) — a busca passa a usar o índice GIN (26/12/2026)

`Buscar::consultar` trocou a subconsulta `NOT EXISTS (… word_similarity(z.termo, alvo) >= 0.45 …)`
por uma condição por palavra no `WHERE` — `(alvo %> ? OR alvo LIKE ?)` — dentro de uma transação
com `SET LOCAL pg_trgm.word_similarity_threshold = 0.45`. O `%>` é a mesma comparação de
`word_similarity` (o limiar do operador é o GUC, por isso o `SET LOCAL`, que não vaza para a
conexão do pool) e é o operador que o `gin_trgm_ops` indexa; com a condição no `WHERE`, o
planejador a empurra para cada braço do `UNION ALL` e usa `ix_contatos_busca_trgm` no braço de
`contatos`. O `LIKE` mantém o trecho literal que a comparação antiga também aceitava. Semântica
conferida por contagem (`secretaria` 804, `vara` 2.246, `contadoria` 3.374 linhas, iguais às da
consulta antiga) e pela suíte (347 testes / 2.695 asserções na época).

Medido na mesma base 10× e no mesmo servidor embutido:

| O que | Antes | Depois |
| :--- | ---: | ---: |
| `WITH trechos` no log do Postgres | 101–110 ms | 69–81 ms |
| `idx_scan` de `ix_contatos_busca_trgm` após `pg_stat_reset()` + 15 requisições | 0 | 30 |

No HTTP o servidor embutido tem ruído de ±100 ms: `/api/v1/busca?q=secretaria` ficou entre 160 e
300 ms nas duas pontas e `/busca?q=secretaria` em ~1,5–1,6 s antes e depois, porque o
`WITH RECURSIVE arvore` (~1,17 s) não foi tocado aqui — é o candidato (b). Os braços `nos`,
`locais` e `comarcas` continuam sem índice (só `contatos` e `telefones_uteis` têm GIN de
trigrama): num teste exploratório na base descartável, três índices de expressão
(`nos(norm_texto(nome))`, `locais(norm_texto(nome || ' ' || coalesce(endereco,'') || ' ' ||
coalesce(cep,'')))`, `comarcas(norm_texto(nome))`, todos `gin_trgm_ops`) levaram o `WITH trechos`
a ~48 ms e `/api/v1/busca` a ~118 ms; ficaram fora por mudarem schema e contagem de DDL. **Foram
implementados na Otimização (d), abaixo, em 26/12/2026.**

## Otimização (b) — a agregação por comarca deixa de ser correlacionada (26/12/2026)

`ListarComarcas::comarcas` trocou as duas subconsultas correlacionadas de `por_local` (uma por
local — 721 na base 10× — e, dentro da de contatos, o `IN (SELECT a.id FROM arvore a WHERE
a.local_id = l.id)`, que relia a árvore inteira de 8.560 nós uma vez por local) por duas
agregações únicas: `unidades_por_local` (uma passada em `nos`) e `contatos_por_local` (o
`array_agg(id)` por local dos nós ativos e `count(*) FILTER (WHERE no_id IS NULL OR no_id =
ANY(ids))`). O `WITH RECURSIVE arvore` continua igual, e o resultado foi conferido linha a linha:
690 comarcas idênticas às da consulta antiga. `estruturaCentral` não mudou — com um local só, a
consulta da Sede custa ~13 ms.

Medido na base 10× e no mesmo servidor embutido (p50 de 5 requisições, todas 200):

| Rota | Antes | Depois |
| :--- | ---: | ---: |
| `/` | ~1,44 s | ~0,27 s |
| `/busca?q=secretaria` | ~1,5–1,6 s | ~0,32 s |
| `/local/FOR0001` | ~1,36 s | ~0,21 s |
| `/comarca/MUN0001` | ~1,39 s | ~0,25 s |

A consulta sozinha caiu de 1,17–1,23 s para 55–65 ms no tempo de parede do `psql` (que inclui o
boot do cliente) — e deixou de aparecer no log de 40 ms. O `EXPLAIN ANALYZE` dela marca 1,35 s →
0,31 s, mas o `ANALYZE` instrumenta nó a nó e infla planos com CTE recursiva; a régua adotada é o
tempo de parede. Depois desta rodada, `/`, `/local` e `/comarca` não têm nenhuma consulta acima de
40 ms; só o `WITH trechos` da busca (~75–80 ms, Otimização (a)) ainda aparece no log.

## Otimização (c) — o filtro `q=` da listagem normaliza por nome, não por linha (26/12/2026)

A premissa do candidato não se confirmou: `ListarContatos` não chamava `word_similarity`. O filtro
`q=` montava `alvo = norm_texto(descricao || valor || nome do nó || nome do pai || nome do local ||
nome da comarca)` para cada uma das 18.020 linhas, comparava por `LIKE '%termo%'` e rodava esse
recorte **três vezes por requisição** — contagem, totais por canal e página eram três consultas
independentes.

A consulta agora é uma só, e o texto é resolvido uma vez por nome:

- CTE `MATERIALIZED` com os nomes distintos de `nos`, `locais` e `comarcas` (910 na base 10×),
  `norm_texto` aplicado a esses 910 em vez de a 18.020 × 6 colunas; cada palavra do `q` vira o
  conjunto de ids de local e de nó que casam pelo próprio nome ou pelo nome do pai/comarca
  (`locais_casam`, `nos_casam`);
- no contato o `WHERE` testa só `busca_texto LIKE ?` / `busca_digitos LIKE ?` e a pertinência a
  esses conjuntos (`ct.local_id IN (…)`, `ct.no_id IN (…)`). `q` continua sendo filtro de texto,
  não busca: semelhança e ranking seguem em `GET /api/v1/busca`;
- `total`, `totais` e `itens` saem na mesma consulta, e o recorte intermediário (`filtrados`)
  carrega só id, tipo, chave e colunas de ordem — comarca, local, nó e setor só são juntados para as
  50 linhas da página. Sem `q` o CTE é `NOT MATERIALIZED` e o planejador refaz os planos separados
  com os mesmos filtros de escopo.

O comportamento foi conferido contra o JSON de antes em 20 URLs (filtros `tipo`, `comarca`, `local`,
`no`, `q`, página 2, `por_pagina=200&pagina=3`, `q` vazio, termo sem resultado): idêntico campo a
campo. `ContatosTest` ganhou 1 caso (comarca, local, nó e o pai do nó, duas palavras em AND) e a
suíte fecha em **348 testes / 2.703 asserções**.

Medido na base 10× com `tipo=Telefone&pagina=2` (tempo de banco pelo log de consultas do Laravel,
mediana de 9 execuções; resultados idênticos antes e depois):

| Recorte | Antes (3 consultas) | Depois (1 consulta) |
| :--- | ---: | ---: |
| sem `q` | 34,7 ms | 16,6 ms |
| `q=secretaria` | 176,7 ms | 19,4 ms |
| `q=vitoria` | 173,7 ms | 16,8 ms |
| `q=vara civel` | 244,6 ms | 45,1 ms |

No HTTP (servidor embutido, 20 repetições do `benchmark.py`): `/api/v1/contatos?tipo=Telefone&
q=secretaria` caiu de 307,4 para 113,7 ms de p50, e a listagem sem `q` de 132,6 para 113,7 ms — o
filtro de texto deixou de acrescentar tempo de banco visível. `q=vitoria` fica em ~16 ms de banco
e `q=vara` em ~39 ms (a mediana de 40 repetições no HTTP é ~144 ms de p50 contra ~113 ms sem `q`):
`vara` casa 4 nomes e, por subárvore, 7.930 dos 8.560 nós, então é o pior caso natural de termo
comum. O p95 do servidor embutido oscila (250–280 ms no `q=secretaria` por picos isolados); a régua
aqui é o p50 e o tempo de banco.

## Otimização (d) — índices de expressão em `comarcas`, `locais` e `nos` (26/12/2026)

O `WITH trechos` do `Buscar` casa cada braço de nome por uma expressão: `norm_texto(nome)` em
`comarcas`, `norm_texto(nome || ' ' || coalesce(endereco, '') || ' ' || coalesce(cep, ''))` em
`locais` e `norm_texto(nome)` em `nos`. Um índice de expressão só serve à consulta se repetir a
expressão **inteira**, caractere por caractere; o `db/schema.sql` passou a criar os três índices
GIN trigram correspondentes (todos `gin_trgm_ops`; na base 10× ocupam 72 kB, 208 kB e 296 kB):

| Índice | Tabela e expressão |
| :--- | :--- |
| `ix_comarcas_nome_trgm` | `comarcas (norm_texto(nome))` |
| `ix_locais_busca_trgm` | `locais (norm_texto(nome \|\| ' ' \|\| coalesce(endereco, '') \|\| ' ' \|\| coalesce(cep, '')))` |
| `ix_nos_nome_trgm` | `nos (norm_texto(nome))` |

Para o banco que já existia, a migration
`0001_01_01_000006_aplicar_indices_de_expressao.php` reaplica o baseline (o `up()` é o
`db/schema.sql` inteiro, idempotente; o `down()` derruba só os três). O `db/verificar-plano.sql`
subiu de 5 para 7 invariantes: os três existem, são GIN trigram e válidos; e o `WITH trechos` na
forma do `Buscar` os usa. Na base 1× (69 comarcas, 73 locais, 856 nós) os índices parciais
existentes (`comarcas_nome_key`, `ix_locais_comarca`, `ux_nos_nome_irmao`) cobrem o
`arquivado_em IS NULL` e o planejador prefere o índice menor ao GIN (medição de então: os cinco
índices viraram totais em 29/12/2026, quando o arquivamento saiu do banco); por isso o invariante desliga
`seqscan`, `indexscan` e `indexonlyscan` e testa a condição sem esse filtro — é a mesma expressão
indexada que o `Buscar` usa. Na base 10× o `WITH trechos` inteiro escolhe os três GIN sozinho
(`Bitmap Index Scan`, dois por braço: `%>` e `LIKE`).

Medido na mesma base 10× e no mesmo servidor embutido, com `log_min_duration_statement = 1` durante
as 42 requisições da medição HTTP (21 por termo: 6 de aquecimento + 15 amostras) para ler a duração
do `WITH trechos` no log:

| O que | Antes (sem os três) | Depois (com os três) |
| :--- | ---: | ---: |
| `WITH trechos`, `q=secretaria` — p50 no log (mín–máx, n=21) | 77,5 ms (73,3–85,0) | 17,8 ms (16,8–20,0) |
| `WITH trechos`, `q=vara` — p50 no log (mín–máx, n=21) | 71,8 ms (69,7–89,3) | 26,6 ms (25,5–29,8) |
| `GET /api/v1/busca?q=secretaria&limite=20` — HTTP p50 (p95, n=15) | 190,9 ms (213,7) | 124,9 ms (203,0) |
| `GET /api/v1/busca?q=vara&limite=20` — HTTP p50 (p95, n=15) | 191,7 ms (225,8) | 146,5 ms (170,3) |
| `idx_scan` dos três após `pg_stat_reset()` + 42 requisições | — (não existiam) | 84 em cada (2 por requisição: `%>` e `LIKE`; `ix_contatos_busca_trgm` também 84) |

A página de `secretaria` é idêntica byte a byte antes e depois (sha256 `9fe4c8d398edace8…`, 4.616
bytes: 20 contatos com pontuação 1 e rótulos distintos). A de `vara` mantém o total (2.246) e a
composição — 20 nós "Vara Criminal 2" com pontuação 1 —, mas 18 das 20 chaves mudam: há 720 nós
homônimos empatados em pontuação e rótulo, e o `ORDER BY pontuacao DESC, rotulo` do `Buscar`
(também o `usort` por `[pontuacao, rotulo]`) não desempata por `chave`; a escolha entre os empatados
segue o plano (três requisições seguidas no mesmo plano devolveram o mesmo SHA-256). É um empate que
já existia antes dos índices, não uma mudança de resultado; desempatar por `chave` fica como ajuste
de ordenação, se for desejado.

Com isso os quatro candidatos estão entregues e o benchmark fecha. O piso de ~113 ms do servidor
embutido é o boot do Laravel por requisição (a listagem sem `q` custa ~16 ms de banco), não a
consulta; e o `/busca?q=` deixou de ser candidato na Otimização (b) (~0,21–0,32 s nas rotas com
mapa, na época).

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

# (d) índices de expressão: aplicar o baseline (idempotente) e conferir uso/validade
psql -d diretorio_bench -1 -v ON_ERROR_STOP=1 -f db/schema.sql
psql -d diretorio_bench -v ON_ERROR_STOP=1 -f db/verificar-plano.sql | grep -E "PASS|FALHOU"
```

O `benchmark.py` sai com erro se alguma rota responder fora de 200. O `medir-busca.sql` pode ser
apontado para qualquer base do schema (inclusive a produção de demonstração) porque não altera nada
fora da transação desfeita no `ROLLBACK`.
