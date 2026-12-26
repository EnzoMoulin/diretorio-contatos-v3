# `db/` — o banco lógico `db_diretorio`

Materializa as seções 4.4, 4.5, 5.2, 5.3, 5.6 e 6.3 de
`docs/fase-3-arquitetura-e-adrs.md` (Apêndice D), origem **histórica**: aquele documento descreve
o desenho de dois serviços, que o ADR-010 aposentou. Na v3 o banco é **único** e este DDL é o
baseline das migrations do Laravel (`docs/adr-010-backend-unico-em-laravel.md`). Identidade, permissão,
pedidos e auditoria administrativa **não estão aqui**: são tabelas do app, criadas por migrations do
Laravel no mesmo banco. `referencias_externas` e `idempotencia`, que existiam para o motor separado,
saíram do baseline em 25/11/2026.

## Arquivos

| Arquivo | Papel |
| :--- | :--- |
| `schema.sql` | DDL completo e idempotente: extensões, `norm_texto`/`so_digitos`, 9 tabelas (8 de dado + `historico_mensal`, o agregado do expurgo), índices, `CHECK`s, triggers. |
| `verificar-schema.sql` | 50 invariantes estruturais: o que cada `CHECK` deve recusar e aceitar (a idempotência e a reaplicação em banco antigo são provadas pelo `testar-schema.sh`, 52 PASS no total). |
| `carregar-seed.py` | Emite o SQL de carga do `seed_mascarado.json` do v2. Andaime de teste, não o ingestão oficial. |
| `geocodificar.py` | Resolve os 73 locais do seed para lat/lon (Nominatim por endereço, BrasilAPI pelo centro do município) e grava CSV **fora do git**, em `~/Emprego/Projetos/dados/locais-geo.csv`. Retomável: só consulta o que falta. |
| `carregar-geo.py` | Leva o CSV a `locais_geo`, idempotente em `local_id` (roda duas vezes, atualiza as mesmas linhas). |
| `verificar-carga.sql` | 21 invariantes sobre a base carregada (volumes, vínculos, profundidade, procedência, busca e endereço oficial da Sede). |
| `verificar-plano.sql` | 7 invariantes de **plano**: prova que o índice GIN serve a `busca_texto ILIKE norm_texto(...)`, que `lower(unaccent(valor))` não usa índice nenhum, que os três índices de expressão (`ix_comarcas_nome_trgm`, `ix_locais_busca_trgm`, `ix_nos_nome_trgm`) existem e são válidos, e que o `WITH trechos` do `Buscar` os usa. |
| `medir-limiar.sql` | Mede `similarity`/`word_similarity` no vocabulário real e mostra de onde sai o `similarity_threshold` do motor. Não é invariante: é medição, com tabela na tela. |
| `gerar-base-sintetica.py` | Gera o seed sintético determinístico em escala N (escala 1 = contagens do seed do v2; escala 10 = 18.020 contatos, 8.560 nós, 690 comarcas + Sede, 720 fóruns, 110 úteis). Nada é copiado do seed real: comarcas são municípios do ES, o resto é rótulo inventado e valor mascarado com `X`; a mesma semente gera o mesmo arquivo. |
| `medir-busca.sql` | Mede a consulta canônica trigram (a mesma de `verificar-plano.sql`) com e sem `ix_contatos_busca_trgm` — o `-v indice=0` derruba o índice dentro da transação e desfaz no `ROLLBACK`. Tabela p50/p95; ver `docs/benchmark.md`. |
| `testar-schema.sh` | Cria `<base>_teste`, aplica o DDL duas vezes, simula o banco anterior à conferência (sem `conferido_em`/`conferido_por`/`ix_contatos_conferencia`) e reaplica o DDL, roda tudo e apaga o banco. |
| `expurgar-historico.sql` | Retenção de 180 dias: agrega em `historico_mensal` e apaga as linhas cruas, na mesma transação. `-v dias=N` muda o prazo; rodar de novo não faz nada (medido: 150 → 0). |

## Rodar

```bash
db/testar-schema.sh                                                  # só estrutura
SEED_JSON=../diretorio-contatos-v2/seed_mascarado.json db/testar-schema.sh   # + 1.802 contatos
DATABASE_URL='postgresql://…' db/testar-schema.sh                    # contra o Neon
```

Conexão pelas variáveis padrão do `psql` (`PGHOST`, `PGPORT`, `PGUSER`, `PGPASSWORD`) ou
`DATABASE_URL`. O script **só** trabalha em banco com nome terminado em `_teste` — o alvo é sempre
`<DB_BASE>_teste` (padrão `diretorio_teste`), então produção nunca é atingida.

## Aplicar em produção (Neon)

No deploy, quem aplica é o Laravel: a migration `0001_01_01_000000_criar_baseline_do_diretorio.php`
executa este arquivo inteiro. Para aplicar à mão num banco vazio — teste, não produção —, use
`-1`, porque o arquivo não abre nem fecha transação:

```bash
psql "$DATABASE_URL" -1 -v ON_ERROR_STOP=1 -f db/schema.sql
```

`-1` (`--single-transaction`) é obrigatório: o arquivo é o corpo da migration e a transação pertence a
quem aplica. Sem ele, uma falha no meio deixaria metade do DDL aplicado; dentro do migrator, um
`COMMIT` no arquivo encerraria a transação do Laravel e o rollback falharia com "There is no active
transaction".

O papel precisa ser dono do banco (para `CREATE EXTENSION`). Papéis e `GRANT`s estão comentados na
seção 9 do `schema.sql` e não são executados por ele.

## Carga do seed (banco vazio, depois das migrations)

```bash
python3 db/carregar-seed.py ../diretorio-contatos-v2/seed_mascarado.json > /tmp/seed-v3.sql
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -f /tmp/seed-v3.sql
```

O SQL emitido abre e fecha a própria transação e **não trunca**: rodar duas vezes no mesmo banco
falha por chave duplicada. O destino é banco vazio — teste ou Neon recém-criado. É andaime de
teste, não a ingestão oficial.

Na Sede (`MUN0000`), o loader grava o endereço oficial do Palácio da Justiça — Rua Desembargador
Homero Mafra, 60 - Enseada do Suá, Vitória/ES, CEP 29050-906 — e não o placeholder `Av. Exemplo,
1000` do seed congelado da v2, igual ao `DiretorioSeeder`; `verificar-carga.sql` confere esse par.

## Coordenadas dos locais (ideia 01, #5)

`locais_geo` guarda uma coordenada por local, com `precisao`, `fonte` e `obtido_em`. É dado
derivado: o CSV **não** entra no git.

```bash
python3 db/geocodificar.py            # consulta e grava ~/Emprego/Projetos/dados/locais-geo.csv
python3 db/carregar-geo.py | psql "$DATABASE_URL" -v ON_ERROR_STOP=1
```

Medido em 18/12/2026: **73 de 73** locais com coordenada, os 73 em nível de endereço (72 fóruns e a
Sede; a Sede sai do endereço oficial do Palácio da Justiça, não do placeholder do seed, e o CSV tem
73 linhas). Nenhum local sem coordenada. A tela trata ausência: comarca sem coordenada vai para o
fim da lista e aparece com traço.

A carga do seed **trunca `locais` em cascata** e leva `locais_geo` junto: depois de recarregar o
seed, rode `db/carregar-geo.py` de novo. O `geocodificar.py` é retomável e não gasta consulta com
o que já está no CSV.

## Regras que não são `CHECK`

O `CHECK` não enxerga outra linha; estas ficam na aplicação (e o `verificar-carga.sql` as mede):

- `nos.local_id` = `local_id` do pai; `contatos.local_id` = `local_id` do nó;
- profundidade ≤ 2 abaixo do local;
- deduplicação de contato — **não** existe `UNIQUE (local, nó, tipo, valor)` porque o mascaramento
  da base pública colapsa 1.510 valores em repetições falsas;
- vigência ("reconfirmar este contato") a partir de `fonte` + `vigente_desde`;
- `historico.entidade` só aceita entidade do **dado** (`contato`, `no`, `local`, `comarca`, `util`):
  `usuario`, `acesso` e `pedido` são tabelas do app e a auditoria delas não expira junto;
- expurgo do `historico` aos 180 dias (script manual; sem produção, roda-se à mão).

## Vocabulário: local, não órgão

A tabela âncora chama-se **`locais`** porque **fórum não é órgão**: o fórum é o prédio onde as varas
estão instaladas, o órgão é a Sede. Os dois ocupam o mesmo nível, então `locais.tipo` distingue
`FORUM` (sempre com comarca) de `SEDE` (nunca com comarca). Se aparecer `orgao` em algum lugar do
projeto, é texto antigo.

## O que a medição de limiar mostrou

`medir-limiar.sql` roda contra a base carregada. Resultado no seed (1.802 contatos, 467 palavras no
vocabulário de nomes):

| consulta | vizinho mais próximo entre **nomes inteiros** | entre **palavras** | `similarity` |
| :--- | :--- | :--- | ---: |
| `vitora` | `diretora` (errado) | `vitoria` | 0,500 |
| `cartoro` | `cartorio` | `cartorio` | 0,545 |
| `ciminal` | — | `criminal` | 0,545 |
| `unificad` | `2ª secretaria unificada` | `unificada` | 0,727 |

Conclusão que virou regra de projeto: **a sugestão de erro de digitação compara palavra, não nome
completo** — nome longo dilui o trigrama e `vitora` cai em `diretora`. Com o vocabulário reduzido a
palavras, o limiar **0,45** (o padrão do PostgreSQL) resolve os cinco casos de teste com 1 candidato
cada; não é preciso inventar número. A busca principal não usa limiar nenhum: é `ILIKE` sobre
`busca_texto`, filtrando por substring.

## Expurgo do histórico

`historico` guarda o retrato do dado (chave lógica + `antes`/`depois` em JSONB); não pode ser arquivo
permanente de dado pessoal. Passados 180 dias, o script agrega em `historico_mensal` (mês, ação,
entidade, quantidade — sem nome, telefone, e-mail, chave ou autor) e apaga a linha crua, tudo na mesma
transação:

```bash
psql "$DATABASE_URL" -v ON_ERROR_STOP=1 -v dias=180 -f db/expurgar-historico.sql
```

Medido: 150 linhas velhas → 2 agregados, 5 linhas recentes intactas; segunda execução apaga 0. Sem
produção ainda, rode à mão depois de carga grande; com o motor no ar, cron diário às 03:00.

## Pegadinhas já pagas

- `lower(public.unaccent(x))` **não** entra em coluna gerada: `unaccent` é `STABLE`. Use
  `norm_texto(x)` — é `IMMUTABLE` e é a mesma função no índice e na consulta.
- A base publicada é mascarada (`(27) 3134-XXXX`, `XXXX` no ramal): o `CHECK` de telefone aceita as
  duas formas, senão o repositório público não carrega no próprio schema.
- `now()` é o início da transação: `atualizado_em` não muda dentro da mesma transação. Teste de
  trigger precisa desligar/ligar o trigger, não `pg_sleep`.
- `GENERATED ALWAYS AS IDENTITY` recusa `id` explícito: para testar ciclo, insira e faça `UPDATE`.
