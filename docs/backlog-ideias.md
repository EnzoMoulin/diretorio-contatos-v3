# Backlog de ideias — diretório de contatos

Registro de 12/11/2026; itens 15–18 acrescentados em 16/11/2026, vindos da revisão externa do
wireframe; item 19 acrescentado em 28/11/2026 (produto open-source, pós-v3). Cada ideia tem **fase**,
**gatilho** (quando ela pode começar) e **veredito**
(fazer / condicional / não fazer). Nada aqui é compromisso: só vira trabalho por decisão do Enzo.

Regra de leitura: uma ideia só entra na fila quando o gatilho aconteceu. Ideia com gatilho futuro não
autoriza código agora.

> **Status (25/11/2026; redação alinhada em 28/11/2026): o marco v4 está aposentado**
> (`adr-010-backend-unico-em-laravel.md`). Os itens
> marcados **v4** ficam congelados: não são fila, não têm gatilho próximo e o veredito deles não
> vale como autorização. O que está marcado v3 segue a fila do `plano-v3.md`.

> **Conferência de 22/12/2026:** 06, 08 e 12 já estavam entregues e apareciam como "fazer" no quadro;
> foram fechados junto com 10 e 16, entregues nesta data. 06 e 12 são de 25/11/2026 (#42), 08 é de
> 11/12/2026 (#75) e 10 e 16 são de 22/12/2026 (#168 e #167). Na mesma data, à noite, o **11** fechou
> com a #178 (observabilidade barata: `/healthz`, tabela `eventos`, resumo diário e log em JSON).
> 07 e 15 seguem abertos. Também em 22/12/2026, fora do quadro: o "x" de limpar busca/CEP (#170) e as
> sugestões ao vivo na barra do topo e na gaveta (#171), melhorias da busca global já entregues. Em
> 22/12/2026 entrou o #173 (busca por endereço/bairro/CEP, sugestões diversificadas entre grupos,
> realce do termo e buscas recentes no navegador). Em 23/12/2026 o **07** fechou com o **modo
> balcão** (`/balcao`); **15** segue aberto.

> **Fechamento de 26/12/2026:** o **09** saiu de "condicional" (gatilho da paginação cumprido em
> 22/12/2026) e está feito — `docs/benchmark.md`, com gerador, roteiro e números medidos. No mesmo
> dia, à noite, o **15** fechou: o gatilho estava cumprido (o seed exportado já traz `fonte` e
> `vigente_desde` em 329 contatos, D-3, e o selo por contato está no ar desde o F-2) e a idade do
> dado virou a linha de 11 px abaixo dos números — na unidade, no local e na ficha impressa. Com
> isso não resta item com veredito **fazer** da v3 no quadro; seguem condicionais 02, 05, 13, 17 e
> 21; 03 e 19 estão fora da v3 (v4 congelada / pós-v3).

> **Registro de 30/12/2026 (a pedido do Enzo):** com o v3.0 concluído (25/12) e o repositório sem
> issue nem PR aberto — suíte 403 testes / 2.940 asserções, CI verde, Render no ar no commit da
> `main` —, ficam anotados o estado e o menu de próximos passos: **para agora**, o kit do LinkedIn
> (blocos 1 e 4 aguardando OK desde 22/12, sem código) e o item 2 da fila (v1.1 do "Será que é
> golpe?"); no v3 seguem condicionais a 02 ("Saúde da base", trava no ADR-008), a 05 (atestado em
> PDF com QR, depois da 02), a 17 ("Consultados hoje", depende de favoritos com conta) e a 21 (aba
> Configurações, gatilho de uso real); **para depois**, o item 19 (diretório open-source, uma
> instância por organização, com o atalho do pacote Composer de busca PT-BR), as lacunas de
> qualidade registradas no `PROJETOS-FUTUROS.md` do workspace (carga concorrente, mutação,
> `celular.mjs` no CI, iPhone físico), o PR em projeto de terceiro (degrau: 2–3 reviews) e o
> estudo medido. Entra também a ideia **22 — aba de notificações** (condicional, escopo a definir).
> Nada disso é autorização de código.

## Quadro

| # | Ideia | Fase | Gatilho | Veredito |
| :-- | :--- | :--- | :--- | :--- |
| 01 | Mapa geocodificado (CEP → lat/lon) | v3, busca pública | migrations + seed carregados | feita em 11/12/2026 (#5) |
| 02 | Índice de confiança + tela "Saúde da base" | v3, painel | ADR-008 em aberto (procedência no mínimo da v3) | condicional |
| 03 | Ingestão com quarentena e diff por chave | v4 | v4 ter começado, com "motivo medido" | **fazer** (é o motivo da v4) |
| 04 | Sinônimos e intenção na busca | v3, busca pública | busca `ILIKE` + `word_similarity` já em pé | feita em 25/11/2026 |
| 05 | Atestado de vigência em PDF com QR | v3, depois do deploy | ideia 02 entregue | condicional |
| 06 | Paridade de contrato v2 × v3 | v3, CI | rotas de leitura da v3 respondendo | feita em 25/11/2026 (#42) — `docs/paridade-contrato-v2.md` e comparador no CI |
| 07 | "Modo balcão": busca em menos de 5 s | v3, busca pública | mesma etapa da ideia 01 | feita em 23/12/2026 — `/balcao` |
| 08 | URL estável por chave + breadcrumb compartilhável | v3, busca pública | rotas públicas definidas | feita em 11/12/2026 (#75) — `/comarca`, `/local` e `/contato` por chave + trilha |
| 09 | Benchmark publicado com base sintética 10× | v3/v4 | paginação implementada | feita em 26/12/2026 (#197) — `docs/benchmark.md` (gerador, p50/p95 por rota com/sem índice e a consulta canônica) |
| 10 | Paleta de comandos (Ctrl+K) | v3, polimento | busca pública fechada | feita em 22/12/2026 (#168) |
| 11 | Observabilidade barata (`/healthz`, eventos, log) | v3, deploy | primeiro deploy no ar | feita em 22/12/2026 (#178) |
| 12 | Acessibilidade como gate de CI | v3, CI | CI da v3 existir | feita em 25/11/2026 (#42) — `docs/acessibilidade.md` e `tests/acessibilidade` no CI |
| 13 | Contrato de API documentado (OpenAPI + coleção) | v4 | v4 com rotas | condicional |
| 15 | Idade do dado na unidade (“mais recente: ofício de março/2024 · há 2 anos”) | v3, painel | export do seed (D-3) e selo no contato (F-2) | feita em 26/12/2026 — linha de 11 px abaixo dos números e na ficha |
| 16 | Copiar a unidade como texto (nome, endereço, canais) | v3, painel | tela de unidade fechada | feita em 22/12/2026 (#167) |
| 17 | “Consultados hoje” em Favoritos | v3, polimento | favoritos híbridos com conta | condicional |
| 18 | Imprimir fórum e comarca, além da unidade | v3, impressão | ficha da unidade fechada | feita em 21/12/2026 (ficha do fórum = ficha do local; folha da comarca nas de 2+ fóruns, ver README) |
| 19 | Produto open-source: uma instância por organização | pós-v3 | v3 no ar e fila de candidaturas em dia | **fazer**, pós-v3 |
| 20 | "Perto de mim" por fórum: cinco fóruns, pinos numerados, espelho lista ↔ mapa | v3, mapa | mapa por CEP entregue (ideia 01, 11/12/2026) | **feito** em 14/12/2026 (fatia registrada no README) |
| 21 | Aba Configurações: preferências locais, dados do navegador e "sobre" | v3, polimento | v3 no ar e uso real que mostre quais preferências valem | condicional (anotada em 17/12/2026, pedido do Enzo) |
| 22 | Aba de notificações | v3, a definir | escopo definido pelo Enzo | condicional (anotada em 30/12/2026, pedido do Enzo) |

## Detalhe das ideias novas (12/11/2026)

### 01 — Mapa geocodificado por CEP

**O que:** lat/lon dos 73 locais (72 fóruns + Sede) obtidas uma única vez a partir do `cep` e do
`end` já presentes no seed, guardadas em `locais_geo` (lat, lon, precisão, fonte, data). O mapa da
direção A passa a ordenar por distância e agrupar por comarca.

**Por que:** a Direção A é "mapa protagonista"; sem coordenada o mapa é decoração. É a ideia de maior
retorno visual por hora no projeto, e a base já tem o que ela precisa (endereço e CEP em comarcas,
fóruns e nós).

**Como:** script versionado (`db/geocodificar.py` ou `scripts/`) que lê o seed, consulta
Nominatim/BrasilAPI com 1 req/s, e grava CSV **fora do git** (regra do workspace: dado derivado não
versiona). A tabela recebe a carga por script idempotente na chave lógica. Front: Leaflet + tiles
OSM, sem chave de API e sem plano pago.

**Cuidado:** coordenada é dado derivado de endereço público de prédio público — publicável, mas a
fonte e a data entram na tabela, porque geocodificação de CEP erra. Precisão de CEP é aproximada:
rotular como "aproximado" quando o resultado vier do centroide do CEP.

**Entregue em 11/12/2026 (#5, PR #90).** O que a execução mudou em relação ao plano acima:

- O mapa continuou **vetorial** (malha do IBGE, sem tiles e sem chave de API): o Leaflet entrou como
  motor de desenho do SVG, não como mapa de tiles, e o ponto do CEP é mais uma camada nele.
- A BrasilAPI devolve **centro do município**, não centroide do CEP (medido: três CEPs de Vitória →
  mesmo ponto). A tabela ganhou `precisao` com quatro valores (`endereco`, `cep`, `municipio`,
  `manual`) e a tela diz "a partir do centro de <cidade>", em vez de prometer distância de rua.
- Geocodificação real: **73 de 73** locais, todos em nível de endereço (17/12/2026; 72 fóruns e a
  Sede) — `FOR0068` (Águia Branca) reancorado pela rua em `photon/rua` e `FOR0002` (Vitória) na
  Avenida Fernando Ferrari, 1000; a cascata Photon/Nominatim por endereço (antes do nome), rua sem
  número e rua simples, validando dentro do polígono do município. Disco de comarca no centroide
  de área do maior anel, com ponto interior quando o centroide cai fora (Iúna); Nova Venécia
  passou a nascer dentro do município — a geocodificação por endereço, validada dentro do
  município, substituiu os 49 pontos de centro de município do BrasilAPI. Ver `docs/medicao-do-mapa.md`.
- A ordem por distância é **em linha reta** (haversine), não rota; a nota do painel diz isso.

### 02 — Índice de confiança do contato + "Saúde da base"

**O que:** selo por contato derivado de `fonte` + `vigente_desde` + última reconfirmação ("confirmado
há 12 dias", "nunca reconfirmado desde 08/2026"), e uma tela com views SQL baratas: telefone repetido
em N contatos, nó sem contato, comarca sem fórum, `provisório` há mais de 180 dias, contato em nó
inativo.

**Por que:** a procedência já está modelada e testada (9 casos no v2). Falta a leitura: hoje o dado
existe e ninguém vê. É a tela que faz alguém de secretaria dizer "isso eu usaria".

**Dependência:** o ADR-008 deixa em aberto se procedência e fila de reconfirmação entram no mínimo da
v3. Sem essa decisão, a ideia fica desenhada e não implementada. As views de saúde da base, por outro
lado, não dependem da fila — dependem só do seed carregado, então podem vir antes.

### 03 — Ingestão com quarentena e diff por chave lógica

**O que:** planilha nova entra em tabelas de staging; o sistema mostra novo / alterado / removido por
chave (`MUN`/`FOR`/`UNI`/`C`/`UTL`); aprovação linha a linha, com autor e data; aplicação em
transação com dry-run.

**Por que:** é o que um NAP de verdade precisa quando a base é revisada, e é o **motivo medido** que
o ADR-0001 da v4 pede para o FastAPI existir — ETL, `ftfy`, deduplicação. Sem isso, a v4 é simetria.

**Como:** `referencias_externas` e as tabelas de staging já estão previstas no DDL. A v4 não escreve
direto no diretório: escreve em staging, a aprovação é no Laravel, a aplicação é uma rotina única.

### 04 — Sinônimos e intenção na busca

**O que:** tabela `sinonimos` ("reconhecimento de firma" → cartório de notas; "vara do trabalho" →
competência trabalhista) expandida na consulta, somada ao `word_similarity >= 0.45` já medido.

**Por que:** trigrama resolve erro de digitação, não vocabulário. O vocabulário da base tem 467
palavras — pequeno o bastante para um léxico curado à mão, sem modelo e sem custo.

**Como:** `sinonimos(termo, expansao[])` + view `busca_texto` expandida. Publicar no README uma
tabela de 30 consultas reais com resultado antes/depois: é a cultura de "medido, não estimado"
virando feature.

> **Status em 25/11/2026 — entregue (issue #6).** A tabela `sinonimos` entrou no `db/schema.sql`
> (seção 7) com `CHECK` de termo normalizado e expansão preenchida; o léxico curado tem 61 termos em
> `SinonimoSeeder` (39 originais + 22 abreviações e termos do balcão em 22/12/2026); a busca virou
> `GET /api/v1/busca` (`app/Actions/Buscar.php`) e o README publica 61 consultas medidas, antes e
> depois. Duas diferenças em relação ao desenho original: não houve
> view `busca_texto` expandida — a expansão substitui a consulta na aplicação, o que deixa o critério
> de aceite testável ("mesmo conjunto da consulta canônica") —, e a contagem de vocabulário é de 619
> palavras alfabéticas de 3+ letras, não 467 (670 tokens contando os números; medida em 25/11/2026
> sobre nomes e descrições do seed).

### 05 — Atestado de vigência em PDF com QR

**O que:** PDF por contato ou por unidade — "confirmado em 12/11/2026 por fulano", QR apontando para
a página pública.

**Por que:** é o artefato que alguém imprime e leva para uma reunião. Separa "mais um diretório" de
"sistema que alguém usa".

**Cuidado:** só faz sentido depois da ideia 02; atestado de dado não reconfirmado é atestado de nada.
Nome de servidor que confirmou é dado pessoal — no artefato sai o papel, não o nome, salvo decisão
contrária.

### 06 — Paridade de contrato v2 × v3 (nova)

**O que:** um harness que roda as mesmas ~30 consultas contra a API do v2 (local) e a da v3 e compara
o JSON campo a campo, com diff legível.

**Estado 12/11/2026:** contrato **congelado** — `docs/paridade-contrato-v2.md`, fixture
`docs/paridade/esperado.json` (capturado do v2) e os dois scripts
(`scripts/capturar-contrato.py`, `scripts/comparar-contrato.py`, autoteste PASS). Falta só capturar o
lado da v3 quando as rotas de leitura existirem. A captura já pagou o custo: revelou que o `LIKE` do
v2 é sensível a acento (`cartorio` 0 × `cartório` 209), que a busca satura no limite de 20 e que
`unidades`+`setores` do v2 não mapeiam 1:1 nos 856 `nos` da v3.

**Por que:** os 102 casos do v2 são a especificação da v3. Hoje a paridade é afirmação em README;
com o harness, vira prova executável — e é argumento forte em entrevista ("migrei de stack mantendo
contrato, e provei"). Custo baixo: o v2 já roda local e o contrato já está documentado.

**Estado 22/12/2026:** fechado — o comparador roda no CI (`.github/workflows/testes.yml`,
`scripts/comparar-contrato.py --v3 http://127.0.0.1:8001 --exigir-completo`) contra a API da v3, e
`docs/paridade-contrato-v2.md` registra o contrato congelado e as diferenças decididas. O roteiro
`/c/...` do rascunho não foi adotado; ver item 08.

### 07 — "Modo balcão": busca em menos de 5 s (nova)

**O que:** um caminho de tela otimizado para quem atende telefone: foco no campo ao abrir, resultado
com "copiar telefone" e "copiar e-mail" a um toque, teclado numérico para ramal, sem exigir mouse.

**Por que:** é o uso real do sistema, e ninguém desenha para ele. Barato, e conta uma história de
produto em vez de uma história de CRUD.

**Estado 23/12/2026:** fechada — `/balcao` é uma tela própria com a mesma consulta de `Buscar`
(`BuscaController::balcao()`), sem filtro por tipo e com contatos e telefones úteis primeiro; cada
telefone/e-mail tem botão de copiar de 44 px fora do link da ficha, o campo nasce focado e
selecionado (`autofocus` + `ligarBalcao()`), `?campo=ramal` pede teclado numérico, o estado vazio
traz sugestões e o link "Busca geral" volta para `/busca` (que ganhou a entrada "modo balcão" no
formulário). Sem JS o formulário continua enviando `?q=`. Provas: `BalcaoTest` (8 casos), suíte
239 testes / 1.987 asserções e `/balcao` + `/balcao?q=atendimento` no gate de acessibilidade
(13 telas × 2 temas, também no WebKit).

### 08 — URL estável por chave lógica + breadcrumb (nova)

**O que:** rotas legíveis e permanentes por chave (`/c/FOR0001/UNI0040`), breadcrumb
Sede/comarca → fórum → nó, e o link colável no WhatsApp.

**Por que:** hoje toda navegação é estado de tela. Link estável é o que permite alguém mandar "o
contato do protocolo de Vitória" para um colega — e é SEO/SSR de graça no Blade.

**Estado 22/12/2026:** fechado — rotas estáveis por chave lógica em `/comarca/{chave}`,
`/local/{chave}` e `/contato/{chave}` (o rascunho `/c/FOR0001/UNI0040` não foi adotado), com trilha
Comarcas › comarca › fórum/órgão › unidade/setor e "voltar" para o dono. Entrou com a Direção A em
11/12/2026 (#75); o link é colável e sobrevive a recarregar.

### 09 — Benchmark publicado com base sintética 10×

**O que:** gerador determinístico (Faker com seed) de ~18 mil contatos, e um `k6`/`locust` com
números no README: p50/p95 por rota, antes e depois do índice.

**Por que:** é a forma honesta de falar de performance sem inventar número, e prova que paginação e
índice GIN servem para algo. Condicional: só depois de paginação implementada, senão mede o que não
existe.

**Estado 26/12/2026:** feita — `db/gerar-base-sintetica.py` (stdlib, semente fixa, escala N; 10× =
18.020 contatos), `scripts/benchmark.py` (p50/p95 nas 8 rotas, com e sem `ix_contatos_busca_trgm`),
`db/medir-busca.sql` (consulta canônica) e `docs/benchmark.md` com os números e o roteiro. O que a
medição mostrou: o GIN cai de ~7,3 ms para ~0,9–1,3 ms no p50 da consulta canônica, mas **nenhuma
rota o usa** (`idx_scan = 0`); o custo das telas a 10× está no `word_similarity` (~1,4 s em
`/busca`) e numa agregação `WITH RECURSIVE arvore` (~1,17 s em `/local` e `/comarca`), não na
paginação (página 2 ≈ página 1). Nenhuma otimização foi feita neste item.

**Atualização 26/12/2026:** os três candidatos foram entregues — `Buscar` passou a usar `%>` com
`SET LOCAL` do limiar e o `ix_contatos_busca_trgm`; `ListarComarcas::comarcas` deixou de fazer as
subconsultas correlacionadas por local; e `ListarContatos` deixou de normalizar o texto derivado
linha a linha nas três consultas da listagem, passando a normalizar os nomes distintos uma vez e a
devolver tudo numa consulta (ver `docs/benchmark.md`, seções *Otimização (a)*, *(b)* e *(c)*). A
premissa do (c) estava errada: a listagem não chamava `word_similarity`.

**Atualização 26/12/2026 (fechamento):** o último candidato, (d), entrou: o `db/schema.sql` ganhou
os três índices de expressão (`ix_comarcas_nome_trgm`, `ix_locais_busca_trgm`, `ix_nos_nome_trgm`)
e a migration `000006` os aplica a banco existente; o `WITH trechos` no log caiu de p50 77,5/71,8 ms
para 17,8/26,6 ms (`secretaria`/`vara`) e `/api/v1/busca` p50 de 190,9/191,7 ms para 124,9/146,5 ms,
com `idx_scan` 84 em cada índice após 42 requisições; a página de `secretaria` é idêntica byte a
byte. `db/verificar-plano.sql` foi de 5 para 7 invariantes e `db/testar-schema.sh` com seed dá 80
PASS. Ver `docs/benchmark.md`, *Otimização (d)*. Com isso os quatro candidatos (a–d) estão
entregues; fica como ajuste de ordenação, se desejado, desempatar por `chave` em `q=vara` (720 nós
"Vara Criminal 2" empatados mudam a escolha da página conforme o plano).

### 10 — Paleta de comandos (Ctrl+K)

**O que:** sobreposição de busca rápida com navegação por teclado sobre a árvore de locais.

**Por que:** sinal de front-end moderno, custo baixo em Alpine. Condicional: entra em polimento, não
antes da busca pública funcionar.

**Estado 22/12/2026:** feita — Ctrl/⌘ K abre uma paleta em `<dialog>` nativo, em módulo JS puro
(`paleta.js`) como os demais, com resultados da mesma
`/api/v1/busca`, agrupados por comarca, local, nó/setor, contato e telefone útil; atalhos no campo
vazio, ↑/↓/Enter, Esc/X/clique fora fecham, tela cheia no celular e `prefers-reduced-motion` desliga a
animação. A paleta é atalho, não a única porta: o campo do topo e a busca completa continuam sem
atalho (#168).

### 11 — Observabilidade barata

**O que:** `/healthz` (banco + versão do commit), log estruturado em JSON, tabela `eventos` com
contagem por rota e erro, e um resumo diário impresso no log.

**Por que:** no free tier não há APM. Três arquivos dão o que um entrevistador quer ouvir sobre
operação, e é o que permite dizer "sei o que está quebrado" em vez de "acho que está no ar".

**Estado 22/12/2026:** fechado em 22/12/2026 (#178), com o deploy no ar. `GET /healthz` responde
`ok`, `commit` (7 caracteres; `RENDER_GIT_COMMIT` no Render, `APP_COMMIT` local) e `banco` com
`select 1` cronometrado — 503 quando o banco não responde, fora do grupo `web` (sem sessão) e sem
tocar no `/up`. Cada requisição vira uma linha agregada em `eventos` (dia, método, padrão de rota,
status, contagem), gravada no `terminate`; a primeira requisição de outro dia imprime o
`resumo diario` no log (total, erros, erros de servidor, top 5 rotas) — no Render free não há cron,
daí o gatilho na requisição — e `php artisan eventos:resumo --dia=AAAA-MM-DD` faz o mesmo sob
demanda. Em produção o log sai em JSON (`LOG_CHANNEL=json`, `LOG_LEVEL=info` no `render.yaml`).
Prova em `SaudeTest` e `ObservabilidadeTest`; o job `Imagem de produção` confere o `/healthz` no
container.

### 12 — Acessibilidade como gate de CI

**O que:** axe-core ou Lighthouse no CI das páginas públicas, com limite de falha; contraste AA como
o v2 já corrige na v1.1 do quiz.

**Por que:** a v3 é o projeto que vai para entrevista; acessibilidade quebrada é o primeiro defeito
que alguém nota. O v2 já tem acessibilidade no workflow — manter a régua.

**Estado 22/12/2026:** fechado em 25/11/2026 (#42) — `docs/acessibilidade.md` e
`tests/acessibilidade/acessibilidade.mjs` medem axe-core A/AA, foco pelo teclado e alvo de 44 px nas
telas públicas; o workflow `.github/workflows/laravel.yml` roda a régua com falha bloqueando o PR.
Foi o que pegou o `aria-label` do "copiar tudo" em 22/12/2026 antes do merge (#167).

### 13 — Contrato de API documentado

**O que:** OpenAPI gerado, exemplos de request/response e uma coleção HTTP versionada.

**Por que:** a v4 é serviço HTTP por definição; contrato publicado é o que a torna integrável e não
só um script.

### 14 — Reconciliação contra o catálogo oficial — FEITA (12/11/2026)

**O que:** confrontar a base com os três documentos de origem (catálogo por comarcas de
junho/2026, catálogo da Sede de agosto/2026 e ofício de março/2024) e provar a aderência por
contagem e por nome.

**Estado:** feito e registrado em `docs/reconciliacao-2026-11-12.md`, com o script
`scripts/reconciliar-catalogo.py`. Resultado: 69 comarcas e 72 fóruns sem falta nem sobra;
659 nós de comarca e 179 da Sede conferidos; 295 de 297 e-mails confirmados por documento;
uma única divergência de conteúdo (e-mail provisório no PID de São José do Calçado, onde o
catálogo tem o endereço real).

**Por que valeu:** a conferência de 12/11 mostrou que a base **não** está desatualizada na
estrutura — o que estava em dúvida era o inverso. Também separou o que é diferença de redação
(5 casos) do que é dado inventado (1 caso), que é a distinção que faltava para decidir se
alguma coisa precisava ser corrigida antes do deploy.

### 15 — Idade do dado na unidade (nova, 16/11/2026)

**O que:** abaixo de “10 contatos · 2 setores”, uma linha de 11 px: “Mais recente: ofício de março/2024 ·
01/03/2024 · há 2 anos e 8 meses”; para os 1.478 sem documento, “Sem documento de origem registrado”.
A mesma linha entra na ficha impressa.

**Por que:** é a pergunta que a pessoa tem ao discar (“este número está atual?”) e hoje ela exige abrir a
ficha de cada contato. Usa `fonte` e `vigente_desde`, que o seed já tem em 329 contatos — é o selo do v2
trabalhando na escala da unidade.

**Gatilho:** export do seed com procedência (D-3) e o selo por contato (F-2).

**Estado 26/12/2026:** feita — `App\Support\Procedencia` ganhou `rotulo()` (arquivo → frase),
`idade()` (hoje, dias, meses, anos e meses, data futura), `resumo()` e `linha()`; `ObterLocal`
passou a carregar `fonte` e `vigente_desde` nos contatos da página (diretos, de unidade, setores e
blocos da ficha) e `local.blade.php` põe a linha `.local-idade` (11 px) abaixo dos números, na
unidade, no local e na Sede; a ficha impressa leva `.ficha-idade` abaixo do endereço, e no recorte
por canal ela conta só os contatos que a folha imprime. A unidade soma os contatos próprios e os dos
setores; sem documento nenhum, a frase é a do backlog; quando há datas diferentes entra `· documentos
desde DD/MM/AAAA`; quando falta cobertura, `· N de M contatos com documento`. Na base de
demonstração: 286 contatos da Sede (catálogo de 28/08/2026), 41 do Fórum Criminal e 2 do Fórum
Cível (ofício de 01/03/2024) e 1.473 sem documento. Suíte **378 testes / 2.781 asserções** (+26),
PHPStan 0.

### 16 — Copiar a unidade como texto (nova, 16/11/2026)

**O que:** botão “Copiar tudo” ao lado de Imprimir: nome, endereço e todos os canais, no texto da ficha.

**Por que:** servidor passa número por mensagem, e o valor solto perde o dono. Sem dependência de dado.

**Estado 22/12/2026:** feita — `TextoDoLocal::montar()` monta o texto puro na ordem da ficha A4 e o
botão `data-copiar-tudo` no cabeçalho do local reaproveita o `copiar.js`; sem marcação, cabeçalho de
papel ou blocos vazios, pronto para colar em mensagem (#167). No celular a estrela de favorito foi
para o canto do título para os três controles caberem numa linha.

### 17 — “Consultados hoje” em Favoritos (nova, 16/11/2026)

**O que:** bloco com os últimos cinco locais visitados (via trilha), com estrela para fixar.

**Por que:** o atendimento volta aos mesmos dez cartórios, e `/favoritos` vazio desperdiça dois terços do
painel. Custou 3 h no protótipo; no v3 depende de favoritos com conta.

### 18 — Imprimir fórum e comarca (nova, 16/11/2026)

**O que:** além de “Imprimir unidade”, “Imprimir fórum” e “Imprimir comarca”, com as unidades e os
contatos agregados.

**Por que:** a ficha de uma unidade pequena sai 70% vazia; o escopo natural de quem afixa papel na parede é
o fórum inteiro.

### 19 — Produto open-source: uma instância por organização (nova, 28/11/2026)

**O que:** o diretório empacotado para qualquer organização rodar a própria cópia — `docker compose up`,
seed fictício, importação por CSV, marca e vocabulário configuráveis, licença MIT. **Não é SaaS:** sem
cadastro, cobrança, isolamento por cliente ou suporte. Cada instância pertence a quem a instalou.

**Por que esta forma:** é a única que reaproveita o ativo real do projeto — o fluxo de manter contato
confiável (procedência, fila de reconfirmação, ficha impressa, busca por sinônimo) — sem carregar dado
de terceiro. O diretório público alimentado por raspagem foi descartado em 28/11/2026: LGPD art. 7º
§§ 3º, 6º e 7º (finalidade nova, direitos do titular, qualidade), manutenção perpétua sem autoridade
para exigir atualização, e mercado ocupado por Apontador, TeleListas e GuiaMais. O SaaS multi-tenant
fica para depois de alguém pagar por esta forma: auth, cobrança, suporte e jurídico custam meses.

**O que muda em relação à v3:**

| Peça | v3 hoje | No item 19 |
| :--- | :--- | :--- |
| Seed | lê `../diretorio-contatos-v2/seed_mascarado.json` | seed fictício próprio + CSV do cliente |
| Vocabulário | 61 termos fixos do domínio | tabela editável no admin, com léxico genérico |
| Identidade | marca do projeto | nome, logo e cor por configuração |
| Instalação | `render.yaml` do dono | `docker-compose.yml`, `.env.example`, README de produto |
| Distribuição | repositório de portfólio | release com versão, changelog e licença |

**Custo:** 1–2 semanas depois do v3 pronto; o item caro é a importação por CSV (sem ela ninguém adota).
Riscos: o mapa protagonista é específico de comarca — no genérico vira mapa por endereço/CEP ou sai da
primeira versão; e a adoção é incerta sem divulgação.

**Atalho avaliado em 28/11/2026:** publicar antes o pacote Composer de busca PT-BR (`unaccent` +
`pg_trgm` + expansão por sinônimos, com as 61 consultas medidas) fecha a lacuna de "ferramenta
publicada" em dias, com número verificável no Packagist, e depois o app passa a usá-lo. É a peça de
maior retorno por hora; não substitui o produto.

**Decisão (28/11/2026):** anotada a pedido do Enzo para depois da v3 no ar. **Gatilho:** v3 no ar e
fila de candidaturas em dia — ou decisão explícita dele. Não antes do item 0 nem do v3.

### 20. "Perto de mim" por fórum (14/12/2026)

**O problema:** o `/?cep=` responde "qual **comarca** está mais perto" e devolve 69 linhas. Comarca é
agrupamento administrativo; quem abre o app quer o **balcão** — e ainda tem de abrir a comarca para achar
o fórum. O protótipo responde "qual fórum", devolve cinco e casa a lista com o mapa. O Enzo viu e
preferiu o do protótipo ("acho que o Perto de mim do wireframe está melhor").

**Escopo (o que entra):**

1. A ação por distância passa a devolver **fóruns**, não comarcas: os da comarca do usuário primeiro,
   depois os mais próximos em linha reta, até **5**, cada um com comarca, km e a URL do local.
2. O painel em modo `?cep=` mostra cinco linhas em duas seções — "Fóruns da comarca de X" e "Fóruns de
   outras comarcas" —, mais a nota "ordem do catálogo" como hoje.
3. O mapa **numera** os cinco no lugar do losango (1..5); pino fora da lista continua sem número.
4. **Espelho** lista ↔ mapa: hover/foco na linha abre a dica do pino e acende o losango; hover no pino
   acende a linha — sem rolar o painel desde 17/12/2026 — (o mecanismo já existe por comarca e passa a aceitar fórum).
5. Enquadramento com o **ponto de partida + os cinco**, e o ponto desenhado como no protótipo (círculo
   de precisão tracejado).
6. Estados: município sem comarca → "sem comarca própria" com os mais próximos; fora do ES → aviso, sem
   lista; CEP inválido → a mensagem de hoje.

**Entregue (14/12/2026).** A ação virou `ForunsPorDistancia` (a `ComarcasPorDistancia` saiu do projeto: só o
controlador a usava) e devolve até cinco fóruns com `numero`, `comarca`, `km` e `aprox`; a comarca do usuário
sai do **nome** da cidade do CEP contra o nome da comarca (sem polígono, sem acento, sem caixa). O painel mostra
duas seções — "Fóruns da comarca de X" e "Outros fóruns próximos · em linha reta" — e cada linha abre o **local**,
não a comarca. No mapa, `data-numero` pinta um selo de 15 px **fora** do losango (dentro não: 45° de rotação
deixaria o algarismo ilegível a 9 px), e o enquadramento passou a ser **ponto + os cinco**: sem ele o zoom de
abertura era 7,75 e os pinos só existem a partir de `ZOOM_PINOS` (10,25), então o número nunca aparecia — medido
12,75. O espelho lista ↔ mapa funciona nos dois sentidos; `bringToFront()` não existe em `L.Marker` e a exceção
matava o `openTooltip` (a linha acendia, a dica não abria). O estado "sem comarca própria" continua sendo o
título "Mais perto de X" com a lista por distância; fora do ES e CEP inválido seguem como antes.

**Fora de escopo:** recorte da Grande Vitória, raio, rota, guardar o CEP, e mexer na busca.

**Critérios de aceite:** teste de feature — CEP de Vitória devolve 5 fóruns e o primeiro é da comarca;
comarca sem fórum cai em "outras comarcas"; CEP inválido mantém o aviso. Régua no navegador — cinco
números no mapa, cinco linhas, o número 1 é o fórum da comarca do CEP, o enquadramento contém os seis
pontos e o hover da linha abre a dica com o mesmo nome. Sem `?cep=`, nada muda.

**Custo estimado:** ~1 dia (ação, painel, JS do mapa, régua). O caro é o espelho, que existe por comarca
e precisa aprender fórum.

### 21. Aba Configurações: preferências locais e "sobre" (17/12/2026)

**O problema:** tema, favoritos, última busca e "consultados hoje" ficam no `localStorage` sem uma
tela para ver, limpar ou exportar; quem usa a máquina compartilhada não consegue apagar os dados
locais, quem prefere menos movimento ou texto maior não tem onde escolher, e os créditos (IBGE, OSM,
Leaflet) e a data da base ficam espalhados pelos documentos em vez de visíveis no app.

**Ideia (para depois, sem autorização agora):** uma aba/tela `Configurações` (posição no rail ou no
rodapé fica para a decisão de design) com quatro blocos, só com preferências que o cliente consiga
honrar:

1. **Aparência e leitura:** tema claro/escuro — o mesmo estado do botão do topo, com a opção "seguir
   o sistema" se o detector de `prefers-color-scheme` entrar —, reduzir movimento, tamanho do texto
   ou densidade das listas e sublinhar links.
2. **Início e busca:** comarca ou CEP padrão para abrir em vez do mapa inteiro, manter a última busca
   e uma lista de atalhos de teclado (quando a ideia 10 existir).
3. **Meus dados locais:** mostrar o que este navegador guarda (favoritos, tema, última busca,
   "consultados hoje") com um botão para limpar tudo; exportar e importar favoritos em JSON para
   levar de um navegador a outro sem conta.
4. **Sobre e qualidade:** versão/commit, data das contagens do seed, créditos (IBGE, OSM, Leaflet) e
   um caminho para relatar contato ou endereço errado (só quando houver canal real; não inventar
   formulário sem destino).

**Fora de escopo:** painel administrativo, guardar segredo/token, editar o catálogo ou sincronizar
preferências sem conta. Uma opção que a tela não consegue aplicar não entra.

**Critérios de aceite (quando a vez chegar):** tema e preferências sobrevivem a recarregar e a voltar
para a home; "limpar dados locais" não deixa favorito nem tema órfão; exportar e importar favoritos
é idempotente; a tela passa no gate de acessibilidade (alvos de 44 px, foco visível, contraste AA);
teste de feature garante que cada opção mostrada tem efeito.

**Custo estimado:** ~1 dia (rota, view, JS de preferências, exportar/importar e testes); não exige
backend.

**Decisão (17/12/2026):** anotada a pedido do Enzo; **não autoriza código agora**. Gatilho: depois do
deploy do v3 e de uso real que mostre quais preferências valem a pena.

### 22. Aba de notificações (30/12/2026)

**O que se sabe:** uma aba/tela de notificações dentro do v3, anotada a pedido do Enzo em
30/12/2026. Conteúdo, público e gatilho ainda não foram definidos.

**Perguntas em aberto (nada decidido):**

- **Para quem:** visitante da consulta, usuário do `/admin` por escopo ou só o `ADMIN`.
- **O que notifica:** candidatos a discutir — fila de reconferência (contatos nunca conferidos ou
  com `vigente_desde` antigo), pedidos de acesso aguardando decisão, mudanças no escopo do usuário
  (histórico) e idade do dado. Nenhum destes é escopo aprovado.
- **Onde aparece:** item no rail/gaveta da consulta ou no grupo Controle do painel, com contador.
- **Como marca lido:** no navegador (`localStorage`, como tema e favoritos) ou no banco por usuário.
- **Canal:** só dentro do app — o free tier bloqueia SMTP nas portas 25/465/587 (e-mail só por API).

**Fora de escopo (até decisão em contrário):** push, e-mail, inscrição por serviço e feed em tempo
real.

**Gatilho:** decisão do Enzo sobre o escopo (o que entra na aba).

**Veredito:** condicional — anotada em 30/12/2026, sem autorização de código.

## Não fazer (registrado com motivo)

| Ideia descartada | Por quê |
| :--- | :--- |
| Quarto repositório para a v4 | ADR-009: dois deployáveis, um repo. DDL duplicado e deriva de docs. |
| Juntar histórico de v1/v2/v3 num repo | Reescreve SHA publicado, briga com o dossiê da AE3 e com o CI de cada um. Ganho cosmético. |
| Submódulos git para o seed | Acoplamento pior que o caminho de irmão, e mais um passo para quem clona. |
| Busca vetorial / LLM na consulta | Sem usuário e sem medição que justifique; `pg_trgm` + léxico resolve o caso real. Custo de infra e de latência no free tier. |
| PWA / offline | O uso é balcão com rede; service worker em Blade server-rendered é complexidade sem retorno. |
| `Next.js`/SPA no front | A v3 é Blade + Livewire de propósito (stack do portfólio). SPA reabriria a decisão de 10/11. |
| Mapa com tiles pagos | Restrição vigente: só free tier. OSM raster basta. |
| OAuth (Socialite) | D-1 fechou e-mail/senha no Filament para o `v3.0`; OAuth traz consent screen e allowlist sem ganho para o demo. |
