# Diretório de Contatos — v3 (Laravel 13)

[![Testes](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/testes.yml/badge.svg)](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/testes.yml)
[![Laravel](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/laravel.yml/badge.svg)](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/laravel.yml)

**No ar:** [diretorio-contatos-v3.onrender.com](https://diretorio-contatos-v3.onrender.com/) — Render free (Docker) + Neon free; a instância dorme sem tráfego (o primeiro acesso leva ~1 min).

**O que este repositório é, em engenharia:** consulta pública de contatos de uma estrutura em quatro
níveis (comarca → local → unidade → setor), com 1.802 contatos e 856 nós na base de demonstração, em
Laravel 13 + PHP 8.6 + PostgreSQL. HTML e JSON saem do mesmo processo (Blade e `/api/v1`), e a API
segue o formato da [v2](https://github.com/EnzoMoulin/diretorio-contatos-v2). A autorização de edição por escopo já está
modelada e testada em Policies; a área de gestão ainda não tem tela. É a terceira fase do mesmo
produto — v1 em Apps Script (repositório privado), v2 em Python stdlib. Projeto de portfólio;
**todos os dados são fictícios** — ver `LICENSE`.

> **Como este repositório foi feito.** Parte da documentação e das rodadas de revisão foi produzida
> com apoio de agentes de IA (Hermes e Claude). As decisões de produto, o código e a verificação são
> meus; os documentos registram o processo, inclusive os caminhos descartados.

## Estado

- **Na `main` (22/12/2026):** Laravel 13 + PHP 8.6, migrações, seeders e a API de leitura no
  contrato da v2 (`GET /api/v1/hierarquia`, busca com léxico de sinônimos, locais, nós e contatos
  por canal). O botão **Imprimir/Salvar PDF** de cada local e o da comarca com 2+ fóruns usam o
  mesmo controle dividido: imprimem a ficha/folha A4 inteira em um clique e a seta ao lado abre um
  menu com "Todos os canais" e os canais existentes (Telefones, WhatsApp, E-mails, Ramais), que
  recortam a mesma folha via `?imprimir=`.
  O primeiro número do cabeçalho conta **locais**: no recorte, os que têm aquele canal (unidades,
  setores e o próprio fórum/Sede/unidade, quando tem o canal direto); na ficha inteira, as
  unidades/setores mais o bloco direto do local. No recorte, o bloco direto do local vira
  `Telefones do fórum`, `Ramais da unidade` etc.; todo bloco só de ramal imprime o número à
  esquerda e o papel à direita. A folha de `/uteis` conta serviços e números no cabeçalho.
  A ficha virou tabela por bloco (`thead` repete o título na coluna seguinte; Sede 9 → 8 páginas)
  e a comarca com 2+ fóruns ganhou folha A4 própria com os fóruns agrupados (Vitória 5, Vila
  Velha 4, Viana 2); na folha da comarca o menu recorta por canal — o cabeçalho conta `fóruns com
  <canal>`, `unidades com <canal>` e `<canal>`, o grupo do fórum leva as contas do recorte e fóruns
  sem o canal somem; bloco com até 2 contatos não parte, e a troca de fórum respira 6 mm contra os
  3 mm da troca de setor. A validação de `?imprimir=` e o mapa dos canais moram em
  `App\Support\CanaisImpressao`, compartilhados pelo local e pela comarca.
  A aba `/listas`, as quatro folhas globais `*/impressao` e as telas `/telefones`, `/whatsapp`,
  `/emails` e `/ramais` saíram do rail e do código (as telas em 18/12/2026; as folhas em
  19/12/2026); a busca inversa de um ramal ou contato é respondida pela busca global em `/busca`,
  que conta por tipo, aceita `?tipo=` e pagina de 20 em 20 na tela (`?pagina=`) sem mudar o
  contrato da API. A autorização de edição por escopo (`EscopoResolvido` +
  `DiretorioPolicy`) está modelada e testada, ainda sem tela de gestão.
- **Consulta pública — item 5 (#75), fechada:** a moldura da Direção A está na `main` — topbar de
  56 px, rail de 64 px com quatro destinos (Comarcas · Sede · Úteis · Favoritos), gaveta no celular, tema escuro padrão e claro em `ramal:tema`. O mapa municipal do
  IBGE (78 municípios; 73 locais geocodificados — os 72 fóruns e a Sede em nível de endereço) traz os pinos de fórum e o pino da Sede,
  com o brasão sobre o disco de Vitória; a lista de comarcas tem as 69 comarcas ativas, e a Sede
  fica na sidebar e no mapa, fora da lista. Cada comarca abre `/comarca/{chave}`; `/local/{chave}`
  serve fórum, sede e unidade com setores ancorados; `/contato/{chave}` mostra a
  ficha com `tel:` só no número real e `wa.me` só completo; a busca global, os favoritos, a ficha
  A4 de fóruns, Sede, unidades, setores e recortes, a folha A4 da comarca e `/municipio/{ibge}` (302 para comarca ativa,
  estado vazio para os 9 municípios sem comarca, 404 fora dos 78) completam a consulta.
- **Perto de mim e Úteis:** com `/?cep=` ou pelo GPS do navegador, "Perto de mim" devolve cinco
  fóruns — os da comarca do usuário primeiro, depois os mais próximos —, numerados no painel e
  no mapa, com a distância em linha reta a partir do centro do município e o ponto de partida
  marcado. `/uteis` é destino do rail: 11 números em 8 serviços, uma linha por número, cópia com
  aviso, impressão, `tel:` só no número real e favorito por serviço (`UTEIS-<slug>`) além da
  página (`UTEIS`).
- **No ar (22/12/2026):** [diretorio-contatos-v3.onrender.com](https://diretorio-contatos-v3.onrender.com/)
  — Render free (Oregon, Docker) com o banco no **Neon** free (Postgres 18, us-west-2). O primeiro
  deploy rodou migrations (4 na subida; 5 desde a #178; a 6ª, da Conferência, entra no próximo deploy), o léxico de 61 sinônimos, o seed (69 comarcas · 73 locais · 856 nós ·
  1.802 contatos) e as 73 coordenadas; a instância dorme sem tráfego, então o primeiro acesso
  leva ~1 min. O runbook ficou abaixo, como registro.
- **Observabilidade barata (item 11, #178), 22/12/2026:** `GET /healthz` (fora do grupo `web`: sem
  sessão, sem cookie, sem CSRF) responde `ok`, `commit` de 7 caracteres (`RENDER_GIT_COMMIT` no
  Render; `APP_COMMIT` local) e `banco` com `select 1` cronometrado — 503 quando o banco não
  responde; o `/up` continua sendo só o processo vivo (healthCheckPath do Render). Cada requisição
  vira uma linha agregada em `eventos` (dia, método, padrão de rota como `local/{chave}`, status,
  contagem), gravada no `terminate`, depois da resposta; `/up` e `/healthz` ficam de fora e nada de
  IP ou caminho concreto entra. A primeira requisição de outro dia imprime o `resumo diario` no log
  (total, erros, erros de servidor, top 5 rotas) — no Render free não há cron, daí o gatilho na
  requisição — e `php artisan eventos:resumo --dia=AAAA-MM-DD` faz o mesmo sob demanda. Em produção
  o log é uma linha JSON por evento (`LOG_CHANNEL=json`, `LOG_LEVEL=info` no `render.yaml`).
  A contagem mora na 19ª tabela (5ª migration).
- **Mapa no celular e cartão social, 22/12/2026:** no celular a legenda do mapa nasce fechada e abre
  pelo botão ⓘ de 44 px, logo abaixo do zoom; fecha com Esc (devolvendo o foco), toque no mapa ou
  primeiro toque num pino. O primeiro toque num pino com a folha `cheia` recolhe para `meia`, e a dica
  sobe acima da folha com pan só do excesso (também quando o pino está colado no topo ou na borda
  direita). O cartão de link (`/og.png`, 1200×630) e as meta tags `og:`/`twitter:` + `canonical`
  saem do layout; as capturas do README estão em `docs/capturas/`, geradas por
  `tests/capturas/capturar.mjs` e `tests/capturas/gerar-og.mjs`. **Sem mudança em Pest: 231 testes /
  1.925 asserções**; a fatia mobile é medida por `tests/medicoes/celular.mjs` (5 cenários) e
  `enquadramento.mjs`. `LOG_CHANNEL=json`/`LOG_LEVEL=info` foram conferidos no painel do Render em
  23/12/2026.
- **Modo balcão (ideia 07), 23/12/2026:** `/balcao` é o caminho de quem atende telefone: o campo
  nasce focado e selecionado (`autofocus` + `ligarBalcao()`), a mesma consulta de `Buscar` volta
  com contatos e telefones úteis primeiro e cada telefone/e-mail tem botão de copiar de 44 px fora
  do link da ficha; `?campo=ramal` pede teclado numérico (`inputmode="numeric"`), sem JS o campo e
  o Enter continuam funcionando, e a busca completa ganhou o link "modo balcão" no formulário.
  Valores mascarados (`X`) são copiados como aparecem na tela. **Suíte: 295 testes / 2.295
  asserções**; `acessibilidade.mjs` cobre `/balcao` e `/balcao?q=atendimento` (13 telas × 2 temas)
  e aceita `PW_BROWSER=webkit` para medir no motor do Safari/iOS — rodou verde no WebKit 27.2 em
  23/12/2026.
- **Backoffice `/admin` (item 6, 24/12/2026):** Filament 5 no mesmo Laravel, login pelo model
  `Usuario` (e-mail/senha; só `ativo` entra; `DEMO` lê, `ADMIN` escreve, `GESTOR_COMARCA`/`EDITOR`
  pelo escopo) e cinco Resources: **Comarcas** (lista com busca e filtro de arquivamento, edição
  sem criar nem apagar), **Locais** (fórum ou Sede; lista com busca, filtros de comarca, tipo e
  arquivamento, edição de nome, endereço, CEP, e-mail, observação e ordem — tudo filtrado pelo
  escopo), **Nós** (lista com busca, filtros de local, tipo e arquivamento, edição de nome, tipo,
  endereço, CEP, observação e ordem — chave, origem, local e nó pai só de leitura, nome único
  entre irmãos do mesmo local —, também filtrado pelo escopo), **Contatos** (lista com busca e
  filtros de local e tipo; edição de tipo, descrição, valor e ordem — chave, local, nó e
  procedência só leitura; o `valor` segue a regra do CHECK da tabela e mudar valor ou tipo regrava
  `fonte` como `edição manual` com a data de hoje, como no v2 —, filtrado pelo escopo) e **Úteis**
  (catálogo global: lista com busca e filtro de tipo; edição de nome do serviço, tipo, valor e
  ordem — chave e procedência só leitura; o `valor` segue a mesma regra numérica e mudar valor ou
  tipo regrava a procedência como no v2; só o escopo total vê, então gestor e editor abrem a
  lista vazia). No grupo **Controle**, a **Conferência** (`/admin/conferencia`) mostra a fila de
  reconferência — nunca conferidos primeiro, depois o `vigente_desde` mais antigo — e a ação
  `✓ Conferir` grava `conferido_em`/`conferido_por` e registra `acao = conferir` no histórico,
  habilitada pela Policy (`conferir` = `editar`); o **Histórico** (`/admin/historico`) lista as
  mudanças do dado com autor, ação, entidade e o recorte antes/depois, filtráveis por entidade e
  ação — toda edição dos cinco Resources grava `acao = atualizar` ali. A exceção
  de advisory do `openspout`
  (`PKSA-fzw3-cjhk-3239`) está no ADR-011, com saída
  na issue #184; o painel não expõe importação/exportação de planilha. **Suíte: 310 testes / 2.407
  asserções**.
- **Em aberto:** o item 6 segue em andamento (faltam pedidos e aprovação); o marco v4 (FastAPI)
  está fora de escopo pelo ADR-010.

## O que olhar no código

| Para ver | Comece por |
| :--- | :--- |
| Painel `/admin` (Filament 5) | `apps/web/app/Providers/Filament/AdminPanelProvider.php`, `apps/web/app/Filament/Resources/{Comarcas,Locais,Nos,Contatos,Uteis}/`, `apps/web/tests/Feature/{PainelAdminTest,PainelLocaisTest,PainelNosTest,PainelContatosTest,PainelUteisTest}.php`, `docs/adr-011-filament-5-e-excecao-openspout.md` |
| Autorização por escopo e gestão de acesso | `apps/web/app/Escopo/`, `apps/web/app/Policies/DiretorioPolicy.php`, `apps/web/app/Actions/ConcederAcesso.php`, `apps/web/tests/Feature/EscopoTest.php` |
| Leitura com filtros, paginação e contagem por canal | `apps/web/app/Actions/ListarContatos.php`, `apps/web/tests/Feature/ContatosTest.php` |
| Busca com sinônimos e a tela de resultados | `apps/web/app/Actions/Buscar.php`, `apps/web/resources/views/busca.blade.php`, `apps/web/tests/Feature/BuscaTest.php`, `apps/web/tests/Feature/BuscaTelaTest.php` |
| Modo balcão (ideia 07): foco no campo e cópia em um toque | `apps/web/app/Http/Controllers/BuscaController.php`, `apps/web/resources/views/balcao.blade.php`, `apps/web/resources/views/components/linha-balcao.blade.php`, `apps/web/tests/Feature/BalcaoTest.php` |
| Malha do mapa e a contagem de "sem comarca" | `apps/web/resources/malha/`, `apps/web/resources/js/mapa.js`, `apps/web/tests/Feature/MalhaTest.php` |
| Modelo de dados e invariantes | `db/schema.sql`, `db/README.md` |
| Observabilidade barata: `/healthz`, contagem por rota e resumo diário | `apps/web/app/Observabilidade/`, `apps/web/app/Http/Middleware/RegistrarEvento.php`, `apps/web/tests/Feature/SaudeTest.php`, `apps/web/tests/Feature/ObservabilidadeTest.php` |
| CI | `.github/workflows/laravel.yml` (Pint, Larastan, Pest e acessibilidade) e `testes.yml` (privacidade, DDL em Postgres 16 e contrato v2 × v3 sob demanda) |

## Status em detalhe

**Base, API e consulta pública entregues.** O `apps/web/` tem Laravel 13 + PHP 8.6, migrations,
models, seeders, a API de leitura e as telas da Direção A. As linhas abaixo guardam a construção
desde a fundação até 24/12/2026; quando uma linha foi superada por outra, ela mesma diz isso.

A camada de autorização por nó está versionada: `EscopoResolvido` + `DiretorioPolicy` decidem edição
por comarca, local ou nó (`ADMIN` edita tudo; `GESTOR_COMARCA` e `EDITOR` dentro do escopo; `DEMO` só
lê), com testes de Policy sem HTTP. O comparador traduz os filtros do fixture por nome em chave e compara 5 dos 7 de `contatos`:
`unidade_id` fica de fora porque o v2 o resolve por id interno e o nome do nó se repete entre fóruns.
`contatos_q` é classe **resultado**, não estrita: o `q` do v2 lê `nome`/`cargo` do servidor, o da v3
lê rótulo e lugar — a diferença é decisão registrada em `docs/paridade-contrato-v2.md`.

O protótipo navegável da direção A, em Laravel + TALL, vive fora do repositório (`IDEIAS PARA O V3/`,
no `.gitignore`) e foi validado em nove rodadas de revisão, três delas com o Claude; a fumaça dele
está em `tests/e2e/` e serviu de régua para a implementação das telas da consulta em `apps/web/`.

| Já feito | Onde |
| :--- | :--- |
| Decisão de stack: **Laravel 13 + Postgres (Neon), um serviço Docker no Render free**; TALL instalado (Vite 8 + Tailwind 4 + Alpine 3), Filament 5 no `/admin` desde 24/12/2026 (ADR-011) | `docs/arquitetura-v3.md`, `docs/adr-011-filament-5-e-excecao-openspout.md` |
| DDL completo e idempotente do banco `db_diretorio`, com invariantes e expurgo LGPD | `db/schema.sql`, `db/README.md` |
| **Migrations da camada de banco**: baseline que executa o `schema.sql`, identidade/escopo (`usuarios`, `acessos`, `pedidos`, `auditoria`) e sessions/cache do framework | `apps/web/database/migrations`, `apps/web/database/README.md` |
| **Esqueleto Laravel 13 em `apps/web/`**: models, factories sintéticas, seeders (seed mascarado da v2 por caminho), action + resource + controller da primeira leitura, capa em Blade | `apps/web/`, `apps/web/README.md` |
| **Índice reverso de ramais** (issue #7; removido em 19/12/2026): 444 ramais com comarca · local · unidade · setor em folha A4 de 21 páginas (`/ramais/impressao`, em duas colunas e na ordem do catálogo desde 19/12/2026) — a tela com busca por prefixo saiu do rail em 18/12/2026 e a folha global, junto com `/listas`, em 19/12/2026; a pergunta inversa ("quem é o ramal 1234?") é respondida pela busca global, e os ramais de cada local saem na ficha filtrada do botão Imprimir/Salvar PDF | `apps/web/app/Http/Controllers/LocalController.php`, `apps/web/resources/views/local.blade.php` |
| **Moldura da Direção A** (item 5, fatia 1 — #75): Vite 8 + Tailwind 4 + Alpine, Space Grotesk e JetBrains Mono auto-hospedadas (OFL, sem CDN), topbar de 56 px com busca e selo de demonstração, rail de 64 px com os destinos e Gestão no pé, gaveta no celular; as quatro telas atuais passam a viver dentro da moldura | `apps/web/resources/css/app.css`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/vite.config.js` |
| **Malha municipal do IBGE** (item 5, fatia 2 — passo 1): os 78 municípios da UF 32 em GeoJSON versionado com crédito e data de coleta; a capa publica `window.__malha` (78 polígonos, 9 sem comarca, contados contra `comarcas.codigo_ibge`) e a régua `node tests/medicoes/malha.mjs` mede no navegador | `apps/web/resources/malha/`, `apps/web/resources/js/mapa.js`, `apps/web/tests/Feature/MalhaTest.php` |
| **Mapa da consulta** (item 5, fatia 2 — passo 2): a home é o mapa, com Leaflet sem tiles e a malha vetorial; `enquadrar()` recorta no maior múltiplo de 0,25 que cabe na área livre (**8,25** em 1440×900 · **7,75** em 1408×768 · **6,75** em 390×844), inset da Grande Vitória em 144×208 e painel de resumo de 424 px | `apps/web/resources/js/mapa.js`, `apps/web/resources/views/inicio.blade.php`, `tests/medicoes/enquadramento.mjs` |
| **Legenda e obstáculos** (item 5, fatia 2 — passo 3): a legenda (176×127) fica na base direita, oposta ao recorte e no mesmo pé, e descreve só o que o mapa desenha hoje; `desviar()` trata legenda e inset como obstáculo (12 px de folga, horizontal antes do vertical) e a régua passou a medir a **caixa desenhada** (`window.__malha.caixa`), não o viewport — em 1440×900 o estado desliza 17 px para longe da legenda | `apps/web/resources/views/inicio.blade.php`, `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `tests/medicoes/enquadramento.mjs` |
| **Zoom do mapa e coluna da esquerda** (item 5, fatia 2 — 13/12/2026): controle visível com dois botões de 44 px no alto à direita, como o §5.5 do plano pedia (borda direita na da legenda, 28 px do topo; no celular, 12/12), passo de 0,5, `disabled` nos limites **6** e **13** e roda do mouse ligada; a pílula "Perto de mim" passou a ocupar o pé da coluna da esquerda e o inset subiu para **16 px acima dela** (`bottom: 92`). A régua cobra o controle e **reprova a pílula sobre o inset** | `apps/web/resources/views/components/mapa.blade.php`, `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `tests/medicoes/enquadramento.mjs` |
| **Listagens de contatos por canal** (issue #43): `GET /api/v1/contatos` com `tipo` (`Telefone`, `WhatsApp`, `Ramal`, `E-mail`, `Fax`), comarca, local, nó e `q`; nó inclui os filhos, paginação com teto de 200 e contagem por canal no recorte; as três telas (`/telefones`, `/whatsapp`, `/emails`) e as folhas globais `*/impressao` saíram do código (telas em 18/12/2026, folhas em 19/12/2026) — a saída por canal virou opção do botão Imprimir/Salvar PDF de cada local | `apps/web/app/Actions/ListarContatos.php`, `apps/web/app/Http/Controllers/Api/ContatosController.php`, `apps/web/tests/Feature/ContatosTest.php` |
| **Página do local** (item 5, fatia 3 — passo 1): `GET /local/{chave}` serve fórum, estrutura central e unidade; contatos do próprio local na ordem do catálogo (`ordem_num, ordem_idx, chave`, sem prioridade artificial), setores como seção com âncora (`#UNI####`, o setor responde **302** para a unidade), "+8 setores" abre com os três primeiros, endereço com Google Maps e cópia; o `copiar` virou módulo único (`resources/js/copiar.js`) | `apps/web/app/Actions/ObterLocal.php`, `apps/web/app/Http/Controllers/LocalController.php`, `apps/web/resources/views/local.blade.php`, `apps/web/tests/Feature/LocalTest.php` |
| **Ficha do contato** (item 5, fatia 3 — passo 2): `GET /contato/{chave}` com o dono mais específico no título — o setor, quando o contato é de setor; a unidade fica no fio da trilha (17/12/2026) —, `tipo · descrição` no rótulo e o valor em destaque (e-mail 1,0625 rem, telefone 1,25 rem); copiar, `tel:` só no celular, `wa.me` só com número completo, `mailto:`, compartilhar com `navigator.share` e queda para cópia do link, endereço do dono no Google Maps e os outros contatos do mesmo dono; o "voltar" segue o dono (unidade com âncora do setor, fórum ou estrutura central), nunca `history.back()`; contato de nó ou local arquivado responde **404** | `apps/web/app/Actions/ObterContato.php`, `apps/web/app/Http/Controllers/ContatoController.php`, `apps/web/resources/views/contato.blade.php`, `apps/web/tests/Feature/ContatoTest.php` |
| **Favoritos e ficha A4** (item 5, fatia 3 — passo 4): a estrela é de nó (fórum, unidade, setor) com `aria-pressed` e 32 px (44 px no celular); as chaves vão para `localStorage` (`ramal:favoritos`) e `GET /favoritos/dados` resolve nome, tipo, contexto, contagem e destino — chave inexistente sai calada. `/favoritos` respeita a ordem do navegador e remove em um clique. A ficha da unidade é uma `<section>` oculta na tela, A4 retrato em duas colunas, tipo no título quando o setor é homogêneo, e-mail em linha inteira, nota de demonstração no pé | `apps/web/app/Actions/ResolverFavoritos.php`, `apps/web/resources/js/favoritos.js`, `apps/web/resources/views/favoritos.blade.php`, `apps/web/resources/views/local.blade.php` |
| **Telefones úteis e município sem comarca** (item 5, fatia 3 — passo 5): `GET /uteis` lista os 11 números de apoio na ordem do seed, com valor, cópia e `tel:` só para número real (desde 15/12/2026 o `tel:` é o próprio valor, e o painel tem copiar link, Imprimir/Salvar PDF e favoritar a página com a chave `UTEIS`); `GET /municipio/{ibge}` resolve o código de 7 dígitos — comarca ativa → **302**, comarca arquivada não conta, os 9 sem comarca → estado vazio com o polígono destacado no zoom da home, fora dos 78 → **404**. Os nomes vêm da API do IBGE em `resources/malha/municipios.json`; o selo de procedência é compartilhado com a ficha via `App\Support\Procedencia` | `apps/web/app/Actions/ObterMunicipio.php`, `apps/web/app/Actions/ListarUteis.php`, `apps/web/app/Support/Municipios.php`, `apps/web/resources/views/uteis.blade.php`, `apps/web/resources/views/municipio.blade.php`, `apps/web/tests/Feature/UteisTest.php`, `apps/web/tests/Feature/MunicipioTest.php` |
| **Mapa por CEP** (ideia 01, #5): `/?cep=` resolve o CEP na BrasilAPI (cache de 30 dias, inclusive o negativo), ordena as comarcas pela distância **em linha reta** (haversine) até o fórum de menor ordem e desenha o ponto de partida no mapa; comarca sem coordenada vai ao fim, com traço, e a nota diz "a partir do centro de <cidade>", não "a N km da sua casa". `locais_geo` entrou no baseline (9 tabelas, 6 invariantes novas) e a migration `000003` reaplica o DDL idempotente; o CSV de coordenadas é derivado e fica fora do git (`db/geocodificar.py`, `db/carregar-geo.py`) | `apps/web/app/Support/Cep.php`, `apps/web/app/Support/Distancia.php`, `apps/web/app/Actions/ComarcasPorDistancia.php`, `apps/web/tests/Feature/MapaPorCepTest.php`, `db/geocodificar.py` |
| **Pinos de fórum e inset clicável** (ideia 01, #97): `locais_geo` virou marcador — losango de 13 px num alvo de 44 px, do zoom de comarca (**10,25**) em diante, **73 pinos** (os 72 fóruns e a Sede em nível de endereço desde 17/12/2026, nenhum vazado; até a rodada 2, o de Águia Branca estava em `manual`); a dica traz nome, comarca e "posição aproximada", o pino abre o fórum e o fórum aberto nasce aceso; o cartão do fórum no painel e o losango acendem um ao outro (§5.5), e o município do inset responde ao mesmo gesto do polígono grande (comarca quando tem, `/municipio/{ibge}` quando não). Régua: `tests/medicoes/pinos.mjs` | `apps/web/app/Actions/ListarComarcas.php`, `apps/web/resources/js/mapa.js`, `apps/web/tests/Feature/MapaPinosTest.php`, `tests/medicoes/pinos.mjs` |
| **Sede no mapa e espelho painel ↔ mapa** (ideia 01, #104): a Sede é local e não tem polígono, então ganhou **pino próprio** — brasão de 22 px, fundo `--mapa-ink` com anel da cor do fundo (cheio teal sumia dentro do disco da comarca), glifo de frontão e colunas, no mesmo alvo de 44 px e com `zIndexOffset` para não ficar sob o losango de 13 px do fórum; o endereço oficial da Sede (Rua Desembargador Homero Mafra, 60) entra pelo seeder; `tipo` viaja no pino e é o navegador que escolhe o desenho. Com coordenada em `locais_geo`, o mapa abre no **ponto** da Sede (`ZOOM_SEDE = 11.25`, zoom de bairro) na página da comarca, na do local e na busca que cai só nela; a faixa `.aviso-sede` fica de fallback para quando a coordenada falta. No painel, toda linha de comarca leva `data-ibge` e acende de uma vez o polígono no mapa, o município no recorte e a linha (`.espelho`) no hover **e no foco**, com o caminho de volta. Réguas: `tests/medicoes/sede.mjs` e `tests/medicoes/espelho.mjs` | `apps/web/app/Actions/ListarComarcas.php`, `apps/web/app/Http/Controllers/BuscaController.php`, `apps/web/resources/js/mapa.js`, `apps/web/resources/views/inicio.blade.php`, `apps/web/tests/Feature/MapaSedeTest.php`, `apps/web/tests/Feature/MapaEspelhoTest.php`, `tests/medicoes/sede.mjs`, `tests/medicoes/espelho.mjs` |
| **Alvos de pino, coluna de contatos e marca** (14/12/2026, fecha a revisão do mapa): apontar o Fórum Cível abria a dica da **Sede** — o alvo de 44 px do brasão desviado continuava no ponto antigo, por cima do vizinho. Agora cada pino mede o vizinho mais próximo e encolhe o alvo até caber entre os dois (`--alvo-raio` de 11 a 22 px, ponteiro no `::after` com `pointer-events`, e o terceiro `.pino` para vencer o `.leaflet-marker-icon.leaflet-interactive` do Leaflet); sozinho, o pino mantém os 44 px. A **haste** que ligava o brasão desviado ao ponto exato saiu: atravessava o losango do Cível e lia como ligação entre os dois. O rótulo **"contatos"** centra no centro da coluna de 20 px (`--col-contatos`), não na borda da linha — centro 1267 nos dois; a marca alinha logo, "Ramal" e "Ramais e contatos do Espírito Santo" na mesma linha média (subtítulo com `line-height: 1`); o título do recorte centra; e a Sede deixa de dizer "0 fóruns" na lista por distância. Medido por hit-test em quatro zooms (10,5 · 11 · 12 · 13): nenhum pino respondendo pelo vizinho | `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `apps/web/resources/views/inicio.blade.php`, `apps/web/resources/views/layouts/consulta.blade.php` |
| **"Perto de mim" por fórum, Sede fora da lista e GPS no CEP** (14/12/2026, ideia 20): o `/?cep=` deixou de ordenar comarcas e passou a devolver **cinco fóruns** — os da comarca do usuário primeiro, depois os mais próximos (ação `ForunsPorDistancia`, que aposenta `ComarcasPorDistancia`); cada linha diz `Comarca de X · N km · posição aproximada` e leva o número 1..5. O mapa **numera os mesmos cinco** (`data-numero` no pino, selo de 15 px **fora** do losango: o losango é um quadrado rotacionado em 45° e número girado a 9 px não se lê) e abre enquadrado no **ponto + os cinco** — sem isso o número nunca aparecia, porque os pinos só existem a partir de `ZOOM_PINOS` (10,25) e o estado inteiro abre em 7,75; medido em 12,75. O **espelho** funciona nos dois sentidos (linha → pino acende e abre a dica; pino → linha acende): `bringToFront()` não existe em `L.Marker`, é método de vetor, e a exceção matava o `openTooltip` — o método saiu. A **Sede saiu da lista de comarcas** (o resumo diz "69 comarcas"; ela continua na sidebar e no brasão do mapa) e o **"Perto de mim" saiu do mapa** para a linha do CEP, como "usar minha localização"; sem JavaScript ou sem geolocalização, só o CEP aparece. O recorte da Grande Vitória ficou 112×208 a 16 px do pé (`bottom: 92` existia por causa da pílula que saiu) — **substituído na revisão do recorte (linha abaixo): 160×264 a 36 px do pé**. Medido no navegador: lista com 5 linhas numeradas, 71 marcadores no mapa com 5 numerados, `::after` do selo em 28 px/5 px com 15 px de lado, hover da linha 2 abrindo "Fórum Criminal · Vitória · posição aproximada", e 164 testes verdes | `apps/web/app/Actions/ForunsPorDistancia.php`, `apps/web/app/Http/Controllers/InicioController.php`, `apps/web/resources/views/inicio.blade.php`, `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `apps/web/resources/js/perto.js`, `apps/web/tests/Feature/{MapaPorCepTest,ComarcasTest,HierarquiaTest,MapaEspelhoTest}.php` |
| **Recorte sem corte, dica medida e GPS na linha do CEP** (14/12/2026, revisão da fatia da ideia 20): o recorte da Grande Vitória passou de 112×208 para **160×264** — 16 px do rail e **36** do pé, porque o crédito do IBGE (21 px de altura a 6 px do pé) cobria a borda de baixo do cartão; o título "GRANDE VITÓRIA" fica em **uma linha** (`white-space: nowrap`, 100 px em 142) e `#inset-mapa` passou a `overflow: visible`. As dicas do recorte escolhem a direção com a **caixa medida no DOM** (91×35 px em "Cariacica · 137 contatos", não a estimativa de 76 px que o código supunha) e o **centroide do polígono** (`getCenter()`, que é onde o Leaflet ancora a dica, não o centro da *bounding box*): a primeira direção que cabe em `top` → `bottom` → `right` → `left` — Fundão desce, Vitória abre à esquerda, as outras cinco ficam em cima (folga mínima 1 px; antes Guarapari saía 25 px e Fundão 6 px). O **GPS saiu da terceira linha** e virou o quadrado de mira ao lado do campo: CEP, "Ver distâncias" e GPS na **mesma linha**, alvo de 34 px (44 no toque), `hidden` sem JavaScript; com GPS aplicado fica "distâncias a partir de você · limpar" e "Localizando…" sai em tom neutro (não no vermelho de erro). A régua `enquadramento.mjs` passou a cobrar 160×264, pé 36, crédito fora do cartão, a linha do CEP alinhada e o alvo do GPS. Pinos numerados revisados no celular (390×844, dsf 3, `?lat=-20.320&lon=-40.340`): 5 selos de 15 px legíveis, sem sobreposição entre si nem com o losango vizinho, nenhum cortado pela folha, pelo crédito ou pela borda. 164 testes verdes | `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `apps/web/resources/js/perto.js`, `apps/web/resources/views/inicio.blade.php`, `tests/medicoes/enquadramento.mjs` |
| **Navegação, contagens e simetria dos painéis** (14/12/2026): o resumo de Comarcas passou a **"69 comarcas · 1.516 contatos"** (`ListarComarcas` soma os contatos das comarcas; 1.802 é a base inteira e inclui 286 da Sede); a Sede perdeu a trilha com "Comarcas" e não mostra botão de voltar (não tem painel anterior), enquanto unidade da Sede volta para ela; todos os painéis do mapa usam o mesmo olho "Espírito Santo" e a linha de chave virou tipo · IBGE (sem `MUN####` visível — a chave segue interna, nas rotas e na API); `<x-voltar>` (link para o dono, nunca `history.back()`) e `<x-voltar-topo>` (âncora `#painel-mapa` + `voltar-topo.js`, que esconde quando o painel não rola e rola suave com foco no título) entraram em comarca, local, contato, busca, úteis, município, início e favoritos; Favoritos ganhou "Ver sede" no vazio e no rodapé da lista; a topbar virou grid de três colunas em ≥1024 px e o subtítulo da marca subiu de 11,5 para 12,5 px. Medido em 1440×900 e 390×844; 166 testes verdes | `apps/web/app/Actions/ListarComarcas.php`, `apps/web/resources/views/components/{voltar,voltar-topo}.blade.php`, `apps/web/resources/js/voltar-topo.js`, `apps/web/resources/views/{inicio,comarca,local,contato,busca,uteis,municipio,favoritos}.blade.php`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{ComarcasTest,LocalTest,FavoritosTest}.php` |
| **Quatro melhorias e simetria global** (14/12/2026): **marca final** `Ramal` + `Contatos do Judiciário do Espírito Santo` (título `Ramal · contatos do Judiciário do Espírito Santo`, rodapés das fichas e telas legadas iguais); **"Voltar ao topo"** também em `/telefones`, `/whatsapp`, `/emails` e `/ramais` (`<x-voltar-topo alvo="topo-folha" />`, `#topo-folha` na folha, `scroll-margin-top` 68/122 px, tinta verde sobre o creme); **teclado na busca** (`resources/js/busca.js`: ↑/↓ percorrem resultados, `Home`/`End` vão aos extremos, `Esc` limpa no campo ou volta ao campo com o texto selecionado; lembrete `.busca-atalhos` some no toque); **"Copiar link"** em comarca e local (`data-copiar` + `copiar.js`, `min-width: 104px` para o rótulo não encolher; ícone `link` novo); **ficha A4 de fórum e Sede** (`ObterLocal::fichaDoLocal()`, contatos diretos + árvore na ordem do catálogo, folhas sem canal declaradas, sem cabeçalho vazio em unidade intermediária; fórum de teste 41 blocos/81 linhas em 3 páginas A4, Sede 166 blocos/286 linhas, zero estouro de largura em 688 px); **simetria global** com tokens `--raio-painel`, `--espaco-painel`, `--padding-painel` e `--gutter` em topbar (padding 0 28), painel (424×788 em x 988), folha (960 px) e favoritos, todos abrindo em y 84 em 1440×900; cabeçalho de comarca/local em duas linhas (olho + ações; título inteiro) para "Sede Administrativa" caber em uma linha; folha legada com raio 16 px; zero overflow horizontal em 390×844. Medido no navegador (teclado, cópia, `Page.printToPDF` em A4, mobile); **168 testes / 1.131 asserções verdes**, Pint `passed`, PHPStan 0 erros | `apps/web/app/Actions/ObterLocal.php`, `apps/web/resources/js/{busca,voltar-topo}.js`, `apps/web/resources/views/{local,comarca,ramais,lista-contatos,lista-contatos-impressao,busca}.blade.php`, `apps/web/resources/views/components/{voltar-topo,icone}.blade.php`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{FichaImpressaoTest,BuscaTelaTest,ComarcasTest,LocalTest,RamaisTest,ListagemContatosTest,HierarquiaTest}.php` |
| **Painéis sem "Espírito Santo", setor do contato, favoritos e comarca de um só fórum** (14/12/2026): saiu o olho `ESPÍRITO SANTO` de todos os painéis (início, busca, úteis, município, local e comarca) — o estado é o mesmo em toda a base e o título/trilha já dizem o lugar; no local as ações ficaram **copiar link → imprimir → estrela**, com títulos "Copiar link", "Imprimir/Salvar PDF" e "Salvar nos favoritos" (o `aria-label` da estrela trocou "Guardar" por "Salvar" no Blade e no `favoritos.js`); a **trilha** quebra em duas linhas em vez de cortar (`max-width: 24ch`, `nowrap` e `ellipsis` saíram; `min-width: 0` e `overflow-wrap: anywhere` entraram; o elo sem destino é `<span class="trilha-texto">`); a ficha do contato mostra o **setor** entre o título (unidade) e o tipo (`<p class="contato-setor">setor · Nome</p>` com link para `/local/{unidade}#{setor}`) e o `contato-dono a` sublinha as duas linhas do título com `text-decoration` e não só a última; em **Favoritos** "fórum" virou **"fórum/órgão"** (ajuda, vazio e `tipo` em `ResolverFavoritos`), e "Ver comarcas"/"Ver sede" ficaram como estavam; comarca com **um só fórum ativo** responde **302** para a página do fórum (`ComarcaController`, contagem em `ObterLocal::comarca()` e `ObterContato` com o mesmo recorte de `ObterComarca`: fórum ativo de local ativo), o painel de seleção só existe com 2+ ou 0 fóruns, o elo da comarca deixa de linkar e o "voltar" do fórum vai para as comarcas — com 2+ fóruns o voltar segue para `comarca · Nome`. **Comarca não favorita**: o favorito é de nó (fórum/órgão, unidade, setor) e a comarca é agrupamento/rota de passagem — com um fórum ela nem tem tela própria; o teste cobre 302, trilha sem link e os dois caminhos de voltar. 171 testes / 1.155 asserções verdes; medido no navegador em 1440×950 e 390×844 (zero overflow, trilha quebrada em 2 linhas) | `apps/web/app/Actions/{ObterLocal,ObterContato,ResolverFavoritos}.php`, `apps/web/app/Http/Controllers/ComarcaController.php`, `apps/web/resources/views/{inicio,busca,uteis,municipio,local,comarca,contato,favoritos}.blade.php`, `apps/web/resources/views/components/favorito.blade.php`, `apps/web/resources/js/favoritos.js`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{ComarcasTest,LocalTest,ContatoTest,FavoritosTest,FichaImpressaoTest}.php` |
| **Cabeçalhos, trilha, setor, Comarcas, inset e topbar** (15/12/2026): *(cabeçalho do local/comarca superado na linha seguinte: ações abaixo do rótulo)* o título do local/comarca voltou para dentro de `.cabeca-linha`, antes das ações — divide a linha quando cabe ("Fórum Cível", 127,3 px + 186,6 px de ações em 378 px úteis, centros 205 px) e, quando o nome é longo, quebra acima dos botões (nunca abaixo; "Fórum Desembargador Antônio José Miguel Feu Rosa" em duas linhas, ações alinhadas à direita, vão de 8 px); `.cabeca-local`/`.cabeca-comarca` com `gap: 4px`; `.trilha a` e `.trilha-texto` com `inline-flex` + `align-items: center` (texto dos elos no mesmo `y`: 156,25 px em 1440, 503,63 px em 390); `.contato-setor` em fluxo inline ("setor ·" e o link começam na mesma linha; o link só quebra na largura do painel, caixa de 30,8 px); "Comarcas" com `margin-top: -4px` (tinta a 24 px do topo e da esquerda) e lista 6 px acima (19 px de tinta entre a dica do CEP e `CONTATOS`); `.inset-titulo` de 9,5 para 11 px com `line-height: 1.3` (texto 110,9 px em 142, 15,5 px de folga de cada lado; card 160×264 e mapa intactos); `.marca-topo` sem padding lateral (logo em x 28 = calha das ações; 341,1 px de marca) e subtítulo oculto entre 1024 e 1319 px, voltando em 1320; 171 testes / 1.155 asserções verdes, `enquadramento.mjs` OK, zero overflow em 390×844:| `apps/web/resources/css/app.css`, `apps/web/resources/views/local.blade.php`, `apps/web/resources/views/comarca.blade.php` |
| **Ações abaixo do rótulo no cabeçalho do painel** (15/12/2026, noite): *(regra do cabeçalho superada na linha seguinte: as ações voltam para a linha do título quando cabem; no celular seguem abaixo do rótulo)* ordem pedida pelo dono — **título → rótulo → botões de ação → números**. `.cabeca-linha` saiu de `local.blade.php`/`comarca.blade.php` e do CSS; `.cabeca-acoes` ficou abaixo de `.local-meta`/`.comarca-chave`, alinhado à direita, com o `gap: 4px` do cabeçalho (o `h1` perde as margens do bloco). Medido em 1440×950: Sede h1 363×27 em y 107, rótulo em y 138, ações 187×32 em x 1187, y 157; comarca "Vitória" h1 378×27 em y 153, rótulo em y 184, ação 115×30 em x 1274, y 203; `FOR0005` com o nome em duas linhas (363×55 em y 189) mantém rótulo em y 248 e ações em y 267; em 390×844 a Sede mede ações 211×44 em x 162 e o cabeçalho fica sem overflow (docSW 390). O contato não mudou: a estrela segue ao lado do dono (`.cabeca-dono`) e a fileira copiar/ligar/whatsapp/e-mail/compartilhar já fica abaixo do valor — não há `.cabeca-acoes` ali. `assertSeeInOrder` novo em `LocalTest` e `ComarcasTest`; 171 testes / 1.157 asserções verdes, Pint `passed`, PHPStan 0 erros | `apps/web/resources/views/{local,comarca}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{LocalTest,ComarcasTest}.php` |
| **Ações na linha do título quando cabem** (15/12/2026, noite): título e rótulo agora ficam em `.cabeca-titulo` (coluna à esquerda) e `.cabeca-acoes` divide a linha do título quando a largura intrínseca do bloco + ações cabe — puro `flex-wrap`, sem JS. Em 1440×950: **Fórum Cível** (127 + 8 + 187 ≤ 378) e **Vitória** (150 + 8 + 115 ≤ 378) ficam com as ações na linha do título e o cabeçalho cai de 82 para **46 px**; **Sede** (222 + 8 + 187 > 378) e nomes longos (`FOR0005`, duas linhas) continuam empilhados (título → rótulo → ações à direita, 82 e 110 px). Em ≤767 px o cabeçalho força coluna (alvos de 44 px), com o `h1` sem a margem de 6 px do celular (Sede: 92 px, h1 y 430, rótulo y 459, ações 211×44 y 478; `docSW` 390). Favoritar na ficha do contato continua guardando a **unidade** (o dono), não o setor — `data-favorito` da unidade em `ContatoTest`; a estrela segue ao lado do título e a fileira de ações abaixo do valor. **171 testes / 1.159 asserções** verdes, PHPStan 0 erros, `npm run build` OK | `apps/web/resources/views/{local,comarca}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/ContatoTest.php` |
| **"Úteis" no rail, logo abaixo de "Telefones"** (15/12/2026): o rail passa a ter **seis destinos** — Comarcas · Sede · Telefones · Úteis · Ramais · Favoritos — *(hoje quatro: Telefones e Ramais saíram em 18/12/2026)*, e `/uteis` acende "Úteis" em vez de "Telefones" (a listagem por canal continua com Telefones aceso). O rótulo "Telefones" não anunciava a aba Úteis, e a lista só aparecia no atalho do fim do painel de Comarcas; o item novo tem ícone próprio em `x-icone` (**fone de atendimento**, distinto do bocal de Telefones) e entra também na gaveta do celular, que usa o mesmo `$destinos`. Em janela baixa o rail rola em silêncio (`overflow-y:auto`, sem barra) para o pé com Gestão não ser cortado. Medido: 6 itens de 56 px, `Úteis` ativo em `/uteis`, Gestão dentro do rail a 420 px de altura | `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/views/components/icone.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/UteisTest.php` |
| **Painel de Úteis com ações, número-link e ícone novo** (15/12/2026): o painel de `/uteis` perdeu o "voltar" — é destino do rail, não filha de Comarcas — e ganhou o cabeçalho das outras consultas, com `.cabeca-acoes` de **copiar link**, **Imprimir/Salvar PDF** (`window.print()`) e **favoritar a página** (`data-favorito="UTEIS"`). O número real virou **link `tel:` no próprio valor** (`.util-valor-link`), com a cópia fora do link e sem o "discar" só do celular; `.util-fim` no celular subiu de 46% para 52% porque o número quebrava em duas linhas. `ResolverFavoritos` ganhou `CHAVE_UTEIS = 'UTEIS'` — favorito de lugar, tipo `lista`, contexto "Espírito Santo", sem contagem —, e `/favoritos` cita "Telefones úteis". O ícone do rail virou **bocal pequeno com interrogação** (`non-scaling-stroke` no bocal). A gaveta do celular passou a ficar acima do painel do mapa (`z-index` 600 > 500) e o `.toast` em 560. Medido: cabeçalho 378×109 em 1440×950 (3 ações, 0 "voltar"), celular sem overflow (390) e números em uma linha; **176 testes / 1.190 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/resources/views/{uteis,favoritos,components/icone}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/app/Actions/ResolverFavoritos.php`, `apps/web/tests/Feature/{UteisTest,FavoritosTest}.php` |
| **Ajustes do painel de Úteis: números agrupados, mascarado que copia, ícone "i" e respiro das ações** (15/12/2026, terceira rodada): `ListarUteis` passou a devolver `grupos` além de `itens`, e o painel mostra **uma linha por nome** — Escola de formação com 2 números, Previdência (perícia) com 3 —, cada número com a sua chave como âncora (`/uteis#UTL...`). O **número mascarado** (não disca) virou `<button class="util-valor util-valor-link util-valor-copia">` que copia com aviso "Número copiado" no toast de `resources/js/aviso.js` (extraído de `compartilhar.js`), enquanto o real segue `tel:` com a pílula fora do link. `.cabeca-uteis` ganhou `row-gap: 12px` (antes 4 px, botões colados no rótulo de duas linhas). O ícone do rail virou **círculo com "i"** (`r="8.7"`, haste 1,9, ponto 2,6) — depois do bocal + "?" lido como fone com interrogação solta. Título confirmado **"Telefones úteis"** (caixa de frase). Medido: cabeçalho 378×117, gap rótulo→ações 12 px, 8 linhas/11 números em 1440×950, clique copia `(27) 3232-XXXX` com toast, celular 390 sem overflow; **177 testes / 1.201 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/app/Actions/ListarUteis.php`, `apps/web/app/Http/Controllers/UteisController.php`, `apps/web/resources/views/uteis.blade.php`, `apps/web/resources/views/components/icone.blade.php`, `apps/web/resources/css/app.css`, `apps/web/resources/js/{aviso,copiar,compartilhar}.js`, `apps/web/tests/Feature/UteisTest.php` |
| **Lista de Úteis igual à de contatos do local e ícone de telefone** (15/12/2026, quarta rodada): cada número é uma **linha de contato da Sede** — ícone em quadrado, **número em mono como título**, `tipo · nome` embaixo ("Telefone · Escola de formação") e a pílula "copiar" à direita, sem a seta `›` (na Sede ela abre a ficha; aqui não teria destino). `ListarUteis` voltou a devolver só `itens`: **11 linhas, uma por número**, com o `id` da chave na linha (`/uteis#UTL...`); "Escola de formação" e "Previdência (perícia)" repetem só no subtítulo. O mascarado segue botão que copia (herdando `.contato-valor`, com a classe própria `.util-valor-copia`), a pílula repete a ação e o real segue `tel:` no valor. O ícone do rail virou **círculo com fone** (`circle r="9.1"` + handset do Lucide em `translate(6.46 6.5) scale(.46)`, `vector-effect="non-scaling-stroke"`): o círculo com "i" não dizia telefone e o mesa (barra + trapézio) lia como impressora. A impressão esconde as pílulas; no celular valor e pílula têm 44 px de alvo. Medido: linha 47–48 px nas mesmas caixas da Sede (ícone 28×28, valor 112×18 em x 1049, pílula 59×30 em x 1330), 11 linhas/11 números, clique copia `(27) 3232-XXXX` com toast, 390 sem overflow; **177 testes / 1.203 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/app/Actions/ListarUteis.php`, `apps/web/app/Http/Controllers/UteisController.php`, `apps/web/resources/views/uteis.blade.php`, `apps/web/resources/views/components/icone.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/UteisTest.php` |
| **"Úteis" no rail com ícone de telefone de disco** (15/12/2026, quinta rodada): o círculo com fone da quarta rodada virou **telefone de disco** — monofone com as duas conchas, base arredondada e disco central (`M6.8 4.1h10.4…`, `<rect x="3.3" y="12.4" width="17.4" height="7.5" rx="2">`, `<circle cx="12" cy="16.15" r="2.55">`). Candidatos testados no rail (Playwright, 3×, escuro e claro): o casco em arco lia como maleta e o disco com ponto central como câmera; o telefone de disco com base retangular e disco vazado leu como aparelho de mesa clássico e se separa do bocal solto de "Telefones". Só o `@case('uteis')` do `x-icone` mudou (só Blade, sem CSS/JS novo): o glifo aparece **2×** no HTML servido (`/uteis`: rail e gaveta) e **0×** o anel antigo `r="9.1"`; mede 22×22 px em x 20,5, y 246,97, traço 1,7, e a gaveta do celular (390×844) segue sem overflow. **177 testes / 1.203 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0 | `apps/web/resources/views/components/icone.blade.php`, `docs/v3-interface.md`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **Nome do serviço com presença na linha de Úteis** (15/12/2026, sexta rodada): cada uma das 11 linhas perdeu o prefixo repetido "Telefone ·" — todos os itens são `tipo = Telefone` — e o subtítulo passou a mostrar só o **nome do serviço** em `.util-nome` (12 px, peso 500, cor do texto), abaixo do número (mono 13 px/500) e acima da fonte (9,5 px). O nome agora distingue as linhas repetidas (Escola de formação 2×, Previdência (perícia) 3×) sem criar seção nem dropdown. Medido no Playwright: 11 `.util-nome`, 0 "Telefone ·"; linha de 47–48 para 49,3–50,3 px no desktop e de 74 para 75,8–76,8 px no celular (390 sem overflow); no papel o nome sai em `#111` e a pílula de copiar segue oculta. **177 testes / 1.204 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/resources/views/uteis.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/UteisTest.php`, `docs/v3-interface.md`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **Título de Úteis no tom suave e títulos do painel simétricos** (15/12/2026, sétima rodada): na aba "Telefones úteis" o número e o subtítulo deixaram de ter a mesma cor — o valor segue em `--text` (mono 13 px/500) e o nome do serviço passou para `--text-muted` (12 px/500, contraste 6,53:1 no escuro e 6,41:1 no claro); no papel o nome sai em `#475569` e o valor em `#111`. Os títulos que abrem o painel — Comarcas, Sede, Telefones úteis e Busca — ganharam a classe `cabeca-topo` no `<header>` (não em `:first-child`, porque no celular o `.puxador` é o primeiro filho) com `margin-top: -4px`: a caixa do `h1` fica em y 19 e a tinta a 24 px da borda superior, igual aos 24 px da esquerda (medido em 1440×950); `.cabeca-municipio h1` perdeu a margem de 8 px para acompanhar comarca e local. **177 testes / 1.204 asserções** verdes, Pint `passed`, privacidade 0, `npm run build` OK | `apps/web/resources/css/app.css`, `apps/web/resources/views/{inicio,uteis,busca,local}.blade.php`, `docs/v3-interface.md`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **Serviço de Úteis favoritável e ícone de telefone de disco redesenhado** (15/12/2026, oitava rodada): cada subtítulo de `/uteis` virou um local/setor favoritável — `TelefoneUtil::chaveDoGrupo()` deriva `UTEIS-<slug do nome>` (ex.: `UTEIS-ESCOLA-DE-FORMACAO`), `ListarUteis` devolve `grupo` por linha e a estrela fica ao lado do nome do serviço, repetida nas linhas do mesmo grupo e sincronizada pelo `favoritos.js` (11 estrelas para 8 serviços). `ResolverFavoritos` resolve o grupo como `setor`, contexto "Telefones úteis", contagem de números e âncora do primeiro (`/uteis#UTL...`); a página continua favorita à parte (`UTEIS`). O ícone do rail trocou o aparelho de base retangular pelo desenho das duas referências recebidas (escolhida a mais limpa): monofone em arco, base em sino e um anel de disco, com vão visível entre fone e base a 22 px. Medido em 1440×950 e 390×844: linhas de Úteis seguem 49,3–50,3 px e 75,8–76,8 px; estrela 22 px no desktop (alvo de 32 px pelo pseudo-elemento) e 44 px no celular (a caixa real do botão, com margem vertical negativa que mantém a linha em 75,8–76,8 px), sem overflow; **179 testes / 1.220 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/app/Models/TelefoneUtil.php`, `apps/web/app/Actions/{ListarUteis,ResolverFavoritos}.php`, `apps/web/resources/views/{uteis,favoritos,components/icone}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{UteisTest,FavoritosTest}.php`, `docs/medicao-do-mapa.md` |
| **Úteis agrupada por serviço e ícone do rail no tamanho dos vizinhos** (15/12/2026, nona rodada): `ListarUteis` passou a devolver `grupos` e o painel de `/uteis` virou **um grupo por serviço** — cabeçalho com `<h3 class="util-nome">` (13 px/500), contagem só quando há 2+ números e **uma** estrela de favorito por serviço, seguido de uma linha por número (ícone, número em mono e pílula "copiar", com o `id` da chave na linha); saíram o `.util-sub` e a estrela repetida em cada linha (8 estrelas de serviço + a da página, antes 12). O serviço continua favoritável via `UTEIS-<slug>` (`ResolverFavoritos`/`FavoritosTest` inalterados no comportamento); no papel as estrelas do grupo ficam ocultas e o fio entre grupos escurece. O ícone do rail **não trocou de desenho**: monofone em arco com `scale(1.22)` e `vector-effect="non-scaling-stroke"` sobre base retangular 16,4×7,9 (`rx="2,5"`) e disco `r="2,4"`; a tinta foi de 15,6×17,3 para **19×18,1 unidades** (17,4×16,6 px na caixa de 22 px), igual aos vizinhos. Medido em 1440×950 e 390×844: cabeçalho de grupo 44 px (56 px no celular, estrela 44×44), linhas 44–45 px (58–59 px), 422/422 e 388/388 sem overflow; clicar na estrela grava `UTEIS-ESCOLA-DE-FORMACAO` e `/favoritos` resolve `setor · Telefones úteis · 2 contatos` → `/uteis#UTL0005`; **179 testes / 1.225 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/app/Actions/ListarUteis.php`, `apps/web/app/Http/Controllers/UteisController.php`, `apps/web/resources/views/{uteis,components/icone}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/UteisTest.php`, `docs/{v3-interface,plano-v3,medicao-do-mapa}.md` |
| **Úteis com fone de chamada no rail, linha centrada e notas de rodapé fora** (15/12/2026, décima rodada): o `@case('uteis')` do `x-icone` deixou o telefone de disco e virou **fone com duas ondas de chamada** (paths `M13.832 16.568…`, `M14.05 2a9 9…`, `M14.05 6A5 5…`; tinta 20×20 unidades em x 2–22, y 2–22, 2× no HTML servido: rail e gaveta). Na `.linha-util`, `align-items: center` e `.linha-util .contato-icone { margin-top: 0 }` põem ícone, número e pílula no mesmo centro vertical (o número subia 6,5 px no desktop; o ícone subia 7 px no celular). Saíram as duas notas de rodapé do painel ("Nenhum destes números tem documento de origem — sem selo de procedência." e "11 números mascarados na demonstração: o X não disca."), com `.uteis-nota` do CSS, `$mascarados`/`$semFonte` do controller e as chaves `mascarados`/`sem_fonte` de `ListarUteis`; `UteisTest` afirma a ausência das notas. Medido em 1440×950 e 390×844: centros em y 316,6 (desktop) e 667,7 (celular) para ícone, número e pílula; linhas seguem 44 px e 58 px, sem overflow (422/422 e 388/388); **179 testes / 1.226 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, build OK | `apps/web/resources/views/{uteis,components/icone}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/app/Actions/ListarUteis.php`, `apps/web/app/Http/Controllers/UteisController.php`, `apps/web/tests/Feature/UteisTest.php`, `docs/{v3-interface,plano-v3,medicao-do-mapa}.md` |

| **Busca paginada, rail de seis destinos e cabeçalho no celular** (16/12/2026, #125): `/busca` passou a consultar o conjunto inteiro, contar por tipo, filtrar por `?tipo=` (lista fechada; valor inválido vale como todos) e paginar de 20 em 20 na tela com `?pagina=`, "Mostrando X–Y de N" e anterior/próxima — a API segue no teto de 20. O rail perdeu "Gestão · em breve" e ficou com seus seis destinos *(hoje quatro — ver linha de 18/12/2026)*; a comarca no celular mostra as três métricas em três colunas; Favoritos ganhou "Ver telefones úteis"; o ícone de Úteis encolheu para a tinta de Telefones (16,2 × 16,2); e o cabeçalho do painel mantém as ações ao lado do título quando cabem, em vez de sempre empilhar. Quatro usos de `--accent-soft` (token inexistente) viraram `--accent`/`--accent-hover`. Medido em 1440×900 e 390×844; **181 testes / 1.254 asserções** verdes, Pint, PHPStan 0, privacidade 0 | `apps/web/app/Http/Controllers/BuscaController.php`, `apps/web/resources/css/app.css`, `apps/web/resources/views/busca.blade.php`, `apps/web/resources/views/favoritos.blade.php`, `apps/web/resources/views/components/icone.blade.php`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/tests/Feature/BuscaTelaTest.php`, `apps/web/tests/Feature/FavoritosTest.php` |
| **Mapa nome→chave do comparador** (issue #43): `GET /api/v1/locais` com `comarca` (`MUN####`) e `tipo` (`FORUM`/`SEDE`), os 73 locais na ordem do catálogo com a Sede (`MUN0000`) primeiro, `nos` de primeiro nível e o total de `contatos` | `apps/web/app/Actions/ListarLocais.php`, `apps/web/tests/Feature/LocaisTest.php` |
| **Nós de um local para o comparador** (issue #43): `GET /api/v1/locais/{chave}/nos` com os nós de primeiro nível ativos na ordem do catálogo, `contatos` por subárvore e `contatos_sem_no` — o bloco sem título do catálogo, que o v2 chamava de "Atendimento geral" | `apps/web/app/Actions/ListarNosDoLocal.php`, `apps/web/tests/Feature/NosDoLocalTest.php` |
| **Escopo e autorização por nó** (item 3): `EscopoResolvido` calculado uma vez por requisição, `DiretorioPolicy`, `Contato::editaveisPor()`, `ConcederAcesso`/`RevogarAcesso` com chave validada e `auditoria` das tabelas do app | `apps/web/app/Escopo`, `apps/web/app/Policies`, `apps/web/app/Actions`, `apps/web/tests/Feature/EscopoTest.php` |
| **Ícone da aba com a marca sobre o bloco teal** (16/12/2026): a aba do browser ganhou favicon — o R com o ponto do ramal em tinta escura sobre o bloco arredondado teal do acento (o par `--on-accent`/`--accent`, contraste 10,06:1), em SVG (`favicon.svg`), ICO com 16/32/48 (`favicon.ico`, o que o browser pede sozinho) e PNG de 180 px para a tela inicial do iOS (`apple-touch-icon.png`); o `head` de `layouts/consulta.blade.php` anuncia os três e a folha A4 repete o SVG. O SVG não herda `currentColor` (é carregado como imagem), por isso as cores são fixas; o bloco mantém o R legível em aba clara e escura | `apps/web/public/favicon.svg`, `apps/web/public/favicon.ico`, `apps/web/public/apple-touch-icon.png`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/tests/Feature/FaviconTest.php` |
| **Busca na gaveta do celular e descritor da marca até 1319 px** (16/12/2026): a topbar do mapa esconde o campo de busca abaixo de 768 px para ficar em uma linha só, e a gaveta não tinha porta para `/busca`; a gaveta ganhou um formulário no topo (campo 203×44, botão 44×44, `role="search"`) que envia `?q=` para a busca e atende todas as rotas. Em 768–1023 o descritor da marca (341 px) roubava largura da busca e cortava o placeholder (sobra −26 px em 768, correta só a partir de 795); a regra que já o escondia em 1024–1319 vale agora de 768 a 1319 (sobra 217 px em 768) e o texto volta em ≥1320. Medido em 768, 790, 794, 795, 1024, 1319, 1320 e 1440; **186 testes / 1.279 asserções** verdes, Pint, PHPStan 0, privacidade 0 | `apps/web/resources/css/app.css`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/tests/Feature/HierarquiaTest.php`, `docs/{v3-interface,medicao-do-mapa}.md` |
| **Rail aceso até a ficha do contato e foco preso na gaveta** (16/12/2026): Comarcas fica aceso em `/`, `/comarca/*`, `/local/*`, `/contato/*` e `/municipio/*` — exceto tudo o que pertence à Sede (`/local/MUN0000`, a página de uma unidade da Sede como `/local/UNI0660` e a ficha de contato da Sede, do próprio local, de unidade ou de setor), que mantém Sede aceso pelo `comarca` nulo do dono; `/busca` segue sem item aceso; a gaveta do celular virou diálogo com foco gerenciado (`resources/js/navegacao.js`, Alpine `navegacao`): abrir foca o diálogo (`tabindex="-1"`), Tab e Shift+Tab circulam pelos nove controles (campo, Buscar, seis destinos, Fechar) e Esc ou Fechar devolvem o foco ao botão de menu. Medido em 390×844 e nas rotas reais (Vitória, `/local/FOR0001`, `/local/UNI0001`, `/contato/C000003`, `/contato/C000918`, `/municipio/3205309`); **189 testes / 1.311 asserções** verdes, Pint, PHPStan 0, privacidade 0 | `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/js/{app,navegacao}.js`, `apps/web/tests/Feature/RailAtivoTest.php`, `docs/{v3-interface,medicao-do-mapa}.md` |
| **Tema claro refeito, hover sem pulo, pinos em nível de endereço e ficha com o setor no título** (17/12/2026): o bloco `[data-theme="light"]` foi refeito com paleta medida em WCAG 2.1 AA — fundo `#edf1f5`, texto `#101a24`, suave `#455b70`, acento `#0b6b62`, borda `#5e7690`, contorno da malha `#5f7a94`, preenchimento `#7d97b1` a 30% (o `#c2d1de` anterior dava `#e6ecf2` e sumia) — e o hover ganhou um véu único `--hover-bg: color-mix(in srgb, var(--text) 8%, transparent)`; `.botao-tema` e `.botao-menu` trocam borda e tinta para o acento. O hover do mapa e do pino **não rola mais o painel** (`scrollIntoView`/`espelharDisco` saíram do `mapa.js`; fica o realce de `.espelho`), e o `fillOpacity` do hover subiu de 0,32 para 0,40 (malha 0,30, foco 0,46) para aparecer no claro. A geocodificação em cascata (`db/geocodificar.py --melhorar`: Photon pelo nome, Photon/Nominatim pelo endereço, BrasilAPI pelo CEP, só dentro do polígono do município) levou os fóruns de 21 para 71 em nível de endereço — FOR0057 e FOR0071 pelo nó do OSM (prédio do fórum), FOR0068 na Praça Três Poderes (`manual`, vazado) — e a Sede fecha 73 de 73 locais com coordenada. Na ficha do contato, o título e a estrela passam a ser do **setor** (o dono mais específico), a unidade sobe para o fio da trilha e o "voltar" segue para `/local/{unidade}#{setor}`; `.contato-setor` saiu do Blade e do CSS. Medido: 73 pinos no payload (1 vazado; superado na rodada 2, 0 vazados), botão de tema indo de `#101a24`/`#5e7690` para `#0b6b62` no hover; **190 testes / 1.322 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, `npm run build` OK | `apps/web/resources/css/app.css`, `apps/web/resources/js/mapa.js`, `apps/web/app/Actions/ObterContato.php`, `apps/web/resources/views/contato.blade.php`, `db/geocodificar.py`, `apps/web/tests/Feature/{ContatoTest,FavoritosTest}.php` |
| **Hover que explica o botão de tema, rótulos do dono, discos no centroide e pinos corrigidos** (17/12/2026, rodada 2): o botão de tema ganhou dica `::after` no hover e no foco de teclado — "Mudar para o tema claro" / "Mudar para o tema escuro", trocada junto com `data-dica`, `aria-pressed` e o tema —, porque o sol/lua só sugere o estado e não diz a ação (medido: opacidade 0 → 1, `visibility` hidden → visible, caixa dentro da tela nos dois temas); **dica e caixa superadas no mesmo dia** — o texto passou a duas linhas com estado e ação (ver "Botão de tema: hover anterior e dica com estado e ação"). Os discos de comarca deixaram de usar a média dos vértices do maior anel (que em Nova Venécia e Iúna caía fora do município) e passaram ao **centroide de área**; quando ele cai fora de um polígono côncavo, o disco nasce no **ponto interior mais folgado** (Iúna) — 78 de 78 municípios com o centro dentro do próprio polígono. A geocodificação agora tenta **endereço antes do nome**, aceita só logradouro no Photon (`photon/rua`) e corrige `s/nº`: `FOR0002` (Fórum Criminal de Vitória) foi de `manual`/ponto velho para `Avenida Fernando Ferrari, 1000` em `-20.277345, -40.300166` (CEP do seed corrigido de `29015-160` para `29066-380`), e `FOR0068` (Águia Branca) virou `photon/rua` em `-18.982187, -40.739468`, fechando **73 de 73 locais em nível de endereço, 0 vazados**. Rótulos: "CONTATOS DO FÓRUM" na página do fórum, "CONTATOS DA SEDE" na Sede, e "OUTROS CONTATOS DO FÓRUM/DA UNIDADE/DO SETOR/DA SEDE" na ficha do contato. `npm ci` em `tests/acessibilidade` instalou o Playwright (já declarado no `package.json`) em `node_modules` e o gate WCAG passou; **191 testes / 1.333 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, `npm run build` OK | `apps/web/resources/css/app.css`, `apps/web/resources/js/tema.js`, `apps/web/resources/js/mapa.js`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/views/{local,contato}.blade.php`, `apps/web/app/Actions/ObterContato.php`, `apps/web/tests/Feature/{ContatoTest,LocalTest}.php`, `db/geocodificar.py`, `../diretorio-contatos-v2/seed_mascarado.json` |
| **Contatos do local recolhem num dropdown** (17/12/2026): o bloco do topo da página de fórum, sede e unidade ganhou o mesmo cabeçalho clicável dos setores — botão de 44 px com contagem e seta que gira, `aria-expanded`/`aria-controls` e `x-show` só nas linhas; recolher esconde os contatos, nunca a seção nem a contagem, e sem JS a lista aparece aberta. Medido em 1440×900 e 390×844 no fórum de 25 contatos (`FOR0002`): alvo de 44 px, rótulo no mesmo x do título de baixo (1011), 25 linhas somem com a contagem 25 à vista. **192 testes / 1.344 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, acessibilidade OK, `npm run build` OK | `apps/web/resources/views/local.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/LocalTest.php`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **Outros contatos, setores e hover do tema** (17/12/2026): a ficha do contato ganhou o mesmo cabeçalho recolhível do bloco do local em "outros contatos" (`#irmaos-lista`); os setores da unidade passaram a recolher de verdade — faltava o `x-show` no `.setor-corpo`, o botão só girava a seta; e o alternador de tema trocou o véu neutro por 12% do acento no fundo com o glifo girando (sol 45°, lua −20°), sem anel externo para não confundir com o foco *(hover revertido no mesmo dia — ver "Botão de tema: hover anterior e dica com estado e ação")*. Medido em 1440×900: setor de `UNI0046` (11 setores) `aria-expanded` true→false, corpo block→none, contagem visível; "outros contatos da unidade" em `C000012` idem; hover do tema 7,2:1 (escuro) e 5,3:1 (claro); "ver os 11 setores" abre 3→11 seções. **192 testes / 1.349 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, acessibilidade OK, `npm run build` OK | `apps/web/resources/views/contato.blade.php`, `apps/web/resources/views/local.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/ContatoTest.php`, `apps/web/tests/Feature/LocalTest.php`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **O corte de setores vira uma linha** (17/12/2026): o botão-pílula "ver os N setores" acima da lista deu lugar a `div.ver-todos-caixa > button.ver-todos` depois dos três setores visíveis — "ver os outros 8 setores" com seta para baixo e "mostrar os 3 primeiros" com seta para cima quando aberto; 44 px, hover de 13% do disco sem barrinha de seleção e `x-cloak` para não aparecer sem JS. Medido em `UNI0046` (11 setores): 3 seções visíveis + linha logo abaixo, clique 3→11 e de volta, alvo 44×363 px em 1440×900 e 44×356 px em 390×844; teclado com anel de 2 px para dentro. **192 testes / 1.353 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, acessibilidade OK, `npm run build` OK | `apps/web/resources/views/local.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/LocalTest.php`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md` |
| **Botão de tema: hover anterior e dica com estado e ação** (17/12/2026): o alternador voltou ao hover de antes da rodada do dia — borda e tinta no acento sobre o véu neutro (`var(--hover-bg)`), transição de 0,15 s, sem a mistura de 12% do acento, o giro do glifo (sol 45°, lua −20°) nem o `:active` que descia 1 px —, e só a dica mudou: o `::after` agora mostra o estado e a ação em duas linhas (`Tema escuro` / `Clique para mudar para o tema claro`, espelhadas em `data-dica` e trocadas com o tema), com `white-space: pre`. A `.topbar` subiu de `z-index: 50` para **550** (e `.pular`, para 560) porque o painel do mapa (500) cobria a segunda linha da dica. Medido em 1440×900: hover composto `rgb(34,46,63)` no escuro (acento 7,4:1) e `rgb(236,237,237)` no claro (5,4:1), glifo `transform: none`; dica 239×43,94 px no escuro (x 1173–1412, y 58–101,9) e 251×43,94 px no claro, inteira em 390×844 (x 123–374) e 320×700 (x 53–304), por cima do painel de Comarcas. `verificar-shas-citados.py --estrito` deixou de acusar os códigos numéricos do IBGE (o token precisa de ao menos uma letra `a-f`) e a declaração órfã de um SHA do v2 saiu de `.shas-citados`. **193 testes / 1.359 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, `npm run build` OK | `apps/web/resources/css/app.css`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/js/tema.js`, `apps/web/tests/Feature/TemaTest.php`, `scripts/verificar-shas-citados.py`, `.shas-citados`, `docs/{plano-v3,medicao-do-mapa}.md` |
| **E-mail do Fórum Cível (`FOR0001`) corrigido no seed e no manifesto** (18/12/2026): o catálogo de comarcas de junho/2026 (p. 7) traz `editais-civel-vitoria@exemplo.jus.br` para o Fórum Cível, mas o campo `email` do `FOR0001` no `FORUM.csv` e no seed carregava `vitoria@exemplo.jus.br` (o do Fórum Criminal); corrigido no CSV e no `seed_mascarado.json` (diretorio-contatos-v2#102), com os bancos SQLite da v2 e Postgres local da v3 alinhados. Contatos, nós, úteis e contagens não mudaram (1.807/856/11; 297 e-mails de contato, 296 confirmados). O manifesto `base-verificada.json` foi regerado em 18/12/2026 com os hashes novos; `reconciliar-catalogo.py` alinhou `papel` e o `--seed`, e o `verificar-schema.sql` trocou a fixture. 193 testes / 1.359 asserções verdes, DDL e privacidade OK | `README.md`, `docs/reconciliacao-2026-11-12.md`, `scripts/reconciliar-catalogo.py`, `db/verificar-schema.sql` |
| **Conferência exaustiva dos e-mails** (18/12/2026): `FORUM.csv`/seed corrigidos em **Prainha** (`vvelha@` → vazio), **Serra** (`serra@` → vazio), **Apiacá** (`apiaca@` → `varaunica-apiaca@`) e **Cachoeiro** (`cachoeiro@` → vazio), porque o catálogo só repete esses endereços em unidades, não no cabeçalho do fórum; `FOR0001` mantido. Contatos: `C001474` movido de `UNI0094` (Vila Velha) para `UNI0159` (Serra), `C001808` criado em `UNI0401` (1º Secretaria Inteligente, Cachoeiro) e seis duplicatas sem ocorrência no catálogo removidas (`C000677`, `C001593`, `C000685`, `C000691`, `C000698`, `C000702`). Resultado: **1.802 contatos**, 292 e-mails de contato (todos os 292 conferidos; 19 extras do Ofício), 856 nós e 0 e-mails de fórum divergentes. A conferência dos 72 cabeçalhos virou fixture versionada conferida pelo CI da v2 (`docs/catalogo-emails-foruns.json` + `scripts/verificar-emails-foruns.py`). Unidade e fórum deixam de repetir o e-mail institucional no topo quando ele já está na lista, e unidade não herda o e-mail do fórum; testes novos em `LocalTest`. Manifesto e `reconciliacao.json` regerados; 195 testes / 1.365 asserções | `apps/web/app/Actions/ObterLocal.php`, `apps/web/tests/Feature/LocalTest.php`, `apps/web/README.md`, `docs/reconciliacao-2026-11-12.md`, `.contagens`, `db/verificar-carga.sql`, `db/verificar-plano.sql`, `docs/paridade-contrato-v2.md`, `docs/paridade/esperado.json`, `scripts/reconciliar-catalogo.py` |
| **Contatos na ordem do catálogo** (18/12/2026): `scripts/ordenar-catalogo.py` passou a resolver o fórum pelo nó quando `contatos[*].forum` vem vazio (848 contatos de unidade), gravou os nós em pré-ordem (unidade, setores, próxima unidade) e ordenou os 1.802 contatos em blocos (fórum/Sede antes das unidades, cada unidade seguida dos seus setores, rótulo agrupado no primeiro lugar, `ordem` 1…n por bloco, `idx` regravado como posição global 0…1.801 da leitura), reproduzindo a leitura do catálogo no seed da v2 e no wireframe; `/api/contatos` da v2 passou a ordenar por `ordem_idx`, `Contato::naOrdemDoCatalogo` deixou de forçar `Geral` ao topo e segue só `ordem_num, ordem_idx, chave`. SQLite da v2 e Postgres local alinhados; `LocalTest`, contrato de paridade e docs corrigidos | `scripts/ordenar-catalogo.py`, `app.py` (v2), `apps/web/app/Models/Contato.php`, `apps/web/app/Actions/ObterLocal.php`, `apps/web/tests/Feature/LocalTest.php`, `docs/{plano-v3,medicao-do-mapa,paridade-contrato-v2}.md`, `docs/paridade/esperado.json`, `README.md` |
| **Sede: endereço oficial e pino no mapa** (18/12/2026): a carga SQL de teste (`db/carregar-seed.py`) aplicava o placeholder `Av. Exemplo, 1000` do seed congelado da v2 no lugar do endereço oficial do Palácio da Justiça (Rua Desembargador Homero Mafra, 60 - Enseada do Suá, Vitória/ES, CEP 29050-906), que o `DiretorioSeeder` já injetava; o loader passou a aplicar o mesmo endereço/CEP e `verificar-carga.sql` ganhou a invariante (21 no total). A Sede também ficava fora do CSV de geocodificação (`db/geocodificar.py` a excluía), então `locais_geo` tinha 72 de 73 locais e o mapa caía no aviso sem o ponto; o script passou a incluí-la pelo endereço oficial, o CSV foi de 72 para 73 linhas e `carregar-geo.py` gravou `MUN0000` (`-20.313999, -40.292297`, `endereco`, `nominatim/endereco`, 18/12/2026). Medido: `/local/MUN0000` mostra o endereço oficial e o CEP 29050-906, o payload traz 73 pinos (Sede `tipo=SEDE`) e o mapa abre em zoom 11,25 no ponto da Sede; `tests/medicoes/sede.mjs` voltou a passar (régua do brasão acertada para o CSS vigente, 22×22 e raio 7 px). 195 testes / 1.365 asserções verdes; DDL e carga com 21 invariantes | `db/carregar-seed.py`, `db/geocodificar.py`, `db/verificar-carga.sql`, `tests/medicoes/sede.mjs`, `db/README.md`, `docs/medicao-do-mapa.md` |
| **CEPs do Edifício Greenwich e catálogo da Sede conferido** (18/12/2026): as unidades `UNI0001` (Protocolo • Distribuição), `UNI0006` e `UNI0007` (5ª e 6ª Secretarias Unificadas), do Fórum Cível, estavam com `29000-000` no seed; o catálogo de comarcas (junho/2026) e o CSV da base trazem `29050-275` (Edifício Greenwich, Rua Desembargador Homero Mafra, 89, 11º andar) — corrigido no `seed_mascarado.json` (diretorio-contatos-v2#105) e no Postgres local, com as 21 invariantes de `verificar-carga.sql` passando. A Sede foi conferida de novo contra o volume de agosto/2026: 179 nós (177 nomes literais, "Sub Secretaria Geral" e "UCP" por grafia), 286 contatos (223 ramais + 63 telefones) com a contagem independente dos números do PDF fechando, e as 286 descrições iguais às do CSV (246 literais, 38 gabinetes mascarados em 30 gabinetes, UCP e Subsecretaria). Manifesto e `reconciliacao.json` regerados; `estado.sh` verde | `docs/reconciliacao-2026-11-12.md`, `README.md`, `.contagens`, `db/verificar-carga.sql`, `docs/paridade-contrato-v2.md` |
| **`MICRORREGIAO` conferida e CEP do Fórum Criminal mantido** (18/12/2026): a coluna `MICRORREGIAO` do CSV foi conferida contra o bloco de cada microrregião nas barras laterais do catálogo: 69 de 69 comarcas nos 10 blocos (em Central Sul a barra deixa em branco o nome de Apiacá ao lado do PÁG. 42 e grafa Atílo Vivacqua sem o segundo i; a comarca aparece no rodapé e a grafia do CSV foi mantida). O índice geral (p. 3) está uma página atrás das barras laterais a partir de Central Serrana. O CEP do Fórum Criminal (`FOR0002`, Avenida Fernando Ferrari, 1000, Mata da Praia) foi mantido em `29066-380`, confirmado pelo dono como o CEP real: o catálogo e o `FORUM.csv` trazem `29015-160`, divergência deliberada; a troca para `29015-160` em diretorio-contatos-v2#106 foi revertida em diretorio-contatos-v2#107, com SQLite e Postgres locais realinhados. Seed de volta ao hash `8bcec8ec…584c78`; manifesto e `reconciliacao.json` regerados | `docs/reconciliacao-2026-11-12.md`, `docs/plano-v3.md`, `docs/medicao-do-mapa.md`, `.contagens`, `README.md`, `db/verificar-carga.sql`, `docs/paridade-contrato-v2.md` |
| **Runbook com a contagem real de `locais_geo`** (18/12/2026): o passo 4 dizia 70 locais e o passo 5 esperava 69 · 73 · 856 · 1802 · 70 — números de 13/12/2026, anteriores à Sede no CSV e aos fóruns em nível de endereço; com o CSV em 73 linhas e `locais_geo` em 73, os dois passam a dizer 73 e o §3.7 do plano também (`73 linhas`). A issue #92 alinhou as contagens (1.802 contatos, 73 coordenadas) e o aceite do `/?cep=`, que desde 14/12/2026 devolve os cinco fóruns do "Perto de mim" | `README.md`, `docs/plano-v3.md` |
| **Telas de Telefones/WhatsApp/E-mails e de Ramais fora do rail; ficam as folhas A4** (18/12/2026): decisão do dono depois de comparar as duas línguas visuais — as telas eram tabela densa fora do wireframe e o seed de demonstração só mostrava `XXXX`. Saíram do rail (6 → **4 destinos**: Comarcas · Sede · Úteis · Favoritos), do código (as 7 rotas de tela, o request e a action de busca dos ramais, a view de lista, o CSS inline das duas telas) e dos atalhos da capa. Ficou o que sempre serviu: `/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao` e o novo `/ramais/impressao` (folha A4 de **21 páginas**, `tfoot` repetido em cada página, ordem numérica e aviso de demonstração), alcançados pelo bloco **"Folhas para imprimir"** em `/uteis`, que some na impressão da própria página *(desde 19/12/2026 o bloco saiu de `/uteis` e as folhas são alcançadas pela aba **Listas**, `/listas` — ver a linha da aba Listas)*. `GET /api/v1/contatos` fica. 191 testes / 1.351 asserções | `apps/web/app/Http/Controllers/{ListagemContatosController,RamaisController}.php`, `apps/web/app/Actions/ListarRamais.php`, `apps/web/resources/views/{ramais-impressao,lista-contatos-impressao,uteis,inicio}.blade.php`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/tests/Feature/{ListagemContatosTest,RamaisTest,RailAtivoTest,UteisTest}.php`, `tests/acessibilidade/acessibilidade.mjs` |
| **Atalho de "Telefones úteis" fora do rodapé do painel de Comarcas** (19/12/2026): o bloco `.atalhos-mapa` era sobra do bloco de três atalhos — um menu de uma opção só, apontando para destino fixo do rail ("Úteis", item próprio desde 15/12). Medido em 1440×950: o botão ficava em y 3.699, dentro de uma rolagem de 3.736 px, depois das 69 comarcas — 4,3 telas do painel; em 390×844, 3.659 de 3.780 px. Só aparecia sem rolagem com lista curta (Perto de mim), o que tornava a presença inconsistente. Saíram o bloco de `inicio.blade.php` e as regras `.atalhos-mapa*` de `app.css`; o painel fecha na lista e no "Voltar ao topo" (rolagem 60 px menor: 3.676 px em 1440×950 e 3.720 px em 390×844). O painel da Sede não ganhou atalho equivalente. Novo caso em `ComarcasTest`; **192 testes / 1.354 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/resources/views/inicio.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/ComarcasTest.php`, `docs/{v3-interface,plano-v3,plano-de-testes,auditoria-v3-vs-prototipo,medicao-do-mapa}.md` |
| **Aba Listas: as folhas A4 saem de `/uteis` e ganham destino próprio no rail** (19/12/2026): *(superado no mesmo dia — ver "Imprimir/Salvar PDF por canal no local")* o bloco "Folhas para imprimir" e o `@push('estilos')` saíram de `/uteis`; `/listas` (novo `ListasController` + `listas.blade.php`) virou o índice das quatro folhas A4 — Telefones (1.019), WhatsApp (47), E-mails (292) e Índice de ramais (444) — na ordem em que se imprimem, cada cartão `.folha-item` com ícone, uma linha do que a folha traz e a contagem do recorte inteiro em mono sobre "folha A4". O rail passa a **cinco destinos** — Comarcas · Sede · Úteis · Listas · Favoritos —, com ícone próprio `listas` (três linhas com marcador curto; tinta 16 × 14) e `Listas` aceso; as quatro folhas voltam para `/listas` (o `← Voltar` deixou de ser `/uteis#folhas`). A página é destino, não folha: copiar link e "Voltar ao topo", sem imprimir, favorito nem voltar. Medido em 1440×900 e 390×844: rail com 5 itens (Listas em y 238–294), painel 424×788 sem rolagem (786/786), 4 cartões de 378×71; no celular painel 390×473 rola 129 px (conteúdo 601 px, 4º cartão abaixo da dobra), cartões 356×71, `docSW` 390. Cobertura: `ListasTest` (3 casos), `UteisTest` (rail de 5 destinos e ausência do bloco), `RailAtivoTest`, `ListagemContatosTest`, `RamaisTest`; `/listas` no `acessibilidade.mjs` e no `docs/acessibilidade.md`. **195 testes / 1.370 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/app/Http/Controllers/ListasController.php`, `apps/web/resources/views/{listas,uteis,components/icone,layouts/consulta,lista-contatos-impressao,ramais-impressao}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/routes/web.php`, `apps/web/tests/Feature/{ListasTest,UteisTest,RailAtivoTest,ListagemContatosTest,RamaisTest}.php`, `tests/acessibilidade/acessibilidade.mjs`, `README.md`, `apps/web/README.md`, `docs/{v3-interface,plano-v3,plano-de-testes,auditoria-v3-vs-prototipo,acessibilidade,medicao-do-mapa}.md` |
| **Ficha e Úteis na moldura de papel das listas** (19/12/2026): aprovada a pergunta das duas linguagens, a ficha do local e a impressão de `/uteis` passam a falar a língua das folhas de `/listas` — cabeçalho `Ramal · Contatos do Judiciário do Espírito Santo` com a data local, olho em mono (`Ficha A4 · Unidade/Fórum/Sede`, `Folha A4 · Telefones úteis`), título e contagem em Georgia (18/20 pt), fios pretos e rodapé único com a nota — em papel branco, zero cor; a ficha continua em blocos, e `/uteis` ganha peça própria `.ficha-impressao.ficha-uteis` (um bloco por serviço, a fonte à direita) enquanto o painel da tela sai de cena no print. A ficha passou a esconder `.mapa-chip` (o chip "Grande Vitória" vazava) e a Sede na página do local diz `sede`, nunca `estrutura central`. Medido em `Page.printToPDF` A4: Sede 9 páginas, Desembargadores 2, Fórum Cível 3, Úteis 1 — contagens iguais às de antes | `apps/web/resources/views/local.blade.php`, `uteis.blade.php`, `resources/css/app.css`, `tests/Feature/FichaImpressaoTest.php`, `UteisTest.php` |
| **A Sede fala "sede" em todos os rótulos** (19/12/2026): fechada a limpeza anotada na rodada da moldura — `ROTULOS['SEDE']` de `ObterLocal`, o `rotuloVoltar` de `ObterContato`, o `tipo` do favorito em `ResolverFavoritos`, a dica do pino em `mapa.js` e o `aria-label`/`descricao` do mapa em `/local` e `/contato` passam a dizer "sede" (o voltar fica `Voltar para sede · Sede Administrativa`); nenhuma ocorrência visível de "estrutura central" na tela, com `assertDontSee` em `LocalTest` e `ContatoTest` e um caso novo em `FavoritosTest` (`tipo: sede`, 8 casos); suíte **197 testes / 1.399 asserções** verdes | `apps/web/app/Actions/ObterLocal.php`, `ObterContato.php`, `ResolverFavoritos.php`, `resources/js/mapa.js`, `resources/views/local.blade.php`, `contato.blade.php`, `tests/Feature/{LocalTest,ContatoTest,FavoritosTest}.php`, `tests/medicoes/sede.mjs` |
| **Folhas de listagem com o lugar primeiro** (19/12/2026): as três folhas de contato (`/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao`) passam de quatro colunas para duas — lugar à esquerda (unidade · setor, origem em 7,5 pt embaixo só quando difere) e contato à direita (mono 9 pt/600, descrição embaixo); linha sem lugar é linha única com o contato à esquerda (`.so-contato`, `colspan="2"`); a folha de e-mails dá 46% à coluna do contato (endereço de até 53 caracteres em uma linha); as fichas e `/uteis` ficam como estão (o lugar já é o título do bloco) e o **Índice de ramais** espera a rodada seguinte. Medido em `Page.printToPDF`: telefones 55 → 47 páginas, e-mails 14, WhatsApp 3, ramais 21; `ListagemContatosTest` ganhou o caso da ordem (8 casos) — **198 testes / 1.406 asserções** verdes | `apps/web/resources/views/lista-contatos-impressao.blade.php`, `tests/Feature/ListagemContatosTest.php` |
| **Tudo na ordem do catálogo; o papel do contato vai para a linha do lugar** (19/12/2026): o **Índice de ramais** (`/ramais/impressao`) passa a ordenar pela ordem do catálogo (`l.ordem_num NULLS LAST, l.ordem_idx, ct.ordem_idx, ct.chave`, o mesmo `ORDER BY` de `ListarContatos`) em vez de por `so_digitos(valor)` com os mascarados no fim, e ganha as duas colunas das demais folhas: lugar à esquerda (unidade · setor, origem `comarca · local` embaixo quando não repete; na Sede, "Sede Administrativa") e ramal à direita (mono 9 pt/600); a nota de demonstração diz que os mascarados seguem a ordem do catálogo. Nas três folhas de contato a descrição ("Geral", "Atendimento", "Provisório") sai de baixo do número e entra na linha do lugar depois do setor (`.lugar-descricao`, 59 linhas do catálogo em que repete o setor saem uma vez só), então a coluna da direita fica só com números. `ListagemContatosTest` (54 asserções no filtro) prende o papel no lugar e a deduplicação; `RamaisTest` nomeia os casos de ordem e prende as duas colunas — **198 testes / 1.422 asserções** verdes | `apps/web/app/Actions/ListarRamais.php`, `apps/web/resources/views/{ramais-impressao,lista-contatos-impressao}.blade.php`, `apps/web/app/Http/Controllers/ListasController.php`, `apps/web/tests/Feature/{RamaisTest,ListagemContatosTest}.php` |
| **Acabamento das folhas: "ordem do catálogo" no cabeçalho de todas e número legível no celular** (19/12/2026, PR #153): as três folhas de contato passam a dizer "ordem do catálogo" no cabeçalho corrente, como o Índice de ramais; na tela estreita (≤ 720 px) o `.valor` sobe para 13 pt (o e-mail fica em 9,5 pt, porque tem até 53 caracteres), recuperando o corpo do número sem tocar no papel; os cartões de `/listas` descrevem a leitura nova ("com o lugar à esquerda e o número à direita") — **198 testes / 1.423 asserções** verdes; telefones segue com 47 páginas A4 | `apps/web/resources/views/{lista-contatos-impressao,ramais-impressao}.blade.php`, `apps/web/app/Http/Controllers/ListasController.php`, `apps/web/tests/Feature/ListagemContatosTest.php` |
| **O recorte das folhas e os atalhos "folhas A4" foram retirados** (19/12/2026, PR #155, reverte o PR #154): a comarca, o fórum/Sede e a unidade voltam a não ter o bloco de quatro atalhos de recorte; os ramais voltam a ser só a folha inteira (sem `comarca`/`local`/`no`/`q`) e o `← Voltar` das folhas volta a `/listas`. Saíram junto `LerRecorte`, `FiltroTexto` e `x-folhas`; as três folhas de contato voltam a ler o recorte na própria view, como antes. Motivo: o recorte por canal de um local duplicava a ficha A4 do botão "Imprimir/Salvar PDF", que é o estilo de papel que o Enzo prefere; o que a ficha não entrega (corte por canal e por comarca) era nicho. Decisão registrada: papel de local = a ficha em blocos do botão; as folhas de catálogo por canal continuam só em `/listas`. **198 testes / 1.423 asserções** verdes, Pint `passed`, PHPStan 0 | `apps/web/app/Http/Controllers/{ListagemContatosController,RamaisController}.php`, `apps/web/app/Actions/{ListarContatos,ListarRamais}.php`, `apps/web/resources/views/{comarca,local,lista-contatos-impressao,ramais-impressao}.blade.php`, `apps/web/resources/css/app.css` |
| **Imprimir/Salvar PDF por canal no local; `/listas` e as folhas globais saem** (19/12/2026): o botão de imprimir do local vira um controle dividido — o botão principal continua imprimindo a ficha A4 inteira em **um clique** (`window.print()`) e a seta ao lado abre um menu `<details>` com "Todos os canais" e um item por canal existente no local (Telefones, WhatsApp, E-mails, Ramais, com a contagem). Cada item leva `?imprimir=<canal>` (ou `todos`): o controller lê o parâmetro e a ficha (`section.ficha-impressao`) sai filtrada, com o canal no olho e no rodapé e sem blocos vazios; ao carregar, a impressão abre uma vez e `afterprint` limpa o parâmetro da URL. O menu fecha com clique fora e Esc, devolvendo o foco à seta; no celular o painel usa `position: fixed` preso à seta e abre acima quando a gaveta não tem espaço abaixo. Saíram do rail e do código `/listas`, as quatro folhas globais, as rotas `*/impressao`, os controllers/views/actions e os testes respectivos (`ListasController`, `ListagemContatosController`, `RamaisController`, `ListarRamais`, `listas.blade.php`, `lista-contatos-impressao.blade.php`, `ramais-impressao.blade.php`, `ListasTest`, `ListagemContatosTest`, `RamaisTest`); o rail volta a **quatro destinos** e o CSS de `.folha*`/listas sai. Motivo: documento do estado inteiro por canal (1.019 telefones em 47 páginas, 292 e-mails em 14, 47 WhatsApp em 3, 444 ramais em 21) é fraco de consulta e envelhece; a busca inversa ("quem é o ramal 1234?") é respondida pela busca global. O `@media print` ganhou `:root, html, body, body.app` com `background: #fff` e `color-scheme: light` para o papel sair branco mesmo com "segundo plano" ligado. Medido em PDF A4: ficha filtrada de ramais do Fórum Cível em 1 página, papel branco; **190 testes / 1.397 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/app/Http/Controllers/LocalController.php`, `apps/web/resources/views/local.blade.php`, `apps/web/resources/js/{impressao,app}.js`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/css/app.css`, `apps/web/routes/web.php`, `apps/web/tests/Feature/{FichaImpressaoTest,RailAtivoTest,UteisTest}.php`, `tests/acessibilidade/acessibilidade.mjs` |
| **Recorte por canal com a conta certa e o ramal na ordem da folha** (20/12/2026): no `?imprimir=<canal>`, o primeiro número do cabeçalho deixa de repetir o total do local e passa a contar os lugares que têm aquele canal — os blocos levam a `raiz` (chave da unidade no fórum/Sede, do setor na unidade) e `ObterLocal::fichaDoLocal()` a preenche; o bloco direto do local (`Contatos do fórum/sede/unidade`) fica com `raiz = null` e conta como um lugar. O rótulo vira `locais com ramais` (idem telefones, WhatsApp, e-mails); sem recorte, o total do local continua. Medido no seed: Sede 20 (19 de 21 unidades mais a Sede) e 223 ramais, Fórum Cível 1 (o fórum) e 4 ramais, Desembargadores 30 setores e 38 ramais. Bloco só de ramal imprime o papel do contato à esquerda e o número à direita (`.ficha-linha--ramal`), e o papel que repete o último trecho do título do bloco sai uma vez só. *(A contagem só no recorte e a ordem do ramal foram superadas no mesmo dia pela linha seguinte: a ficha inteira também conta `locais` e o número vai à esquerda.)* **192 testes / 1.417 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/app/Actions/ObterLocal.php`, `apps/web/resources/views/local.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/FichaImpressaoTest.php`, `README.md`, `docs/v3-interface.md`, `docs/plano-de-testes.md` |
| **Cabeçalho e rodapé por página, folha curta por volume e tipo na contagem** (20/12/2026): a ficha do local e a folha de `/uteis` repetem a identificação a cada folha pelos **margin boxes do `@page`** num partial novo (`resources/views/partials/folha-margens.blade.php`, `<style>` via `@push('estilos')`): `@top-left` `Ramal · <local> [· canal]`, `@top-right` `folha N de M` (`counter(page)`/`counter(pages)`), `@bottom-left` a nota de demonstração e `@bottom-right` `impresso em d/m/Y H:i`, com `@page :first` calando só os boxes do topo — o `<footer class="ficha-pe">` e a regra saem, sem duplicar a nota; nome dinâmico em `content:` literal escapado (o `string()` não funciona no Chromium). `ficha-corpo--curta` passa a valer por volume (até 4 blocos, ou até 8 blocos e 14 linhas) e `/uteis` (8 grupos/11 números) entra em uma coluna com título 10 pt, linha 1,4 mm e valor 11,5 pt; a Sede não imprime `.ficha-meta` `sede`; o tipo homogêneo sai do `.ficha-bloco-nome` e vai para `.ficha-bloco-conta` (`<em>RAMAL</em> · 7`), sumindo com as linhas-só-rótulo (63 na Sede e 11 no Fórum → 0); o `›` do título vira NBSP colado ao termo seguinte (0 linhas terminadas em `›`). Medido em PDF A4: Sede 9, Fórum 3, Unidade 2, Úteis 1, ramais da Sede 7 e fones do Fórum 2 páginas (contagens iguais); tinta de `/uteis` de 2,2% para 3,0%. **194 testes / 1.441 asserções** verdes, PHPStan 0, `npm run build` OK | `apps/web/resources/views/partials/folha-margens.blade.php`, `apps/web/resources/views/{local,uteis}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{FichaImpressaoTest,UteisTest}.php`, `docs/medicao-do-mapa.md`, `docs/v3-interface.md`, `docs/plano-v3.md`, `docs/plano-de-testes.md` |
| **Ficha: locais com o bloco direto, ramal à esquerda, canal no título do recorte e folha a menos** (20/12/2026): o primeiro número da ficha inteira passa a contar **locais** — as unidades/setores mais o bloco direto do próprio fórum/Sede/unidade (Sede 22, Fórum Cível 16), sempre com o rótulo `locais`; no recorte por canal, o bloco direto deixa de sair como `Contatos da(o) …` e passa a nomear o canal (`Telefones do fórum`, `Ramais da unidade`, `E-mails da unidade`, `WhatsApp do fórum`) nos quatro canais; todo bloco só de ramal imprime o **número à esquerda** e o papel à direita (sai `.ficha-linha--ramal`); o respiro entre blocos cai de 4,5 mm para 3,5 mm e o `@media print` zera o `min-height` de `body.app` — medido em PDF A4: Fórum Desembargador Horta Araújo (`FOR0032`) 4 → 3 páginas, Secretaria de Infraestrutura (`UNI0676`) 2 → 1, ramais da Sede 7 → 6, Fórum Cível 3, Sede 9, Unidade 2, sem folha em branco no fim; a folha de `/uteis` ganha `serviços` (8) ao lado de `números` (11). **195 testes / 1.461 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/resources/views/{local,uteis}.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{FichaImpressaoTest,UteisTest}.php`, `README.md`, `docs/v3-interface.md` |
| **Ficha em tabela e folha da comarca** (21/12/2026): o corpo da ficha (local, Úteis e comarca) passou a ser uma `<table class="ficha-bloco">` por bloco, com o título no `<thead>` — o Chromium repete o cabeçalho no alto de cada folha em que a tabela continua (em quebra de coluna, não) e só corta o bloco quando falta espaço; o bloco de 10 ramais da Sede não pula mais inteiro para a coluna seguinte deixando meia folha em branco. Saíram o fatiamento manual em partes com \"continua\" (dois pedaços seguidos na mesma coluna) e o `break-inside: avoid` do bloco; `.ficha-linha` virou `<tr>` com `<td class=\"ficha-celula\">` e `.ficha-linha-conteudo`, e `.ficha-lista` saiu. `break-after: avoid` no `th` joga a tabela inteira para a folha seguinte (Viana 2 → 3 páginas) e não fica; no cabeçalho de grupo (fora da tabela) é seguro. A **comarca** ganhou folha A4 própria (`section.ficha-impressao`, olho `Ficha A4 · Comarca`, números de fóruns/unidades/contatos) com botão Imprimir/Salvar PDF no `cabeca-acoes`; vale para as comarcas com 2+ fóruns (as de um fórum seguem com 302 para a página do fórum). `ObterComarca` devolve `ficha` com os blocos na ordem do catálogo, cada fórum abrindo um grupo (nome, endereço, `N unidades · N contatos`) que atravessa as duas colunas com `column-span: all`; a folha inclui o mesmo `partials/ficha-corpo.blade.php` do local. Medido em `Page.printToPDF` A4: Sede **8** (era 9), ramais da Sede 6, Fórum Cível 3, Fórum 32 3, Desembargadores 1, Úteis 1, ramais do Fórum Cível 1, Vitória 5, Vila Velha 4, Viana 2 páginas; **197 testes / 1.484 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/resources/views/partials/ficha-corpo.blade.php`, `apps/web/resources/views/{local,comarca}.blade.php`, `apps/web/app/Actions/ObterComarca.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{FichaImpressaoTest,ComarcasTest}.php` |
| **Bloco curto não parte e cabeçalho da comarca** (21/12/2026): bloco com até 2 contatos (ou vazio) ganha `ficha-bloco--breve` no partial e `break-inside: avoid` no `app.css`; fecha a linha órfã medida na comarca de Vila Velha, pág. 4 — o título de "2ª Vara da Infância e Juventude › Serviço Social" ficava no pé da coluna esquerda e o telefone abria a direita sem cabeçalho, porque o `thead` só repete em quebra de folha, não de coluna. O `@top-left` da comarca passa a `Ramal · <comarca> · comarca`, para distinguir da ficha de local. 12 PDFs A4 regerados (`Page.printToPDF`): mesmas contagens (Sede 8, Fórum Cível 3, FOR0032 3, Unidade 1, Vitória 5, Vila Velha 4, Viana 2, Úteis 1, ramais 6/1/1, telefones 2), órfãos 0, vazamentos de UI 0; **198 testes / 1.489 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/resources/views/partials/ficha-corpo.blade.php`, `apps/web/resources/views/comarca.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{FichaImpressaoTest,ComarcasTest}.php` |
| **Troca de fórum respira mais que troca de setor** (21/12/2026): o cabeçalho `.ficha-grupo` que não abre a folha ganha `padding-top: 3mm`; somado aos 3 mm de margem do bloco anterior, a troca de fórum fica com 6 mm contra os 3 mm da troca de setor do mesmo fórum. A regra é `:not(:first-child)` e só toca a folha da comarca — local e Úteis não têm grupo. O respiro é padding, não `margin-top`: em `column-span: all` o `margin-top` (6 mm) e até `padding-top: 4mm` fizeram o Chromium jogar a folha inteira para a página seguinte (Viana 2 → 3 páginas, medido); 3 mm é o maior valor que mantém Vitória 5, Vila Velha 4 e Viana 2. PDFs A4 dos três comparados antes/depois em `Page.printToPDF`; **198 testes / 1.489 asserções** verdes, Pint `passed`, PHPStan 0, `npm run build` OK | `apps/web/resources/css/app.css` |
| **Impressão da comarca por canal** (22/12/2026): a folha A4 da comarca ganha o mesmo controle dividido do local — botão principal imprime a folha inteira em um clique e a seta abre o menu com "Todos os canais" e só os canais existentes na comarca. `?imprimir=<canal>` recorta a folha: fóruns sem o canal somem, o bloco direto vira `<Canal> do fórum`, o grupo do fórum fica com `N unidades · N <canal>` e o cabeçalho conta `fóruns com <canal>`, `unidades com <canal>` e `<canal>`; canal ausente mostra zeros e `Nenhum <singular> nesta comarca.`. Canais, validação e autoimpressão (`partials/pedido-impressao.blade.php`) foram centralizados em `App\Support\CanaisImpressao`, usado também por `LocalController`/`local.blade.php`; `ComarcaController` monta `$canaisImpressao`/`$impressao`/`$canalImpressao`. **204 testes / 1.580 asserções** verdes (6 casos novos em `ComarcasTest`), Pint `passed`, PHPStan 0 | `apps/web/app/Support/CanaisImpressao.php`, `apps/web/resources/views/partials/pedido-impressao.blade.php`, `apps/web/app/Http/Controllers/{Comarca,Local}Controller.php`, `apps/web/resources/views/{comarca,local}.blade.php`, `apps/web/resources/views/partials/ficha-corpo.blade.php`, `apps/web/tests/Feature/ComarcasTest.php`, `README.md`, `docs/{v3-interface,plano-de-testes,auditoria-v3-vs-prototipo,medicao-do-mapa}.md` |
| **Microcopy do resumo de grupo e copiar a unidade como texto** (22/12/2026, #166 e #167): o resumo de grupo sem unidades troca `0 unidades · 4 ramais` por `4 ramais do fórum`/`2 contatos do fórum` (sem contar unidades que não existem); o cabeçalho da ficha ganha "copiar tudo" (`TextoDoLocal::montar()`, texto puro na ordem da ficha A4, omitindo descrição repetida e blocos vazios), reutilizando `copiar.js`; no celular a estrela de favorito vira marcador do canto do título e os três controles cabem numa linha. **Suíte fechada com 209 testes / 1.626 asserções** nas três PRs de 22/12 (#166–#168), CI verde | `apps/web/app/Support/TextoDoLocal.php`, `apps/web/resources/views/{local.blade.php,partials/ficha-corpo.blade.php}`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/{ComarcasTest,LocalTest}.php` |
| **Paleta de busca rápida no Ctrl+K** (22/12/2026, #168): o atalho deixa de só focar o campo e abre um `<dialog>` nativo com resultados de `/api/v1/busca` agrupados por comarca, local, nó/setor, contato e telefone útil; atalhos no campo vazio, ↑/↓/Enter, Esc/X/backdrop fecham e limpam `body.paleta-aberta`, tela cheia em 390 px, `prefers-reduced-motion` desliga animação; a paleta é atalho, nunca a única porta — campo do topo e busca completa continuam sem atalho; `atalho.js` sai e entra `paleta.js` (JS puro, sem Alpine) | `apps/web/resources/js/{paleta.js,app.js}`, `apps/web/resources/views/layouts/consulta.blade.php`, `apps/web/resources/views/busca.blade.php`, `apps/web/resources/css/app.css`, `apps/web/tests/Feature/PaletaTest.php` |
| **X para limpar busca/CEP e sugestões ao vivo** (22/12/2026, #170 e #171): a busca do topo, a da `/busca` e a da gaveta, além do CEP, ganham "x" de limpar — com filtro aplicado é link para a rota limpa (funciona sem JS), sem filtro é botão que só apaga o rascunho e devolve o foco; o "x" nativo do `type=search` sai para não duplicar. A barra do topo e a gaveta viram combobox com sugestões ao vivo (2 caracteres, 200 ms, `AbortController`, `limite=8`, lista `role="listbox"` agrupada), ↑/↓/Home/End, Esc fecha a lista e depois limpa o campo, clique/foco fora fecham, "Ver todos os N resultados" no pé; Enter no campo continua indo para `/busca`; `busca-rapida.js` extrai as peças comuns da paleta (Ctrl/⌘ K segue igual). Naquele fecho: **212 testes / 1.648 asserções**, CI verde | `apps/web/resources/{js/limpar.js,js/busca-rapida.js,js/sugestoes-busca.js,js/paleta.js,js/app.js,views/components/limpar-campo.blade.php,views/layouts/consulta.blade.php,css/app.css}`, `apps/web/tests/Feature/{BuscaTelaTest,MapaPorCepTest}.php` |
| **Busca por endereço, sugestões diversas, realce e recentes** (22/12/2026, #173): o alvo do local passa a incluir endereço e CEP (o `endereco` vira campo aditivo do JSON e aparece no subtítulo quando é ele que casou); as sugestões pedem `limite=20` e escolhem 8 em rodadas pelos grupos, sem cortar tudo num tipo só; `<mark class="realce">` destaca o termo no título e no subtítulo de `/busca`, das sugestões e da paleta; buscas recentes (máx. 5, só `localStorage`) aparecem ao focar o campo vazio, filtram com 1 letra, funcionam no topo, na gaveta e na paleta, e são gravadas só no envio ou ao abrir uma sugestão. **Suíte ao final deste PR: 214 testes / 1.655 asserções**, CI verde | `apps/web/app/{Actions/Buscar.php,Support/Realce.php}`, `apps/web/resources/{js/{busca-rapida,recentes,sugestoes-busca,paleta,app}.js,views/components/linha-busca.blade.php,views/busca.blade.php,css/app.css}`, `apps/web/tests/Feature/{BuscaTest,BuscaTelaTest}.php` |
| **Limpar recentes, sinônimos do balcão e ARIA do combobox** (22/12/2026, #174): a seção de buscas recentes ganha um botão "Limpar" (44 px, no topo, na gaveta e na paleta) que apaga a chave `diretorio:buscas-recentes`, fecha a lista ou mantém a paleta com os atalhos, devolve o foco ao campo e anuncia "Buscas recentes apagadas."; o `SinonimoSeeder` passa de 39 para 61 termos (JEC/JECs → juizado, Maria da Penha → violência mulher, FGTS e carteira de trabalho → trabalho, pensão/guarda/união estável → família, certidão/registro civil → registro, entre outros); nas sugestões, `aria-selected` acompanha a opção focada e o teste de tela garante que `role="combobox"` está nos campos, não no contêiner. **Suíte atual: 216 testes / 1.865 asserções**, CI verde | `apps/web/database/seeders/SinonimoSeeder.php`, `apps/web/resources/{js/{recentes,sugestoes-busca,paleta}.js,css/app.css}`, `apps/web/tests/Feature/{BuscaTest,BuscaTelaTest}.php` |
| **Axe mede o tema claro de verdade e prova os 13 pares de contraste** (22/12/2026, #175): o harness grava `localStorage['ramal:tema'] = 'light'`, recarrega e confere `data-theme` no `<html>` — o `emulateMedia` sozinho media a paleta escura duas vezes —; o JSON ganha `tema_aplicado`; **13 pares de tokens** (texto ≥ 4,5:1; borda de controle e contorno da malha ≥ 3:1) entram no gate para cobrir o `color-contrast` do axe, que fica em `incompletos` nas telas com mapa. Medição local: **11 telas × 2 temas**, 0 violações A/AA e 13/13 pares aprovados nos dois temas (claro: texto/fundo 15,48:1, suave/fundo 6,20:1, acento/fundo 5,62:1, texto sobre acento 6,38:1, borda/superfície 4,70:1, malha/fundo 3,94:1). A geocodificação 70 → 73 já estava fechada desde 18/12 (`locais_geo` 73/73 em `endereco`). **Suíte sem mudança em PHP: 216 testes / 1.865 asserções** | `tests/acessibilidade/acessibilidade.mjs`, `apps/web/resources/css/app.css`, `docs/{acessibilidade,plano-v3,plano-de-testes,medicao-do-mapa}.md` |
| **Links e assets em https atrás do proxy do Render** (22/12/2026): o Render termina o TLS no proxy e repassa HTTP ao container; sem confiar no `X-Forwarded-Proto`, o Laravel montava toda URL gerada em `http://` — os assets do `@vite`, os `href` e o `action` da busca — e o navegador bloqueava CSS e JS como mixed content: a página subia sem estilo e sem JS (foi o que o primeiro deploy mostrou). `bootstrap/app.php` passa a confiar no proxy (`trustProxies(at: '*')`) e `AppServiceProvider` força `https` quando `APP_ENV=production`; o `APP_URL` do painel é a URL com `https://`. **218 testes / 1.869 asserções verdes**, Pint `passed`, PHPStan 0 erros | `apps/web/bootstrap/app.php`, `apps/web/app/Providers/AppServiceProvider.php`, `apps/web/tests/Feature/HttpsTest.php` |
| **Mapa no celular: legenda pelo ⓘ e toque no pino** (22/12/2026): em <768 px a legenda nasce fechada e o botão ⓘ de 44 px (`top:110px; right:12px`, alinhado ao zoom) abre o cartão sólido de 176 px (`max-height: calc(44dvh - 178px)`, rolagem própria) que cabe acima da folha; Esc fecha e devolve o foco, toque no mapa ou primeiro toque num pino também fecha. O primeiro toque num pino com a folha `cheia` recolhe para `meia` via `folha:definir`; `manterDicaVisivel` mede a dica contra a faixa livre acima da folha e faz `panBy` só do excesso (pino colado no pé, no topo ou na borda direita). `enquadramento.mjs` passa a afirmar só que a legenda nasce fechada no celular; `celular.mjs` prova a abertura e os toques com `page.touchscreen.tap` (mouse ficava pairando e abria a dica de outro pino após o pan). Medição: botão 44×44 em (378, …), cartão 176×118 com base 338 < folha 371, dica no topo 66 ≥ 64, folha cheia → meia. **Suíte inalterada: 231 testes / 1.925 asserções verdes** | `apps/web/resources/views/components/mapa.blade.php`, `apps/web/resources/css/app.css`, `apps/web/resources/js/{mapa,folha}.js`, `tests/medicoes/{celular,enquadramento}.mjs`, `docs/medicao-do-mapa.md` |
| **Cartão social, meta tags e capturas** (22/12/2026): `apps/web/public/og.png` (1200×630) com a home real de 1440×900 no mockup de navegador, gerado por `tests/capturas/gerar-og.mjs` (fontes Fontsource em base64, sem rede); o layout ganha `description`, `canonical`, Open Graph completo (`og:image` absoluto a partir de `APP_URL`, 1200×630, `og:locale=pt_BR`) e `twitter:card=summary_large_image`. Oito capturas novas em `docs/capturas/` (seis de desktop nos dois temas, duas de celular com a legenda aberta pelo ⓘ) saem de `tests/capturas/capturar.mjs`; `README` ganha a seção *Capturas*. A meta description diz "69 comarcas e 1.802 contatos" sem "e a Sede" para não contradizer a regra da capa (`HierarquiaTest`). **Suíte inalterada: 231 testes / 1.925 asserções verdes** | `apps/web/public/og.png`, `apps/web/resources/views/layouts/consulta.blade.php`, `tests/capturas/{capturar,gerar-og}.mjs`, `docs/capturas/`, `README.md` |
| **Backoffice `/admin` com Filament 5 e exceção de advisory do openspout** (24/12/2026, #179): `composer require filament/filament:"^5.0"` com uma única exceção em `config.policy.advisories.ignore-id` (`PKSA-fzw3-cjhk-3239`, DoS de memória em ODS/XLSX do `openspout` 4.33, alcançável só por `filament/actions` atrás do login; o painel não expõe import/export de planilha; saída na #184, ADR-011). Login do `/admin` pelo model `Usuario` (e-mail/senha; só `ativo` entra; `DEMO` lê, `ADMIN` escreve, gestor/editor pelo escopo) e o Resource **Comarcas** (listagem com busca e filtro de arquivamento, edição sem criar nem apagar, consulta filtrada por `ResolvedorDeEscopo`). `composer audit` segue limpo; **248 testes / 2.017 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0 | `apps/web/composer.json`, `apps/web/app/Providers/Filament/AdminPanelProvider.php`, `apps/web/app/Filament/Resources/Comarcas/`, `apps/web/app/Models/Usuario.php`, `apps/web/app/Policies/DiretorioPolicy.php`, `apps/web/tests/Feature/{PainelAdminTest,AdminExcecaoTest}.php`, `docs/adr-011-filament-5-e-excecao-openspout.md` |
| **Resource de Locais no `/admin`** (24/12/2026, #179): segundo Resource do Filament, ao lado de Comarcas — listagem com busca e filtros de comarca, tipo e arquivamento; edição de nome, endereço, CEP, e-mail, observação e ordem (`ordem_num`/`ordem_idx`), condicionada à Policy (`update` aplica `editar` e o escopo); sem rotas de criar nem de apagar. `nome` é único por comarca entre os não arquivados (o `Unique` ignora o próprio registro e compara `comarca_id` nulo para a Sede); campos opcionais gravam `''`, nunca nulo. `chave`, `tipo` e comarca aparecem só como leitura. **Suíte: 257 testes / 2.070 asserções** verdes (+9 casos em `PainelLocaisTest`), Pint `passed`, PHPStan 0 | `apps/web/app/Filament/Resources/Locais/`, `apps/web/tests/Feature/PainelLocaisTest.php`, `docs/plano-v3.md`, `docs/plano-de-testes.md`, `apps/web/README.md` |
| **Resource de Nós no `/admin`** (24/12/2026, #179): terceiro Resource do Filament, ao lado de Comarcas e Locais — listagem com busca e filtros de local, tipo e arquivamento; edição de nome, tipo, endereço, CEP, observação e ordem (`ordem_num`/`ordem_idx`) — chave, origem, local e nó pai só leitura; sem rotas de criar nem de apagar. `nome` é único entre irmãos do mesmo local entre os não arquivados (o `Unique` ignora o próprio registro e compara `pai_id` nulo para a raiz); campos opcionais gravam `''`, nunca nulo; consulta filtrada por `$escopo->nos`. Os flags legados `selecionavel` e `virtual` ficam fora do formulário (o v3 não os usa). **Suíte: 268 testes / 2.131 asserções** verdes (+11 casos em `PainelNosTest`), Pint `passed`, PHPStan 0 | `apps/web/app/Filament/Resources/Nos/`, `apps/web/tests/Feature/PainelNosTest.php`, `apps/web/app/Models/No.php`, `docs/plano-v3.md`, `docs/plano-de-testes.md`, `apps/web/README.md` |
| **Resource de Contatos no `/admin`** (24/12/2026, #179): quarto Resource do Filament, ao lado de Comarcas, Locais e Nós — listagem com busca e filtros de local e tipo; edição de tipo, descrição, valor e ordem (`ordem_num`/`ordem_idx`), com chave, local, nó e procedência só leitura; sem rotas de criar nem de apagar. O `valor` é validado pela regra do CHECK de `contatos` (8 a 13 dígitos ou máscara com X em Telefone/WhatsApp/Ramal/Fax; e-mail com @ e domínio). Mudar o valor ou o tipo regrava `fonte` como `edição manual` e `vigente_desde` para hoje, como a edição do v2; mudar só descrição ou ordem preserva a procedência. A consulta usa `visiveisPor` (ADMIN/DEMO tudo; gestor/editor pelos locais e nós do escopo). **Suíte: 283 testes / 2.225 asserções** verdes (+15 casos em `PainelContatosTest`), Pint `passed`, PHPStan 0 | `apps/web/app/Filament/Resources/Contatos/`, `apps/web/tests/Feature/PainelContatosTest.php`, `apps/web/app/Models/Contato.php`, `docs/plano-v3.md`, `docs/plano-de-testes.md`, `apps/web/README.md` |
| **Resource de Úteis no `/admin`** (24/12/2026, #179): quinto Resource do Filament, ao lado de Comarcas, Locais, Nós e Contatos — listagem com busca (serviço, valor, chave) e filtro de tipo; edição de nome do serviço, tipo, valor e ordem (`ordem_idx`), com chave e procedência só leitura; sem rotas de criar nem de apagar. O formulário só oferece os tipos do admin do v2 (`Telefone`, `WhatsApp`, em `TelefoneUtil::TIPOS`) e valida o `valor` pela regra numérica do `contatos` (8 a 13 dígitos ou máscara com X), embora `telefones_uteis` só exija `nome`/chave preenchidos. Mudar o valor ou o tipo regrava `fonte` como `edição manual` e `vigente_desde` para hoje, como na edição do v2; mudar só nome ou ordem preserva a procedência. Úteis são globais: a consulta só libera com escopo total (ADMIN e DEMO), então gestor e editor abrem a tela com a lista vazia e recebem 404 na edição, como a Policy (`ver`/`editar` cobrem `TelefoneUtil` só com `$escopo->tudo`). Suíte: 295 testes / 2.295 asserções verdes (+12 casos em `PainelUteisTest`), Pint `passed`, PHPStan 0 | `apps/web/app/Filament/Resources/Uteis/`, `apps/web/tests/Feature/PainelUteisTest.php`, `apps/web/app/Models/TelefoneUtil.php`, `apps/web/app/Policies/DiretorioPolicy.php`, `apps/web/app/Providers/AppServiceProvider.php`, `docs/plano-v3.md`, `docs/plano-de-testes.md`, `apps/web/README.md` |
| **Conferência e histórico no `/admin`** (24/12/2026, #179): o grupo **Controle** ganhou a página **Conferência** (`/admin/conferencia`) — fila de reconferência na ordem do v2 (`conferido_em` nulo primeiro, depois `vigente_desde` mais antigo, depois `id`, via índice `ix_contatos_conferencia`), visível a qualquer usuário do painel, com a ação `✓ Conferir` autorizada por `DiretorioPolicy::conferir` (= `editar`; demo lê, não confere) que grava `conferido_em`/`conferido_por`, mantém valor/fonte/vigência intactos e registra `historico.acao = conferir` pela Action `ConferirContato` — e a página **Histórico** (`/admin/historico`), trilha do dado com autor, ação, entidade, chave e o recorte antes/depois (datas em `Y-m-d`, JSONB), filtros por entidade e ação e 180 dias de retenção. `db/schema.sql` ganhou `conferido_em TIMESTAMPTZ`, `conferido_por TEXT NOT NULL DEFAULT ''`, `ALTER … IF NOT EXISTS`, comentários, o índice e o valor `conferir` no CHECK de `acao`; a migration `0001_01_01_000005_adicionar_conferencia.php` reaplica o schema idempotente. O model `Historico` (casts de array e `criado_em`, `request_id` do header `X-Request-ID`) grava a trilha; o trait `RegistraAlteracaoNoHistorico` sobrescreve `handleRecordUpdate` nas cinco páginas `Edit*` e registra `acao = atualizar` só com os campos que mudaram (sem carimbos de tempo). **Suíte: 310 testes / 2.407 asserções** verdes (+8 em `PainelConferenciaTest`, +7 em `PainelHistoricoTest`), Pint `passed`, PHPStan 0, `db/testar-schema.sh` exit 0 | `db/schema.sql`, `apps/web/database/migrations/0001_01_01_000005_adicionar_conferencia.php`, `apps/web/app/Models/{Historico,Contato}.php`, `apps/web/app/Actions/ConferirContato.php`, `apps/web/app/Filament/Pages/{Conferencia,Historico}.php`, `apps/web/app/Filament/Concerns/RegistraAlteracaoNoHistorico.php`, `apps/web/app/Filament/Resources/*/Pages/Edit*.php`, `apps/web/app/Policies/DiretorioPolicy.php`, `apps/web/resources/views/filament/pages/`, `apps/web/tests/Feature/{PainelConferenciaTest,PainelHistoricoTest}.php`, `docs/plano-v3.md`, `docs/plano-de-testes.md`, `apps/web/README.md` |
| Direção visual escolhida: **A — mapa protagonista**, paleta slate + turquesa | `docs/identidade-visual.md` |
| Blueprint de deploy e imagem Docker (nginx + php-fpm, migrations no entrypoint) | `render.yaml`, `apps/web/Dockerfile`, `apps/web/docker/producao/` |
| CI: varredura de privacidade + DDL em Postgres 16 real | `.github/workflows/testes.yml` |
| **Gate de acessibilidade** (issue #9): axe-core com as regras WCAG 2.1 A/AA, foco por Tab, alvo de toque ≥ 44 px e relatório como artefato | `tests/acessibilidade/`, `docs/acessibilidade.md` |
| **Paridade de contrato v2 × v3 executável** (issue #8): `--v3 <url>` compara campo a campo, com recorte declarado por rota e as translações do v2 (`n_unidades = nos + 1`, id → chave, a Sede como local); `--exigir-completo` reprova rota que desaparecer | `scripts/comparar-contrato.py`, `docs/paridade-contrato-v2.md` |
| **Fluxo de PR com rastreabilidade**: formulário de PR (`Closes #N`), formulários de issue e checks obrigatórios para entrar na `main` | `.github/`, seção *Fluxo de contribuição* abaixo |
| **Régua Laravel ativa**: Pint (PSR-12), Larastan (nível 5), Pest e cache de rotas/views, com os quatro jobs rodando em todo PR | `.github/workflows/laravel.yml`, `docs/convencoes-laravel.md` |
| **Protótipo navegável da direção A em Laravel + TALL**, com mapa real do ES e o seed da v2 — nove rodadas de revisão, mantido fora do git | `IDEIAS PARA O V3/wireframe`, `docs/plano-v3.md` |
| **Fumaça e2e do protótipo**: sete verificações em Chromium, saída em JSON | `tests/e2e/` |
| **Plano do v3 encerrado em 20/11/2026**: arquitetura, interface, telas, critérios de aceite e o que ficou fora, com o marco v4 hoje aposentado (ADR-010) | `docs/plano-v3.md` (vence onde houver conflito), `docs/adr-010-backend-unico-em-laravel.md` |
| **Decisão de 12/11/2026, revisada em 25/11: a v4 moraria neste repositório** — hoje um só deployável (`apps/web`), porque o marco v4 foi aposentado (ADR-010) | `docs/adr-009-um-repo-para-v3-e-v4.md`, `docs/adr-010-backend-unico-em-laravel.md` |
| Briefing original da direção A (11/11/2026) — executado como protótipo fora do repositório; registro da decisão, não briefing vigente | `docs/v3-interface.md`, `tests/e2e/` |

> **Números verificados.** As contagens que este repositório cita — 1.802 contatos, 856 nós,
> 69 comarcas, 73 locais (72 fóruns + a Sede) e 11 úteis — foram medidas no
> `diretorio-contatos-v2` em 24/11/2026, atualizadas em 18/12/2026 pela conferência de e-mails,
> pela correção dos CEPs do Edifício Greenwich e pela conferência da `MICRORREGIAO`, e conferidas
> no seed (`sha256 8bcec8ec…584c78`).
> No seed, há 70 entradas em `comarcas` (69 com IBGE + a Sede);
> na v3, a Sede vira o local `MUN0000` e a tabela `comarcas` fica com 69. A suíte da v2 não é
> contagem deste repositório: o número dela — 102 casos em 07/12/2026 — fica em
> `diretorio-contatos-v2/scripts/contagens.json`, que o CI de lá confere contra o README; a perna
> `SIMULACAO_AUTO_APROVAR=1` com `ADMIN_EMAILS` foi medida em 24/11/2026 (`Ran 95`, 1 pulado, OK).

## Stack

- **Laravel 13 / PHP 8.6** no runtime, no CI e na imagem (o `composer.json` mantém o piso `^8.4`)
  serve HTML e JSON do mesmo processo (Blade e `/api/v1`).
- O front é **Vite 8 + Tailwind 4 + Alpine 3**, instalado na fatia 1 da consulta; as telas usam a
  moldura da Direção A e os tokens do `app.css`, sem CDN. O **Filament 5** do backoffice entrou no
  `/admin` em 24/12/2026 (ADR-011), no mesmo Laravel; a exceção de advisory do `openspout` está
  registrada lá e a saída é a issue #184. É o que fecha a lacuna de Laravel no portfólio sem
  construir dois backends.
- **Postgres no Neon free**, fora do Render: o Postgres free do Render expira em 30 dias e o
  demo quebraria sozinho.
- **FastAPI na v4, fora de escopo** (ADR-010): a especificação fica congelada; só entra com medição que justifique — importação com
  `ftfy`, deduplicação e busca fonética em português. O `v3.0` é Laravel sozinho.

## Estrutura (v3 agora; v4 fora de escopo)

Decidido em 12/11/2026 (`docs/adr-009-um-repo-para-v3-e-v4.md`) e revisado em 25/11/2026
(`docs/adr-010-backend-unico-em-laravel.md`). A v4 não é um quarto repositório — mas também não é
fase em curso: o `v3.0` tem **um** deployável. O app está em `apps/web/`: migrations, models,
factories, seeders, as telas da consulta e a API de leitura, e a régua de estilo/tipo/teste.

```
apps/web/          Laravel 13 + Blade            → deployável 1 (Dockerfile próprio)
  app/             models, Action, Resource, controllers
  database/        migrations + factories + seeders
  docker/producao/ nginx, php.ini, entrypoint
db/                schema.sql, invariantes, carga do seed — fonte única do v3
docs/              ADRs, planos, backlog
render.yaml        Blueprint do Render, aponta para apps/web/
```

Se a v4 voltar, a fronteira entre os dois é HTTP (`/api/v1`), não import de código. O seed continua
no repositório do v2, lido por caminho relativo de irmão e nunca versionado aqui.

## Rodar o que existe

```bash
# estrutura do banco (cria <base>_teste, aplica o DDL duas vezes, roda as invariantes)
db/testar-schema.sh

# com o seed da v2 ao lado (1.802 contatos, 856 nós) — os repos são irmãos por desenho
SEED_JSON=../diretorio-contatos-v2/seed_mascarado.json db/testar-schema.sh

# app — num clone novo, com PHP 8.6 e as extensões do Laravel (pdo_pgsql, intl, mbstring, zip)
(cd apps/web && composer install)
# o Sail de compose.yaml ainda usa o runtime 8.4; CI e imagem de produção usam 8.6
(cd apps/web && { test -f .env || cp .env.example .env; } && ./vendor/bin/sail up -d \
  && ./vendor/bin/sail artisan key:generate && ./vendor/bin/sail artisan migrate --seed)
# sem o repo irmão montado, o seeder cria 12 contatos sintéticos (ver apps/web/README.md)
# sem Docker: DB_DATABASE=... php artisan migrate --seed

# imagem de produção — contexto na RAIZ, porque a baseline lê db/schema.sql
docker build -t diretorio-contatos-v3 .

# a fumaça do protótipo depende de um alvo fora do repositório: ver tests/e2e/README.md
```

O script só age em banco terminado em `_teste`, então produção nunca é atingida por acidente.
Detalhe de cada arquivo de `db/`, pegadinhas já pagas e a medição que fixou o limiar de
similaridade em 0,45: `db/README.md`. `scripts/` guarda as ferramentas de base — reconciliação com
os catálogos, ordem do catálogo, coordenadas dos fóruns, captura e comparação do contrato do v2 e a
varredura de privacidade; cada uma abre com o porquê no docstring.

## Listagens por canal (issue #43)

`GET /api/v1/contatos` devolve os contatos recortados por canal, com os filtros que o v2 tinha.
`tipo` é comparado normalizado (`E-MAIL` e `email` caem em `E-mail`); comarca, local e nó usam a
chave lógica (`MUN####`, `FOR####` — `MUN0000` é a Sede —, `UNI####`), e o nó inclui os filhos
diretos: o contato do cartório é o telefone que o balcão procura pelo nome da vara. A resposta traz
`total`, `paginas` e `totais` por canal **no mesmo recorte** — é o número das abas da tela.

| Parâmetro | Efeito |
| :--- | :--- |
| `tipo` | `Telefone` (1.019), `WhatsApp` (47), `Ramal` (444), `E-mail` (292) ou `Fax` (0) |
| `comarca` | chave `MUN####` (ex.: `MUN0001` = Vitória, 166 contatos) |
| `local` | chave `FOR####`; `MUN0000` é a Sede (286 contatos) |
| `no` | chave `UNI####`, com os filhos diretos |
| `q` | trecho no texto normalizado e nos dígitos: `cartorio` acha `Cartório` |
| `pagina` / `por_pagina` | 50 por padrão, teto de 200 |

A ordem é a do seed — local, depois o `ordem_idx` do catálogo —, não a data de criação. `q` aqui é
filtro, não busca: semelhança, ranking e erro de digitação continuam em `GET /api/v1/busca`.
Medido contra o seed em 18/12/2026: 1.802 contatos, `q=cartorio` 215, `q=sede` 286, `q=vitoria` 166.

### Os locais — o mapa nome→chave

`GET /api/v1/locais?comarca=MUN####&tipo=FORUM|SEDE` devolve os 73 locais — 72 fóruns e a Sede — na
ordem do catálogo, com a Sede (`MUN0000`, `tipo=SEDE`, `comarca` nulo) primeiro. Cada item traz
`chave`, `tipo`, `nome`, `comarca` (chave e nome) e duas contagens: `nos` é o **primeiro nível** e
`contatos` soma os do local e os dos nós. O `n_unidades` do v2 vale `nos` + 1: ele contava uma
unidade virtual ("Atendimento geral") para o bloco de contatos que o catálogo do PJES imprime sem
título, sob o cabeçalho do fórum — na v3, contato com `no_id` nulo.

Medido contra o seed em 10/12/2026: 73 locais, 69 comarcas, 244 nós de primeiro nível, 1.802
contatos; a Sede tem 21 nós de primeiro nível e 286 contatos. Três comarcas têm dois fóruns —
Vitória, Vila Velha e Viana. É esta rota que dá ao comparador o mapa nome→chave da #43.

### Os nós do local — o par de `/api/unidades`

`GET /api/v1/locais/{chave}/nos` (chave `FOR####` ou `MUN0000`, a Sede) devolve os nós de primeiro
nível ativos, na ordem do catálogo, cada um com `tipo`, `nome`, `nos` (filhos ativos) e `contatos` —
a subárvore dele, que é o número que o v2 publicava por unidade. `contatos_sem_no` separa o bloco que
o catálogo imprime sem título, direto sob o cabeçalho do fórum: são os contatos de `no_id` nulo, de 1
a 25 por local (572 no seed), e é com eles que o comparador remonta a linha virtual "Atendimento
geral" do v2. Chave desconhecida, chave de comarca e local arquivado respondem 404.

Medido contra o seed em 10/12/2026: 244 nós de primeiro nível nos 73 locais e nenhum sem contato —
o `HAVING COUNT>0` do v2 não descarta ninguém —, e nos seis fóruns do fixture de `unidades` nome,
ordem e totais batem item a item.

### A ficha A4 do local, a folha da comarca e a impressão por canal

O papel de um lugar é a **ficha em blocos** do botão "Imprimir/Salvar PDF" (`section.ficha-impressao`
em `local.blade.php`): papel branco, cabeçalho de marca com a data local, olho em mono, título e
contagem em Georgia, blocos por unidade/setor e rodapé com a nota de demonstração; nenhum controle
de tela vai para o papel. Desde 19/12/2026 o botão do local é um controle dividido (e desde
22/12/2026 o da comarca também): o alvo principal chama
`window.print()` e imprime a folha **inteira** em um clique (como antes), e a seta ao lado abre um
`<details>` com "Todos os canais" e só os canais que existem ali — **Telefones**,
**WhatsApp**, **E-mails** e **Ramais** — com a contagem de cada um. O link leva `?imprimir=todos`
ou `?imprimir=<canal>`; `App\Support\CanaisImpressao` centraliza os canais, `LocalController` e
`ComarcaController` montam `$canaisImpressao` pelos totais dos blocos, validam o parâmetro e a view
recorta a mesma folha (título e rodapé com o canal, blocos vazios omitidos, a
máscara `XXXX` preservada). Ao carregar, a página abre a impressão uma vez e o evento `afterprint`
limpa o `?imprimir=` da URL; valor desconhecido é ignorado. O menu fecha com clique fora e Esc, com
o foco de volta à seta; no celular o painel é `position: fixed` preso à seta e escolhe o lado com
mais espaço.

O primeiro número do cabeçalho conta **locais**: na ficha inteira, as unidades/setores mais o
bloco direto do local, quando existe (o total do local não é mais o número sozinho); no recorte
por canal, só os locais que têm aquele canal — as `raiz` distintas dos blocos que sobraram
(`raiz = null` é o bloco direto do fórum/Sede/unidade e conta como um lugar). O rótulo é `locais`
na ficha inteira e `locais com ramais` (idem telefones, WhatsApp, e-mails) no recorte. No recorte,
o bloco direto nomeia o canal (`Telefones do fórum`, `Ramais da unidade`) em vez de
`Contatos da(o) …`. Medido no seed: Sede `locais 22` e `locais com ramais 20` (19 das 21 unidades
mais a Sede) e 223 ramais; Fórum Cível `locais 16` e `locais com ramais 1` (o fórum) e 4 ramais;
Desembargadores `locais com ramais 30` e 38 ramais. Em bloco só de ramal, o **número sai à
esquerda** e o papel à direita; quando o papel repete o último trecho do título do bloco, sai uma
vez só.

Na folha da comarca (22/12/2026), o mesmo controle dividido e o mesmo menu recortam a folha por
canal: o cabeçalho conta `fóruns com <canal>` (grupos de fórum que sobraram), `unidades com <canal>`
(raízes distintas dos blocos que sobraram; o bloco direto do fórum tem `raiz = null` e não conta
como unidade) e `<canal>` (linhas); o grupo do fórum traz `N unidades · N <canal>`, o bloco direto
vira `<Canal> do fórum` e fórum sem o canal não vira grupo. Canal pedido que não existe na comarca
mostra zero nas três contas e `Nenhum <singular> nesta comarca.`; o olho e o cabeçalho de página
levam o canal (`Ficha A4 · Comarca · Ramais`, `Ramal · Linhares · comarca · Ramais`).

Até 18/12/2026 existiram as telas `/telefones`, `/whatsapp` e `/emails` (mesma listagem com o eixo
trocado, filtros por comarca/local/nó e busca); saíram do rail e do código porque eram tabela densa
fora do wireframe e, no seed, só mostravam `XXXX`. Até 19/12/2026 existiram as quatro folhas globais
`/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao` e `/ramais/impressao` (1.019
telefones em 47 páginas, 292 e-mails em 14, 47 WhatsApp em 3 e 444 ramais em 21) e o índice
`/listas` no rail; foram retirados porque um documento do estado inteiro por canal é fraco de
consulta e envelhece — o uso real é por local, e a pergunta inversa ("quem é o ramal 1234?") é
respondida pela barra de busca global. O `GET /api/v1/contatos` continua no ar com o mesmo contrato —
a paridade com a v2 é da API, não da tela. O `@media print` força `background: #fff` e
`color-scheme: light` em `:root, html, body, body.app` para o papel sair branco mesmo com "segundo
plano" ligado no diálogo de impressão.

## Busca por sinônimos (ideia 04)

`GET /api/v1/busca?q=<termo>&limite=<1..20>` responde `termo`, `expansao`, `total` e `resultados` —
cada resultado com `tipo` (`comarca`, `local`, `no`, `contato`, `util`), `chave`, `rotulo`,
`contexto`, `pontuacao` e os aditivos `valor` e `canal` (nulos em comarca, local e nó; o número e o
tipo do canal em contato e telefone útil — o v2 não os tem, então ninguém depende deles). A varredura
é trigrama (`pg_trgm`) sobre o texto normalizado (`norm_texto`: sem acento, sem caixa) de 2.816
trechos, ordenada por semelhança; `total` é o tamanho antes do corte e `limite` para em 20, sem
devolver erro para quem pede mais.

O `contexto` é a **origem**, não o nome repetido: no nó é a unidade pai (quando existe) e no contato
é a unidade onde ele mora, sempre com a comarca. Sem isso a busca por "cartório" devolvia dezenas de
linhas "Cartório" sem dizer qual vara — o subtítulo agora é `1ª Vara da Infância e da Juventude ·
Cariacica`.

Trigramas resolvem erro de digitação, não vocabulário: `reconhecimento de firma` e `cartorio` não
têm trigrama em comum e são a mesma pergunta. Por isso existe um léxico curado à mão
(`apps/web/database/seeders/SinonimoSeeder.php`, 61 termos) que **substitui** o termo digitado por
frases canônicas. O critério de aceite é literal e está em teste: a consulta com sinônimo devolve
**exatamente** o conjunto da consulta canônica — mesma ordem, mesmo `total`, não uma lista parecida.

### Na tela (`/busca`)

A tela é o painel sobre o mapa, como a comarca e o local: o mapa orienta e cada polígono abre a
comarca dele. O campo tem rótulo visível, botão e `maxlength` de 80; `Ctrl/⌘ K` foca o campo da
página (ou o do topo, nas outras telas) — atalho, nunca o único caminho.

- **Grupos na ordem fixa** com contagem rotulada: comarcas, locais, unidades e setores, contatos,
  telefones úteis. Grupo vazio não aparece.
- **Número de destaque é `total`**, não o recorte: a consulta pede o teto de 20 e a tela avisa
  "Mostrando os 20 primeiros — refine a busca para ver o resto" quando há mais.
- **Expansão visível**: quando o léxico substitui o termo, a tela diz "Também buscando: …" (e no
  vazio, diz que expandiu e não achou).
- **Destino é o que já existe**: comarca → `/comarca/{chave}`, local e nó → `/local/{chave}` (setor
  cai na unidade com a âncora), contato → `/contato/{chave}`. Telefone útil não tem página: a linha
  inteira disca (`tel:`), abre `mailto:` ou `wa.me` — só quando o valor não está mascarado.
- **Estados**: repouso com sugestões ("cartório", "reconhecimento de firma", "vara cível",
  "protocolo", "herança"), vazio com o termo e a dica, e falha de consulta com aviso no painel — a
  página e o mapa continuam de pé.
- **Acessibilidade**: `/busca` e `/busca?q=atendimento` entram no harness de WCAG 2.1 AA; o mapa
  mantém `role="img"` com o texto alternativo e a linha de resultado tem 44 px de alvo.

### O que muda na prática

| Digite | Antes, só trigrama | Depois, com o léxico |
| :--- | :--- | :--- |
| `reconhecimento de firma` | 0 resultados | 154 linhas de cartório |
| `inss` | 98 linhas por letra parecida — e-mails com "ins" no meio | 8 linhas de previdência (perícia) |
| `testamento` | 56 linhas: CPD, assessoria de serventias, processamento de recursos | 11 linhas de órfãos e sucessões |
| `pequenas causas` | 0 resultados | 148 linhas de juizado especial |
| `medida protetiva` | 0 resultados | 8 linhas de violência doméstica e familiar |

### As 61 consultas medidas

Contagem de linhas por consulta, com `limite` desligado, no seed da v2 (1.802 contatos, 856 nós,
73 locais, 69 comarcas, 11 úteis) em 25/11/2026. A tabela completa, com a leitura de cada termo e a
metodologia, está em [`docs/busca.md`](docs/busca.md).

O critério de aceite é verificado no léxico inteiro: um teste de
feature percorre os 61 pares comparando o conjunto com o da consulta canônica; quatro deles (cartório,
família, sucessões e a abreviação `jec` → `juizado`) têm caso explícito com fixture de diretório em
`apps/web/tests/Feature/BuscaTest.php`. Um teste de unidade recusa termo com acento, caixa alta ou
expansão vazia antes de o `CHECK` do banco derrubar o `migrate --seed`.

### Limites declarados

- O léxico expande a **consulta inteira**: `reconhecimento de firma em vitória` ainda não compõe com
  comarca. Entra quando houver caso real, com a consulta que motivou.
- O vocabulário é o do cidadão, não o do catálogo: nome próprio e erro de digitação continuam por
  conta do trigrama. Termo novo é decisão de revisão, não aprendizado automático.
- `pontuacao` ordena, não filtra: o conjunto é o da consulta canônica, e a nota serve para o
  desempate na tela.
- A tabela fala de linhas do banco, não de telas. A tela agrupa por **tipo** e corta em 20; agrupar
  contatos por unidade dentro do resultado é leitura da página do local, não da busca.
- A busca da tela não compõe com filtros de comarca, local ou ano: o recorte é o do termo. A tela
  pagina de 20 em 20 com `?pagina=` desde 16/12/2026 (#125); a API segue no teto de 20.

### Modo balcão (`/balcao`, ideia 07)

A tela de quem atende o telefone: mesma consulta e mesmos dados de `/busca`, outra ordem e outra
prioridade. O campo chega focado e selecionado — de novo ao voltar pelo `pageshow` do bfcache — e
`?campo=ramal` troca o teclado para numérico. Contatos e telefones úteis vêm primeiro; cada linha
copiável tem o botão ao lado do valor, fora do link da ficha, e a linha sem cópia guarda a seta de
destino. `/balcao` sem parâmetro abre com sugestões; o link "Busca geral" volta para a busca
completa, que ganhou a entrada "modo balcão" dentro do formulário. Sem JS o formulário continua
enviando `?q=` e o botão de copiar é o mesmo `copiar.js` de sempre. Valores da demonstração com `X`
continuam copiáveis: o que está na tela é o que o botão copia, como na ficha do contato.

## Fluxo de contribuição

Nada entra na `main` por push direto. O caminho é sempre o mesmo:

```
issue (problema) → branch → commits semânticos → PR ("Closes #N") → CI verde → squash merge
```

- **Issue primeiro.** O formulário de bug e o de ideia/melhoria pedem o problema, o gatilho e
  a definição de pronto. Ideia registrada não é compromisso: vira trabalho quando o gatilho
  acontecer (`docs/backlog-ideias.md` é a fila de produto).
- **PR com `Closes #N`.** O merge fecha a issue sozinho, e o histórico da `main` mostra o
  problema e o código que o resolveu no mesmo fio. `Refs #N` quando a mudança só encosta na
  issue.
- **Descrição do PR com trade-offs**, não só a lista de arquivos: o que foi descartado, o que
  fica pior, o que ficou fora de escopo.
- **Checks obrigatórios.** O ruleset `protege-default` exige os jobs de teste verdes
  (varredura, DDL, Pint, Larastan, Pest, Blade/rotas) e a **acessibilidade** (WCAG 2.1 AA);
  recusa force-push e exclusão da `main`. PR vermelho não tem botão de merge.

| Workflow | Dispara em | Prova |
| :--- | :--- | :--- |
| `testes.yml` → `Varredura de privacidade` | todo push e PR | nenhum telefone/e-mail real e nenhum nome de pessoa fora do padrão sintético |
| `testes.yml` → `DDL e invariantes (Postgres 16)` | todo push e PR | `db/schema.sql` aplica duas vezes (idempotência) e as 50 invariantes estruturais passam |
| `testes.yml` → `Varredura do seed (a pedido)` | `workflow_dispatch` | o seed da v2, clonado na hora, também está limpo |
| `testes.yml` → `Contrato v2 × v3 (a pedido)` | `workflow_dispatch` | compara a v3 com o fixture do v2 com `--exigir-completo`: rota de leitura que desaparecer reprova |
| `laravel.yml` → Pint, Larastan, Pest, Blade/rotas | todo push e PR | estilo PSR-12, tipos nível 5, fluxos de feature em Postgres 16 e compilação de view/rotas |
| `laravel.yml` → `Acessibilidade (WCAG 2.1 AA)` | todo push e PR | axe-core A/AA nas telas públicas, foco por Tab, alvo ≥ 44 px e contraste nos dois temas |

Commits seguem Conventional Commits (`feat:`, `fix:`, `docs:`, `ci:`, `chore:`…), um assunto por
commit; o squash preserva um commit por funcionalidade na `main`.

## Roadmap

O que ainda não existe está em [issues](https://github.com/EnzoMoulin/diretorio-contatos-v3/issues),
não em promessa de README. O ciclo da consulta fechou — #43 (paridade), #64 (busca), #75 (consulta
pública) e #10 (plano de testes) —, e o que resta é o deploy (item 7) e o backoffice (item 6,
adiado). `docs/backlog-ideias.md` guarda as ideias com fase, gatilho e veredito, inclusive as
descartadas e o motivo; issue sem gatilho não entra em execução.

A prioridade seguinte é **publicar**: o mapa, a consulta e a ideia 01 estão na `main`, e a primeira
URL pública nasce com a Direção A. A **#43 fechou** nas telas, na API e no comparador: `GET
/api/v1/contatos`, as três telas com os filtros do v2 — inclusive o nó, que inclui os filhos —, o
copiar, o `tel:`/`mailto:`/`wa.me`, a folha A4 por recorte e, do outro lado, o comparador de
contrato consumindo `/api/v1/locais`, `/api/v1/locais/{chave}/nos` e `/api/v1/contatos`, com
`--exigir-completo` no job a pedido. Ficaram duas lacunas **declaradas**, não silenciosas:
`unidade_id` não é comparável por nome e o `q` de `contatos` mede outra coisa na v3.

## Deploy

Um serviço Docker no Render free (nginx + php-fpm) e Postgres no **Neon free**, fora do
Render — o Postgres free do Render expira em 30 dias e a demo quebraria sozinha um mês
depois de publicada. Blueprint em `render.yaml`, imagem em `apps/web/Dockerfile`; runbook
e decisão em `docs/plano-v3.md` §3.7 — `docs/fase-3-arquitetura-e-adrs.md` é documento
histórico da v4, não runbook.

**HTTPS atrás do proxy.** O Render encerra o TLS no proxy e fala HTTP com o container; por
isso o app confia no `X-Forwarded-Proto` (`trustProxies(at: '*')` em `bootstrap/app.php`) e
força `https` com `APP_ENV=production` (`AppServiceProvider`). Sem isso, toda URL gerada sai
em `http://` — assets do `@vite`, links e formulários — e o navegador bloqueia CSS e JS
como mixed content: a página sobe sem estilo (foi o que o primeiro deploy mostrou). O
`APP_URL` do painel é a URL pública, com `https://`.

**A imagem constrói com o contexto na raiz do repositório, não `apps/web`.** A migration
baseline executa `db/schema.sql`, o mesmo DDL que o CI aplica com `psql -1`; o Dockerfile
copia o app de `apps/web` e o DDL para `/db`. Com contexto `apps/web` o DDL ficaria fora
da imagem e o primeiro `migrate --force` morreria com "Baseline não encontrado". Por isso
o job `imagem` de `testes.yml` monta a imagem e a sobe contra um Postgres vazio em
todo PR e push — a imagem não é construída localmente (não há Docker aqui).

### Runbook (primeira publicação)

1. **Neon**: criar o projeto free e copiar a connection string *pooled*, com
   `sslmode=require` — ela é o `DB_URL`.
2. **Render**: New → Blueprint → este repositório. Preencher no painel só o que não vai
   para o repositório: `APP_URL` (a URL pública do serviço, com `https://`), `APP_KEY`
   (`echo "base64:$(openssl rand -base64 32)"`) e `DB_URL` (a do Neon). `render.yaml`
   já fixa `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=json`, `LOG_LEVEL=info`, fila `sync`
   e o health check em `/up`. O log em JSON é o canal `json` do `config/logging.php`
   (`JsonFormatter` no `php://stderr`, #178).
3. **Primeiro deploy**: o `entrypoint.sh` roda `config:cache`, `migrate --force` e a
   semente do léxico de sinônimos antes de abrir a porta, então o banco vazio nasce com as
   **19 tabelas** (9 do DDL + 9 do app — identidade/escopo, `sessions`/`cache` e `eventos` — +
   `migrations`) e com os 61 termos de
   `sinonimos`. O `/up` não toca no banco: se o Neon cair, o
   serviço não entra em reinício em cascata. No wake do free tier o `migrate --force` e o
   `db:seed` rodam de novo e são no-op.
4. **Seed, uma vez, do host** — o seed mora no repositório irmão e não entra na imagem;
   até este passo as telas respondem vazias, e essa é a ordem esperada:

   ```bash
   python3 db/carregar-seed.py ../diretorio-contatos-v2/seed_mascarado.json \
     | psql "$DB_URL" -v ON_ERROR_STOP=1
   ```

   O SQL emitido abre e fecha a própria transação e **não trunca**: o destino é banco
   vazio, e rodar duas vezes falha por chave duplicada. **Não** rodar
   `php artisan db:seed` no container: sem o volume do v2 o seeder cai nos 12 contatos
   sintéticos e a demo parece defeito.

   As coordenadas são dado derivado e também não entram na imagem; carregue o CSV
   produzido por `db/geocodificar.py` (idempotente por `local_id`, 73 locais):

   ```bash
   python3 db/carregar-geo.py --csv <caminho-do-csv> | psql "$DB_URL" -v ON_ERROR_STOP=1
   ```

   Sem esse passo o mapa funciona, mas perde a distância e o "Perto de mim" (CEP e GPS) —
   degrada calado. Linha cujo `chave` não existe na base é reportada em stderr.
5. **Conferir**: `psql "$DB_URL" -tAc "select (select count(*) from comarcas),
   (select count(*) from locais), (select count(*) from nos),
   (select count(*) from contatos), (select count(*) from locais_geo)"` →
   `69|73|856|1802|73`.

**No ar desde 22/12/2026 em https://diretorio-contatos-v3.onrender.com/ (issue #92 fechada).**
A primeira subida carregou as 18 tabelas, os 61 sinônimos, o seed e as 73 coordenadas pela URL
direta do Neon (`69|73|856|1802|73`); a fumaça passou em `/up`, na capa com mapa, no `/?cep=`
(cinco fóruns numerados), na busca, nos favoritos, em `/uteis` e nas cinco rotas de API.

## Capturas

Tela real do v3 no tema escuro (e a home no tema claro), geradas contra o servidor local por
`node tests/capturas/capturar.mjs` — 1440×900 no desktop e 390×844 no celular. A demonstração usa
dados fictícios; o cartão de link é `apps/web/public/og.png`, refeito por
`node tests/capturas/gerar-og.mjs`.

| Início | Comarca de Vitória |
| :---: | :---: |
| ![Home do Ramal: mapa do Espírito Santo e painel de comarcas](docs/capturas/01-inicio-1440.png) | ![Comarca de Vitória com fóruns e lista de contatos](docs/capturas/02-comarca-1440.png) |
| **Fórum Cível** | **Busca** |
| ![Ficha do Fórum Cível com unidades, setores e contatos](docs/capturas/03-local-1440.png) | ![Resultados da busca por "ramal"](docs/capturas/04-busca-1440.png) |
| **Telefones úteis** | **Home no tema claro** |
| ![Telefones úteis do Judiciário](docs/capturas/05-uteis-1440.png) | ![Home do Ramal no tema claro](docs/capturas/08-inicio-claro-1440.png) |
| **Início no celular** | **Comarca no celular, legenda aberta** |
| ![Home no celular com folha recolhida e mapa acima](docs/capturas/06-inicio-390.png) | ![Comarca no celular com o cartão de legenda aberto pelo botão de informação](docs/capturas/07-comarca-legenda-390.png) |

## Observabilidade

Duas perguntas baratas — **o app está de pé, com banco, e qual commit está no ar?** e **o que ele
respondeu ontem?** — respondidas sem APM, dentro do Render free e do Neon free (#178, item 11 do
backlog).

| Peça | O que faz |
| :--- | :--- |
| `GET /healthz` | `SaudeController` + `BancoVivo`: um `select 1` cronometrado; 200 com `{"ok":true,"commit":"…","banco":{"ok":true,"latencia_ms":…},"hora":"…"}` ou 503 com `ok: false`; `Cache-Control: no-store`. `commit` são os 7 primeiros caracteres de `RENDER_GIT_COMMIT` (injetada pelo Render) ou `APP_COMMIT` (local), `null` sem os dois. Registrado fora do grupo `web` (sem sessão, cookie ou CSRF) e sem throttle — um monitor não cria linha em `sessions`. O `/up` continua sem tocar no banco: é o `healthCheckPath`, e reinício em cascata com o Neon fora seria pior que um 503 no `/healthz`. |
| `eventos` (tabela) | `(dia, metodo, rota, status, contagem)` com PK composta; uma linha por combinação, somada com `INSERT … ON CONFLICT DO UPDATE` no `terminate` do middleware global `RegistrarEvento` — depois da resposta, então não soma latência. `rota` é o padrão da rota (`local/{chave}`) ou `(sem rota)` no 404, nunca o caminho concreto, a query string ou o IP; `/up` e `/healthz` não entram. O dia é UTC (timezone do app). |
| `resumo diario` | `ResumoDiario::seVirouODia()`: a primeira requisição de um dia diferente do marcador em cache (`eventos.ultimo-dia`, `CACHE_STORE=database`) resume o dia anterior e o imprime com `Log::info('resumo diario', [...])` — `total`, `erros` (status ≥ 400), `erros_servidor` (≥ 500), `por_status` e as 5 rotas com mais requisições. No Render free não há cron; o gatilho é a requisição. |
| `php artisan eventos:resumo [--dia=AAAA-MM-DD]` | o mesmo resumo sob demanda (padrão: ontem), no console e no log; data fora de `AAAA-MM-DD` sai com código 1. |
| canal `json` | `config/logging.php`: `StreamHandler` em `php://stderr` + `JsonFormatter`; o `render.yaml` usa `LOG_CHANNEL=json` e `LOG_LEVEL=info` (em `warning`, o `resumo diario` seria descartado). |

Provas: `SaudeTest` (4 casos), `ObservabilidadeTest` (9 casos) e o passo `/healthz` do job
`Imagem de produção`; a matriz completa está em `docs/plano-de-testes.md` §10. Limites declarados:
o resumo na virada do dia com `CACHE_STORE=database` só se mede no Render, e a tabela não purga —
com uma linha por rota e status por dia, são dezenas de linhas diárias.

## Documentos

| Documento | Conteúdo |
| :--- | :--- |
| `docs/plano-v3.md` | **Plano vigente** (14/11/2026, encerrado em 20/11/2026): arquitetura, interface, telas e critérios de aceite. Onde houver conflito, vence sobre `fase-3`, `arquitetura-v3`, `v3-interface` e `v3-arquitetura-preparacao`. |
| `docs/arquitetura-v3.md` | Decisão de 10/11/2026: por que Laravel é a casca, por que o FastAPI fica para depois, o que acontece com o v2. Revisado em 12/11/2026 (a fase do FastAPI é a **v4**) e em 25/11/2026: o marco v4 está **aposentado** (ADR-010). |
| `docs/busca.md` | As 61 consultas medidas do léxico de sinônimos: a tabela, a leitura de cada termo e a metodologia. |
| `docs/v3-arquitetura-preparacao.md` | Plano anterior à consolidação do `plano-v3.md`; preservado como registro do que a v3 entrega e do que o v2 deixa como especificação. |
| `docs/v3-interface.md` | Briefing original da direção A (11/11/2026): mapa real do ES, layout de celular, sete estados, restrições de marca. Executado como protótipo fora do repositório; hoje é registro da decisão. |
| `docs/revisao-claude-wireframe-*-2026-11-1*.md` | Triagem das três rodadas de revisão com o Claude do wireframe: o que procedia, o que foi corrigido no protótipo e o que virou decisão de produto. |
| `docs/adr-008-v3-um-servico-e-fastapi-na-v4.md` | ADR de 12/11/2026: v3 com um serviço só, banco único. **Substituído pelo ADR-010 na parte do FastAPI.** |
| `docs/adr-009-um-repo-para-v3-e-v4.md` | ADR de 12/11/2026: v3 e v4 num repositório, `db/` compartilhado. **Revisado em 25/11: um deployável; marco v4 aposentado (ADR-010).** |
| `docs/adr-010-backend-unico-em-laravel.md` | ADR de 14/11/2026: backend único em Laravel, sem serviço FastAPI; aposenta o marco "v4". |
| `docs/backlog-ideias.md` | Ideias de produto com fase, gatilho e veredito — inclusive as descartadas, com motivo. |
| `docs/paridade-contrato-v2.md` | Contrato de leitura congelado: o que a v3 tem de devolver igual ao v2, e onde a diferença é decisão. Inclui o modo `--v3` e o recall medido da busca. |
| `docs/acessibilidade.md` | Gate de acessibilidade (axe-core, regras WCAG 2.1 A/AA): o que mede, o que corrigiu, como rodar e por que é required check. |
| `docs/plano-de-testes.md` | **Requisito → teste → invariante**: as dez camadas de verificação, a matriz por rota, as 50 invariantes do DDL com quem pode violá-las hoje e a tabela do que não é provado. Fechado com a issue #10. |
| `docs/reconciliacao-2026-11-12.md` | Laudo de aderência da base aos três catálogos oficiais, com as divergências e o que o método não prova. É a **base final de demonstração** da v3. |
| `docs/fase-3-arquitetura-e-adrs.md` | **Documento histórico**: o desenho de dois serviços (Laravel + motor FastAPI), preservado como especificação da v4, fora de escopo. Tem aviso no topo; não é o plano da v3. |
| `docs/identidade-visual.md` | Direção A, mapa protagonista. Inclui o que **não** fazer: `direcoes-visuais.html` é instrumento de decisão, não markup. |
| `db/README.md` | O banco lógico: tabelas, invariantes, medições e as regras que ficam na aplicação. |

## Base de demonstração (congelada)

A base da v3 foi conferida em 18/12/2026 contra os três catálogos oficiais:
**69 comarcas + Sede · 72 fóruns · 856 nós · 1.802 contatos · 11 telefones úteis**, com 292
e-mails de contato, todos conferidos contra o catálogo ou o Ofício (292 de 292, sem falso
positivo). A conferência de 12/11/2026 recebeu correções em 18/12/2026: o campo
`email` do `FOR0001` passou de `vitoria@exemplo.jus.br` (do Fórum Criminal) para
`editais-civel-vitoria@exemplo.jus.br`; `FORUM.csv`/seed corrigidos em Prainha (`FOR0004`),
Serra (`FOR0005`), Apiacá (`FOR0030`) e Cachoeiro (`FOR0032`); `C001474` foi movido de
`UNI0094` para `UNI0159`, `C001808` criado em `UNI0401` e seis duplicatas sem segunda
ocorrência no catálogo foram removidas. O manifesto foi regerado com os hashes e contagens
finais; `docs/reconciliacao-2026-11-12.md` traz a tabela completa. Em 18/12/2026 a coluna
`MICRORREGIAO` foi conferida inteira (69 de 69 comarcas) e o CEP `29066-380` do Fórum Criminal
foi mantido no seed como divergência deliberada do catálogo/`FORUM.csv` (que trazem `29015-160`):
a troca para `29015-160` em #106 foi revertida em #107.

Três garantias baratas acompanham isso:

- `../dados/catalogo-2026/base-verificada.json` (no workspace do autor, fora deste repositório) — manifesto com as contagens e o SHA-256
  de cada CSV **e do `seed_mascarado.json` da v2** (o arquivo que o app serve de fato).
  Regerado por `scripts/reconciliar-catalogo.py --manifesto … --seed …`; o `estado.sh` do
  workspace recomputa os hashes e avisa se a base ou o seed mudaram depois da conferência.
- `scripts/varrer_privacidade.py --seed ../diretorio-contatos-v2/seed_mascarado.json`
  — fecha o ponto cego do seed (ele mora no repo da v2 e não é versionado aqui): falha se
  aparecer telefone/e-mail não mascarado ou **nome de pessoa** nos nós, contatos e
  telefones úteis. `--autoteste` prova o detector com 33 casos (nomes reais × rótulos de
  unidade).
- `.privacidade-sinteticos` — allowlist de fixture da varredura: uma linha por valor
  literal ou `re:<regex>`. Existe para as quatro grafias de telefone que
  `db/verificar-schema.sql` usa ao testar o normalizador (todas terminam em `000N`, mas o
  formato varia de propósito) e vale **só** para fixture de teste, nunca para calar dado
  real. Por isso ela não age em silêncio: a varredura imprime quantos valores declarados
  abafaram achado, quais, e qual declaração nunca casou com nada — linha nova aparece no
  log do CI, e declaração morta aparece como candidata a sair.

## Relação com as versões anteriores

O v2 não ganha funcionalidade nova: continua público, como evidência do arco v1→v2, e só
muda por correção pontual ou por evidência visual (screencast e capturas). O único
acréscimo de escopo permitido é teste de privacidade, que não muda a aplicação (o detector de
nome de pessoa mora lá também, ver `tests/test_sem_telefone_real.py`). O que se escreve
do zero é esta versão — e um dos critérios é não herdar código: similaridade de linhas ≤ 10% com o
v1 e o v2 (`docs/identidade-visual.md`), a medir quando a interface pública existir. A comparação
lado a lado das fases está no README do v2.

## Licença

Direitos reservados. Ver `LICENSE`.
