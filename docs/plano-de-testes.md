# Plano de testes — v3

_Fechado em 11/12/2026 (issue #10). Números medidos nesta data: suíte **123 testes / 936 asserções**
(CI do `8f70e03`, marco da fatia 3), DDL **70 PASS** no host com o seed do v2, acessibilidade em **16 páginas × 2 temas**,
Pint/Larastan/Pest/Blade/DDL/privacidade/imagem rodando no CI._

_Atualizado com a ideia 01 (#5, PR #90): suíte **142 testes / 979 asserções** (CI do PR #90), DDL_
_**76 PASS**_ _no host (50 invariantes estruturais) e a capa com CEP — cada variação dela em_
_`MapaPorCepTest`._

_Atualizado em 23/12/2026: o gate de acessibilidade mede **13 telas em dois temas de verdade** (grava
`ramal:tema`, recarrega e confere `data-theme`) e soma **13 pares de tokens de contraste**; entram
`/balcao` e `/balcao?q=atendimento`. O mesmo harness aceita `PW_BROWSER=webkit` (motor do Safari/iOS)
ou `firefox`; em 23/12/2026 rodou verde no WebKit 27.2. Ver `docs/acessibilidade.md`._

_Atualizado em 22/12/2026 (noite — #178): suíte **231 testes / 1.925 asserções** (CI do PR #180), com
`SaudeTest` e `ObservabilidadeTest`; o job `Imagem de produção` passa a exigir as migrations
esperadas (7 naquele momento; 8 desde a `000007`, do Fax; 9 desde a `000008`, do arquivamento) e 19 tabelas, e sonda o `/healthz` no container._

_Atualizado em 22/12/2026 (mapa no celular e cartão social): `tests/medicoes/celular.mjs` (manual)
mede os cinco cenários do celular — botão ⓘ, cartão acima da folha, dica no pé/topo/borda e folha
`cheia` → `meia` —, e `enquadramento.mjs` passa a exigir só que a legenda nasce fechada no celular.
A suíte PHP não mudou: **231 testes / 1.925 asserções**._

_Atualizado em 24/12/2026 (painel `/admin` — item 6): `PainelAdminTest` (8 casos) cobre login,
`canAccessPanel`, bloqueio de inativo, listagem/edição de Comarcas e a Policy; `PainelLocaisTest`
(9 casos) cobre a listagem, o escopo do gestor, o demo somente leitura, a edição com validação de
nome repetido na comarca, o vazio no lugar de nulo, o filtro por comarca, a ficha de leitura e as
rotas ausentes de criar/apagar; `PainelNosTest` (11 casos) cobre a listagem, o escopo do gestor,
o demo somente leitura, a edição com validação de nome repetido entre irmãos do mesmo local, o
mesmo nome permitido em outro pai ou local, local e pai só leitura, os filtros por local e tipo e
as rotas ausentes de criar/apagar; `PainelContatosTest` (15 casos) cobre a listagem, o escopo do
gestor e o do editor restrito a um nó, o demo somente leitura, a edição com validação do valor
pela regra do CHECK (8 a 13 dígitos ou máscara com X; e-mail com @ e domínio), o vazio no lugar de
nulo, a procedência regravada só quando valor ou tipo muda, a busca e os filtros por local e tipo
e as rotas ausentes de criar/apagar; `PainelUteisTest` (12 casos) cobre a listagem global
(escopo total), o editor com acesso de comarca e o editor de nó abrindo a lista vazia e sem edição, o demo
somente leitura, a edição com validação do valor, a procedência regravada só quando valor ou tipo
muda, a chave e a procedência na ficha, a busca e o filtro por tipo e as rotas ausentes de
criar/apagar; `PainelConferenciaTest` (8 casos) cobre a fila de conferência na ordem canônica
(nunca conferidos primeiro, `vigente_desde` mais antigo depois), a visão do demo sem a ação, a
ação `✓ Conferir` gravando `conferido_em`/`conferido_por` e `historico.acao = conferir` e o
bloqueio fora do escopo; `PainelHistoricoTest` (7 casos) cobre a página Histórico com a trilha da
edição, o recorte antes/depois só dos campos mudados, salvar sem mudança não gravando nada, cada
Resource gravando a própria entidade, os filtros por entidade e ação, a leitura pelo demo e o
bloqueio sem sessão; `PainelSemPlanilhaTest`
(1 caso, várias asserções) trava o painel sem importação/exportação de planilha e o `composer.json`
sem advisory ignorado (a exceção do `openspout` saiu em 26/12/2026, #184). Modo balcão (`BalcaoTest`,
8 casos) segue coberto. Suíte: **310 testes / 2.407 asserções** (24/12/2026)._

_Atualizado em 25/12/2026 (Pedidos e aprovação — #179): `PainelPedidosTest` (10 casos) cobre a fila
com o filtro padrão de pendentes e o progresso no subheading, os filtros de situação e nível, a
aprovação de pedido de usuário já cadastrado (pelo `usuario_id`) concedendo o escopo por
`ConcederAcesso` com `auditoria` e ações desabilitadas depois, a aprovação de e-mail sem conta
criando um `EDITOR` ativo com senha aleatória (e-mail em caixa alta normalizado), o pedido sem
alvo (acesso amplo, sem escopo), o alvo inexistente que desfaz a transação, a recusa com motivo
obrigatório e o motivo normalizado, o demo e o gestor vendo a fila com as ações desabilitadas (e
`AuthorizationException` nas Actions), a recusa de decidir duas vezes e o bloqueio sem sessão;
`PedidoSeederTest` (2 casos) cobre os dois pedidos sintéticos da demo, a idempotência e o banco
vazio. Suíte: **323 testes / 2.523 asserções** (25/12/2026)._

_Atualizado em 25/12/2026 (escrita e formulários longos — #179): `PainelEscritaTest` (11 casos)
cobre criar contato pelo painel (chave `C%06d` seguinte ao maior, procedência `criação manual`,
`vigente_desde` de hoje, conferência vazia e `historico.acao = criar` sem `id` no retrato),
remover contato e útil (registro apagado, `acao = remover`, `antes` com o retrato e `depois` nulo),
o admin abrindo `/admin/contatos/create` e `/admin/uteis/create` e o demo recebendo 403, o gestor
criando só no local do seu escopo (fora dele a Action lança `AuthorizationException`), o editor de
nó obrigado a escolher nó do seu escopo, o demo e o gestor sem criar nem apagar útil, e o
`Salvar` do topo gravando com `areFormActionsSticky` verdadeiro; os casos de "sem rota de criar"
de `PainelContatosTest` e `PainelUteisTest` viraram os de acesso (admin 200, demo 403). Suíte:
**336 testes / 2.597 asserções** (25/12/2026)._

_Atualizado em 25/12/2026 (Usuários e papéis — #179): `PainelUsuariosTest` (11 casos) cobre a lista
de usuários do admin com papel, situação e contador no subtítulo, os filtros de papel e situação, a
criação pelo painel com senha inicial, papel e `auditoria` (e criar já inativo), a recusa de e-mail
repetido em qualquer caixa e de senha curta no formulário, a edição de nome, e-mail, papel, situação
e nova senha de outro usuário com os quatro eventos de `auditoria` (a senha entra só como
`['senha' => 'definida']`), a própria conta com papel e situação desabilitados e ignorados no
handler, a guarda do último ADMIN ativo em `AlterarPapel`/`DefinirAtivo`, os limites de
`DefinirSenha` (8 caracteres, 72 bytes) e o e-mail repetido em `AtualizarUsuario`, o demo vendo a
lista sem **Novo usuário** nem edição (403 em criar/editar) e o gestor negado, e a rota sem sessão.
Suíte: **347 testes / 2.695 asserções** (25/12/2026)._

_Atualizado em 26/12/2026 (filtro `q=` da listagem): `ContatosTest` ganhou "filtra por nome do lugar
e exige todas as palavras" (comarca, local, nó e o pai do nó, duas palavras em AND). Suíte:
**348 testes / 2.703 asserções** (26/12/2026); a consulta virou uma só, com os nomes distintos
normalizados uma vez — números em `docs/benchmark.md`, Otimização (c)._

_Atualizado em 26/12/2026 (#184 — exceção do openspout): `PainelSemPlanilhaTest` substitui o
`AdminExcecaoTest` e passa a exigir `composer.json` sem `ignore-id` (a exceção saiu com o openspout
4.33.1) além de manter o painel sem `ImportAction`/`ExportAction`. Suíte inalterada em **348 testes
/ 2.703 asserções**; `composer audit` limpo._

_Atualizado em 26/12/2026 (entrada do painel): `PainelLoginTest` (4 casos) cobre a página
`/admin/login` com a identidade nova (moldura `.ramal-login`, malha, textos, `wire:model` em
e-mail/senha), a entrada pelo `App\Filament\Auth\Login`, o alerta de credenciais em português na
chave `credenciais` e os campos vazios; `PainelAdminTest` passa a usar a mesma classe no lugar da
página padrão do Filament. Suíte: **352 testes / 2.738 asserções** (26/12/2026)._

_Atualizado em 26/12/2026 (idade do dado na unidade, ideia 15): `tests/Unit/ProcedenciaTest.php` (21
casos) cobre `Procedencia::idade` (hoje, um dia, doze dias, um mês, três meses, um ano, anos e meses,
data futura, Carbon em outro fuso), `rotulo` (ofício, catálogo da Sede, mês inválido, seed, vazio) e
`resumo`/`linha` (frase sem documento — seed com data não conta —, mais recente com cobertura
parcial, sem sufixo com cobertura completa, `documentos desde` com duas datas, data que não é dia
civil, conjunto vazio); `tests/Feature/IdadeDoDadoTest.php` (5 casos) cobre a linha `.local-idade`
abaixo dos números na unidade (somando os setores) e no local, a frase sem documento no painel e na
ficha, `.ficha-idade` abaixo do endereço e o recorte por canal contando só o impresso, e local sem
contato nenhum sem linha. `SaudeTest` passou a usar `toBeNumeric()` em `banco.latencia_ms` (1,0 ms
chegava como `1` no JSON e reprovava). Suíte: **378 testes / 2.781 asserções** (26/12/2026)._

_Atualizado em 27/12/2026 (login do `/admin` no ar e olhinho da senha): `PainelLoginTest` ganhou um
caso que lê o `src` do JavaScript do Livewire na própria página `/admin/login` e pede a rota
(`/livewire-<hash>/livewire.min.js`): exige 200, `content-type` JavaScript e arquivo com mais de
50 KB (o dist sai por `response()->file()`); o formulário de login passou a `assertSee('method="post"')`
para que, sem JS, o fallback não vire GET com a senha na URL. O caso não pega o defeito de nginx
sozinho — o job `imagem` do `testes.yml` faz o mesmo pedido atravessando o nginx da imagem, que
respondia 404 ao `.js` servido por rota. Suíte: **379 testes / 2.797 asserções** (27/12/2026)._

_Atualizado em 28/12/2026 (revisão do ADMIN na gestão): `PainelAdminTest` ganhou "mostra na consulta
o atalho de volta ao painel só para quem entra nele" (anônimo e conta inativa não veem; ADMIN e DEMO
veem) e "abre o painel com dois temas e o escuro como padrão" (dois botões `fi-theme-switcher-btn`
e nenhum `theme="system"`); `PainelPedidosTest` ganhou "mostra o motivo inteiro na aba Pedidos, sem
cortar no limite da coluna"; `ContatosTest` passou a cobrir a recusa de `fax` na API (o dataset do
caso de tipo inválido ganhou o par `fax`) e `db/verificar-schema.sql` ganhou a invariante "Fax, que
o catálogo do PJES não tem, é recusado" (`23514`). Suíte: **383 testes / 2.815 asserções** (28/12/2026)._

_Atualizado em 28/12/2026 (Painel de Controle como dashboard): `PainelDashboardTest` (6 casos, novo) cobre o `/admin` sem o cartão de boas-vindas e com `Filament::getWidgets()` = `ResumoDaBase`, `FilaDeTrabalho`, `UltimasMudancas`; o Resumo da base do ADMIN com um cartão por lista (Comarcas 3, Locais 2, Nós 4, Contatos 5, Telefones Úteis 2, Usuários 1) e o link de cada Resource; o Resumo do gestor pelo escopo (1, 1, 2, 3, Usuários 1) sem Telefones Úteis nem o link de Úteis; a Fila de trabalho com `50%` e "1 de 2 com documento conferidos · 2 sem documento", "2 aguardando decisão · 3 no total" e os links das telas; o travessão no lugar do percentual quando nenhum contato tem documento; e as seis últimas mudanças em ordem, com `valor: antes → depois 7`, o badge da ação, o autor legível e o link do histórico. Suíte: **389 testes / 2.846 asserções** (28/12/2026)._

_Atualizado em 28/12/2026 (navegação do `/admin`): `PainelAdminTest` ganhou "mostra a sidebar do painel com os três grupos e os itens na ordem do plano" — lê `Filament::getPanel('admin')->getNavigation()` como ADMIN e exige a lista inteira: o bloco sem rótulo de grupo (`Painel de Controle`, `Voltar para a consulta`) e os grupos Estrutura (Comarcas, Locais, Nós), Contatos (Contatos, Telefones Úteis) e Controle (Conferência, Histórico, Pedidos, Usuários). Suíte: **390 testes / 2.847 asserções** (28/12/2026)._

Este documento responde a uma pergunta só: **se eu mudar esta linha, o que acusa?** Ele liga o que hoje
existe separado — o requisito (issue, plano, doc de interface), o teste que o guarda
(`arquivo::nome`) e a invariante de banco (`db/verificar-schema.sql`) que sustenta a regra.

**O que ele não é:** lista de desejos de cobertura. Cada linha diz o que está provado *hoje*; o que não
está aparece na seção [O que não é provado](#o-que-não-é-provado), com o motivo e o gatilho. O v2 não
migra para pytest/Cypress: a suíte dele fica onde está (`diretorio-contatos-v2/scripts/contagens.json`
é o manifesto dele, não deste repositório).

**Regra de honestidade dos números:** contagem que vai para README sai de `.contagens` +
`scripts/verificar-contagens.py` (job `Contagens citadas`), e contagem de teste sai do log do CI, nunca
de estimativa. O texto da #10 citava "66 invariantes" e `scripts/contagens.json` — os dois eram do
tempo da preparação; hoje são **49 invariantes estruturais** (+ idempotência do DDL + reaplicação em banco antigo, 51 PASS no total) e o manifesto
deste repositório é `.contagens`.

## Camadas e onde cada uma roda

| # | Camada | Comando | Onde roda | O que prova |
| :-- | :--- | :--- | :--- | :--- |
| 1 | Estilo | `vendor/bin/pint --test` | CI, todo push/PR | formato PSR-12; não reescreve nada |
| 2 | Tipos | `vendor/bin/phpstan analyse` (nível 5) | CI, todo push/PR | contrato de tipos, `mixed` não passa |
| 3 | Feature | `php artisan test` (Pest) | CI, Postgres 16 com `migrate --seed` | rotas, actions, resources e views |
| 4 | Blade e rotas | job `Blade e rotas (sem servidor)` | CI, todo push/PR | toda view compila e todo `route()` resolve |
| 5 | Acessibilidade | `node tests/acessibilidade/acessibilidade.mjs` | CI, Chromium fixado em `ubuntu-24.04`; `PW_BROWSER=webkit\|firefox` local | axe-core WCAG 2.1 A/AA em 13 telas × 2 temas, alvo ≥ 44 px, foco por Tab, 13 pares de tokens de contraste; WebKit 27.2 medido em 23/12/2026 |
| 6 | DDL e invariantes | `db/testar-schema.sh` | CI (Postgres 16, **sem seed**) e host (com seed) | as 49 invariantes estruturais, a idempotência e a reaplicação em banco anterior à conferência (sem `conferido_em`/`conferido_por`/`ix_contatos_conferencia`); carga e plano só no host |
| 7 | Privacidade | `python3 scripts/varrer_privacidade.py` | CI, todo push/PR | telefone/e-mail reais e marca institucional na árvore versionada |
| 8 | Contrato v2 × v3 | `python3 scripts/comparar-contrato.py --v2 … --v3 …` | CI, `workflow_dispatch` | paridade campo a campo com o v2 |
| 9 | Imagem de produção | `docker build` + `docker run` contra Postgres vazio | CI, todo push/PR | Dockerfile, baseline, entrypoint, `/up` e segundo start |
| 10 | Contagens e SHAs | `scripts/verificar-contagens.py`, `scripts/verificar-shas-citados.py` | CI (`docs.yml`) | número de doc contra manifesto; SHA citado existe no `origin` |
| 11 | Medições de navegador | `tests/medicoes/*.mjs`, `tests/e2e/fumaca.js` | **manual** (não é gate) | geometria do mapa, malha e fumaça do protótipo |

As camadas 1–10 são gate: PR que as reprova não entra na `main` (ruleset `protege-default`). A camada
11 é instrumento de medição — serve para decidir número, não para bloquear merge, e o motivo está em
[O que não é provado](#o-que-não-é-provado).

## Matriz: requisito → teste → invariante

### 1. Contrato de leitura (`/api/v1`)

O contrato é o do v2, congelado em `docs/paridade/esperado.json` e explicado em
`docs/paridade-contrato-v2.md`.

| Rota | Requisito | Prova |
| :--- | :--- | :--- |
| `GET /api/v1/hierarquia` | formato do v2 (comarcas → locais → nós, chaves lógicas) | `HierarquiaTest` — 3 casos: contrato, legenda do mapa, totais da capa |
| `GET /api/v1/busca` | ideia 04: vocabulário do cidadão cai no termo canônico | `BuscaTest` — 9 casos + dataset do léxico; `SinonimoSeederTest` no unitário |
| `GET /api/v1/contatos` | listagem por canal com filtros do v2 (`tipo`, `comarca`, `local`, `no`, `q`) | `ContatosTest` — 8 casos + dataset dos cinco tipos |
| `GET /api/v1/locais` | mapa nome→chave que o comparador consome | `LocaisTest` — 6 casos, 2 datasets (comarca e tipo) |
| `GET /api/v1/locais/{chave}/nos` | nós de 1º nível, `contatos` por subárvore, `contatos_sem_no` | `NosDoLocalTest` — 5 casos, 1 dataset de chaves inválidas |

Nenhuma rota de escrita existe: `/api/v1` é de leitura por decisão (ADR-010 + escopo do `v3.0`).

### 2. Telas públicas

| Rota | Requisito | Prova |
| :--- | :--- | :--- |
| `/` | capa = mapa + lista de comarcas na ordem do catálogo | `HierarquiaTest` (totais), `ComarcasTest` (ordem, painel, disco, legenda) |
| `/busca` | resultados agrupados, corte em 20, expansão dita na tela | `BuscaTelaTest` — 9 casos |
| `/balcao` | mesma consulta de `/busca` com contatos e telefones úteis primeiro, campo focado/selecionado, cópia de telefone/e-mail em um toque fora do link, `?campo=ramal` numérico, estado vazio com sugestões, paginação e mascarado não disca | `BalcaoTest` — 8 casos |
| `/comarca/{chave}` | comarca com números, fóruns e foco do mapa; folha A4 própria com botão Imprimir/Salvar PDF e menu por canal (`?imprimir=`); 302 para o único fórum da comarca (14/12/2026); 404 para inexistente | `ComarcasTest` — 21 casos |
| `/local/{chave}` | fórum, sede e unidade; setor → 302 com âncora; voltar às comarcas com um só fórum e à comarca com 2+; a Sede fala `sede` (nunca "estrutura central"); o botão Imprimir/Salvar PDF e o menu de canais; a linha da idade do dado abaixo dos números | `LocalTest` — 13 casos; `FichaImpressaoTest`; `IdadeDoDadoTest` — 5 casos |
| `/contato/{chave}` | dono mais específico no título (setor, unidade ou fórum/Sede), unidade no fio da trilha, `tipo · descrição`, valor, dono no Maps, 404 para inexistente | `ContatoTest` — 12 casos |
| `/favoritos` e `/favoritos/dados` | chaves de nó em `localStorage`, ordem do navegador, chave morta sai calada; `UTEIS` como favorita de lugar, sem contagem | `FavoritosTest` — 9 casos |
| `/municipio/{ibge}` | comarca existente → 302, 9 sem comarca → estado vazio, fora dos 78 → 404 | `MunicipioTest` — 5 casos + dataset de códigos |
| `/uteis` | 11 números na ordem do seed, `tel:` só para número real e no próprio valor, cabeçalho com ações e sem "voltar", `Úteis` aceso no rail, sem bloco de folhas nem `/listas`, folha impressa própria `.ficha-uteis` na moldura de papel | `UteisTest` — 10 casos |
| `/listas`, `/telefones`, `/whatsapp`, `/emails`, `/ramais` e `*/impressao` | fora do rail e do código (telas desde 18/12/2026, folhas e índice desde 19/12/2026): todas respondem 404 | `FichaImpressaoTest` (caso das rotas mortas) |
| — | Direção A (moldura, rail, painel de 424 px) | medida por `tests/medicoes/enquadramento.mjs`, não por Pest |

### 3. Busca e léxico

| Requisito | Prova |
| :--- | :--- |
| termo do cidadão devolve o mesmo conjunto do termo canônico, em todo o léxico | `BuscaTest`: "devolve o mesmo conjunto da consulta canônica em todo o léxico" |
| sem sinônimo cadastrado, o vocabulário do cidadão não acha nada | `BuscaTest`: "sem sinônimo cadastrado…" |
| acento e caixa não separam resultado | `BuscaTest`: "ignora acento e caixa"; `ContatosTest`: "busca sem acento e por dígito" |
| todas as palavras da mesma frase (E, não OU) | `BuscaTest`: "exige todas as palavras da mesma frase" |
| teto de 20 e total antes do corte | `BuscaTest` e `BuscaTelaTest` (corte e aviso) |
| léxico normalizado, sem repetição, expansão preenchida | `SinonimoSeederTest` (unitário) + invariantes 9–13 |

O corpus de 61 termos e as consultas medidas estão em `docs/busca.md`.

### 4. Mapa e geometria

| Requisito | Prova |
| :--- | :--- |
| 78 municípios da UF 32 versionados, crédito e data | `MalhaTest` — 2 casos |
| lista de comarcas do mapa (chave, IBGE, contagem) para disco e hachura | `MalhaTest` + `ComarcasTest` ("entrega disco de densidade…") |
| enquadramento 8,25 / 7,75 / 6,75; legenda e inset como obstáculo | `tests/medicoes/enquadramento.mjs` (manual; falha com "mapa ausente" se a malha não estiver publicada) |
| `window.__malha` com 78 polígonos e 9 sem comarca | `MalhaTest` (contagem contra `comarcas.codigo_ibge`) |
| payload de `pinos`: só fórum ativo com coordenada, `aprox` pela precisão, sem Sede | `MapaPinosTest` — 3 casos |
| pinos na tela (13 px em alvo de 44 px, zoom 10,25, espelho cartão↔pino) e clique no município do inset | `tests/medicoes/pinos.mjs` (manual; mesma regra do enquadramento) |
| legenda no celular (botão ⓘ de 44 px, cartão 176 px acima da folha, Esc devolve foco) e primeiro toque no pino (folha `cheia` → `meia`, dica acima da folha com pan só do excesso; pino no pé, no topo e na borda direita) | `tests/medicoes/celular.mjs` (manual; viewport 390×844 com toque real via `page.touchscreen.tap`) |

Geometria é medida na régua, não no Pest: ela depende de viewport e de asset compilado, e o Pest roda
com `withoutVite()` — por desenho, o HTML sai sem CSS.

### 5. Impressão

| Requisito | Prova |
| :--- | :--- |
| ficha da unidade inteira, setores abertos, A4 retrato em duas colunas | `FichaImpressaoTest` |
| fórum e Sede também têm ficha, descendo a árvore de unidades e setores; olho `Ficha A4 · Unidade/Fórum/Sede` e moldura de papel (marca + data, Georgia, fio, cabeçalho/rodapé de página repetidos); papel branco no print | `FichaImpressaoTest` (3 casos + os 2 do `@page` e do tipo/`›`) |
| menu do botão Imprimir/Salvar PDF com "Todos os canais" e só os canais existentes no local, com contagem; o botão principal imprime a ficha inteira em um clique (`window.print()`) | `FichaImpressaoTest` (caso do menu e do `?imprimir=todos`) |
| `?imprimir=<canal>` recorta a ficha (canal no olho e no cabeçalho de página, sem blocos vazios, `XXXX` preservado), abre a impressão ao carregar e `afterprint` limpa a URL; canal inexistente cai na ficha inteira sem abrir a impressão | `FichaImpressaoTest` (4 casos de canal e o de valor desconhecido) |
| folha A4 da comarca com o mesmo controle dividido e menu só com os canais existentes nela (`?imprimir=todos\|<canal>`), com contagem; o botão principal imprime a folha inteira | `ComarcasTest` (casos do menu e do `?imprimir=todos`) |
| `?imprimir=<canal>` na comarca recorta a folha (fóruns sem o canal somem, bloco direto vira `<Canal> do fórum`, grupo com `N unidades · N <canal>`, cabeçalho com `fóruns com <canal>`, `unidades com <canal>` e `<canal>`), abre a impressão ao carregar e `afterprint` limpa a URL; canal desconhecido cai na folha inteira sem abrir | `ComarcasTest` (casos de ramais, e-mails e desconhecido) |
| canal pedido que não existe na comarca zera as três contas e mostra `Nenhum <singular> nesta comarca.`, sem grupos nem blocos falsos | `ComarcasTest` (caso do WhatsApp) |
| no recorte, a primeira conta do cabeçalho conta os lugares que têm o canal (unidades/setores e o próprio fórum/Sede/unidade, quando tem o canal direto), com o rótulo `locais com <canal>`; a ficha inteira também conta `locais` (unidades/setores mais o bloco direto do local) | `FichaImpressaoTest` (casos da conta no recorte e da ficha inteira do fórum com 2 unidades + fórum = 3; Sede 2; unidade 3) |
| no recorte, o bloco direto do local nomeia o canal (`Telefones do fórum`, `Ramais da unidade`, `E-mails da unidade`, `WhatsApp do fórum`) em vez de `Contatos da(o) …` | `FichaImpressaoTest` (casos de telefones, e-mails, ramais, WhatsApp e Sede) |
| bloco só de ramal imprime o número à esquerda e o papel à direita; papel que repete o título do bloco sai uma vez só | `FichaImpressaoTest` (caso do número à esquerda) |
| folha própria de `/uteis` com um bloco por serviço, o painel fora do print e as contagens `serviços` e `números` no cabeçalho | `UteisTest` (caso da folha impressa) |
| `/listas` e as quatro folhas globais `*/impressao` não existem mais (404) | `FichaImpressaoTest` (caso das rotas mortas) |
| cabeçalho e rodapé repetidos a cada folha pelos margin boxes do `@page` (`@top-left`, `@top-right` `folha N de M`, `@bottom-left`, `@bottom-right`), topo calado em `@page :first`, sem `.ficha-pe` em fluxo; tipo homogêneo na contagem à direita (`RAMAL · 1`) e `›` preso ao termo seguinte (NBSP) | `FichaImpressaoTest` (casos do `@page` e do tipo/`›`) |
| folha curta por volume (até 4 blocos, ou até 8 blocos e 14 linhas) e `/uteis` em uma coluna com corpo maior (título 10 pt, linha 1,4 mm, valor 11,5 pt) | `FichaImpressaoTest` e `UteisTest` (classificação `ficha-corpo--curta` no HTML; medição em PDF A4 em `docs/medicao-do-mapa.md`) |

O `@media print` das telas de consulta imprime só a página; a ficha A4 é uma `section` oculta na
tela e testada no HTML — o PDF filtrado (`?imprimir=ramais` → 1 página, papel branco) é medido à
mão com `Page.printToPDF` e a receita está em `docs/plano-v3.md` e na skill do projeto. A busca
inversa de um ramal ou contato ("quem é o ramal 1234?") não tem folha global: é a busca em
`/busca`, e os canais de um local saem pelo menu do botão de imprimir.

### 6. Escopo e autorização

| Requisito | Prova |
| :--- | :--- |
| admin edita tudo; `DEMO` só lê; `EDITOR` edita dentro do escopo (papel único desde 29/12/2026, ADR-012) | `EscopoTest` — 12 casos, sem HTTP; `PapelUnicoTest` — 4 casos |
| acesso de nó cobre o nó e os filhos, sem subir para o local | `EscopoTest`: "faz o acesso de nó cobrir…" |
| `MUN0000` é local (Sede); chave órfã ou de outro nível é recusada | `EscopoTest`: "aceita a Sede como local…", "recusa chave órfã…" |
| `papel`/`ativo` fora do mass assignment | `EscopoTest`: "barra papel e ativo no mass assignment" |
| criar/trocar papel/desativar e revogar acesso deixam retrato em `auditoria` | `EscopoTest` (2 casos) |
| a mesma regra vale na consulta de contatos | `EscopoTest`: "aplica o mesmo escopo na consulta de contatos" |

Desde 24/12/2026 existe o `/admin` com login e os Resources de Comarcas, Locais, Unidades (o
Resource `No`, rota `/admin/nos`), Contatos e Úteis: a Policy ganhou
`viewAny`/`create`/`update`/`delete`, `PainelAdminTest` cobre rota e escopo do primeiro Resource e
`PainelLocaisTest`, `PainelNosTest`, `PainelContatosTest` e `PainelUteisTest` fazem o mesmo para Locais, Unidades, Contatos e Úteis (contra Postgres, nunca SQLite — F-14). Cada novo
Resource herda a Policy e exige o mesmo teste; a
paridade dos 36 casos do v2 está mapeada em `docs/paridade-testes-v2.md`.
Desde 25/12/2026 o Resource **Usuários** (`/admin/usuarios`) tem Policy própria,
`UsuarioPolicy` — qualquer usuário ativo lê, só ADMIN ativo cria e edita, `delete` não existe (a
conta sai de circulação por `DefinirAtivo`) —, e `PainelUsuariosTest` (11 casos) cobre lista,
filtros, criação, edição, senha, a guarda do último ADMIN ativo e o bloqueio de demo e gestor.
Desde 28/12/2026 o dashboard do `/admin` conta pelo `getEloquentQuery` de cada Resource — o mesmo
número da lista —, e `PainelDashboardTest` cobre a contagem no escopo do gestor, os Telefones úteis
só para ADMIN/DEMO e a fila da Conferência e dos Pedidos de acesso.

_Atualizado em 29/12/2026 (sidebar do gestor e caixa de frase): `PainelAdminTest` ganhou "mostra ao gestor só as abas do escopo dele, sem Telefones úteis" — a sidebar do gestor (comarca) mantém os quatro grupos, com `Contatos` só com "Contatos", e o editor de unidade é conferido do mesmo jeito —, e `PainelUteisTest` passou a exigir o título "Telefones úteis" na listagem (`UtilResource::getTitleCasePluralModelLabel()`, que também vale para a aba e para o cartão do dashboard; o Filament montava "Telefones Úteis" por `ucwords`). Suíte: **392 testes / 2.850 asserções**._

_Atualizado em 29/12/2026 (rótulos e SVG próprio): com **Visão geral** (`App\Filament\Pages\Dashboard`), **Unidades** (Resource `No`) e **Pedidos de acesso** na sidebar, `PainelAdminTest` ganhou um teste que cobra o SVG próprio de Unidades no menu (`HtmlString` com o organograma 24×24), `PainelDashboardTest` passou a exigir o título **Visão geral** e os cartões **Unidades**, e `PainelNosTest` exige "Unidades" e "Unidade pai" na listagem. Suíte: **393 testes / 2.856 asserções** (+1 teste, +6 asserções)._

_Atualizado em 29/12/2026 (fone com ondas em Telefones úteis): `PainelAdminTest` ganhou "mostra o fone com ondas de Telefones úteis no menu e no cartão, no lugar do Heroicon" — cobra `UtilResource::getNavigationIcon()` como `HtmlString`, o caminho do fone com ondas e a escala 0,975 no `/admin` —, e o menu de **Telefones úteis** usa o mesmo glifo do rail público no lugar do `Heroicon::OutlinedPhoneArrowUpRight`. Suíte: **394 testes / 2.860 asserções** (+1 teste, +4 asserções)._

_Atualizado em 29/12/2026 (subtítulos e grupo Canais): `PainelAdminTest` ganhou "dá subtítulo a todas as abas do painel com a contagem do que a tela mostra" — cria comarca, local, unidade, contato e três telefones úteis em dois serviços e confere o subtítulo de `/admin`, `/admin/comarcas`, `/admin/locais`, `/admin/nos`, `/admin/contatos` e `/admin/uteis` —, e o teste de escopo do gestor confere que o subtítulo de Comarcas conta só a comarca dele; as expectativas de sidebar passam a exigir o grupo **Canais** (o item **Contatos** não muda). Suíte: **395 testes / 2.873 asserções** (+1 teste, +13 asserções)._

_Atualizado em 29/12/2026 (topo do painel e coluna de ações): o teste de subtítulos virou "leva a contagem das listas e o progresso das filas para a legenda da tabela e tira o subtítulo da Visão geral" — cobra as nove legendas em `<p class="ramal-legenda-tabela">` (`/admin/comarcas`, `/admin/locais`, `/admin/nos`, `/admin/contatos`, `/admin/uteis`, `/admin/usuarios`, `/admin/conferencia`, `/admin/historico` e `/admin/pedidos`) e a ausência de "Resumo da base, fila de trabalho e últimas mudanças" no `/admin` —, e `PainelAdminTest` ganhou "tira a trilha Recurso › Listar e o subtítulo do cabeçalho das nove abas", que percorre as nove rotas e exige `fi-breadcrumbs` e `fi-header-subheading` fora do HTML; o teste de escopo do gestor segue conferindo a contagem de Comarcas. Suíte: **396 testes / 2.908 asserções** (+1 teste, +35 asserções)._

_Atualizado em 29/12/2026 (favicon do painel): `PainelLoginTest` ganhou "pede o favicon do painel em caminho relativo, para não cair em conteúdo misturado" — pede `/admin/login` e exige `<link rel="icon" href="/favicon.svg"` no HTML, sem `http://localhost/favicon.svg`: `AdminPanelProvider` usava `->favicon(asset('favicon.svg'))`, que monta a URL absoluta com o `APP_URL` do painel (http em produção) e o Chromium bloqueava o ícone por conteúdo misturado em toda página do `/admin`; agora é `->favicon('/favicon.svg')`, o mesmo formato do `layouts/consulta.blade.php`. O caso passa em qualquer `APP_URL`; a prova em produção é o console limpo no `/admin`. Suíte: **397 testes / 2.911 asserções** (+1 teste, +3 asserções)._

_Atualizado em 29/12/2026 (nomes longos em Unidades e dicas de hover em Pedidos): `PainelNosTest` ganhou "quebra os nomes longos de Unidade, Local e Unidade pai para a tabela caber" — cria um local, uma unidade raiz e um filho e exige `fi-ta-text fi-wrapped` nas cinco células de nome das duas linhas (Unidade e Local na raiz; Unidade, Local e Unidade pai no filho; sem `wrap()` a contagem é zero e a tabela pedia 1.017 px em 982 na página de nomes longos, 1.101 com a coluna de ações) —, e `PainelPedidosTest` ganhou "explica no hover o efeito de cada botão: aprovar e recusar têm dicas próprias" — o HTML do `/admin/pedidos` traz `content: 'Vincula o usuário e concede o acesso pedido'` no Aprovar e `content: 'Marca o pedido como recusado e guarda o motivo'` no Recusar (antes os dois traziam o texto do Aprovar). Suíte: **399 testes / 2.916 asserções** (+2 testes, +5 asserções)._

_Atualizado em 29/12/2026 (coluna e filtro de arquivamento fora das listas): `PainelAdminTest` ganhou "não mostra a coluna nem o filtro de arquivamento nas listas de comarcas, locais e unidades" — monta `ListComarcas`, `ListLocais` e `ListNos` e exige `assertTableColumnDoesNotExist('arquivado_em')` e `getTable()->getFilter('arquivado_em')` nulo nas três, porque o arquivamento não será usado no projeto; a coluna e o filtro saíram de `ComarcasTable`, `LocaisTable` e `NosTable`. Suíte: **400 testes / 2.922 asserções** (+1 teste, +6 asserções)._

_Atualizado em 29/12/2026 (arquivamento removido do banco e das regras): a migration `000008` derrubou `arquivado_em`/`arquivado_por`/`arquivado_motivo` de `comarcas`, `locais` e `nos` e o `db/schema.sql` perdeu as colunas e os cinco predicados `WHERE arquivado_em IS NULL` dos índices; `db/verificar-schema.sql` ganhou a invariante negativa (33) e perdeu o teste de subárvore, ficando com **49 invariantes estruturais** (51 PASS com idempotência e reaplicação). Os testes que provavam 404/302/filtro por arquivamento saíram ou encolheram, e `MunicipioTest` perdeu o caso "não redireciona com comarca arquivada". Suíte: **397 testes / 2.908 asserções** (3 casos a menos)._

_Atualizado em 29/12/2026 (marca do painel com o selo gestão): `PainelAdminTest` ganhou "usa a marca da consulta no painel, com o selo gestão no lugar do ponto médio" — exige o lockup `ramal-logo-nome` + `ramal-logo-selo` no HTML (topbar e cabeçalho da gaveta, que fica no DOM mesmo escondido), o `style="height: 1.625rem;"` do `brandLogoHeight` e o `<title>` "Ramal · gestão"; o wordmark visível deixa de carregar o "· gestão" do `brandName`. Suíte: **398 testes / 2.912 asserções** (+1 teste, +4 asserções)._

_Atualizado em 29/12/2026 (selo único nas três telas e topbar do painel no bloco da consulta): `PainelAdminTest` passou a chamar "usa a marca da consulta no painel, com o descritor e o selo gestão no canto direito" e cobra o lockup `ramal-logo-nome` + `ramal-logo-desc` nas duas cópias do HTML (topbar e cabeçalho da gaveta, que fica no DOM mesmo escondido), o `style="height: 1.625rem;"`, a ausência de `ramal-logo-selo` e o `.selo.ramal-selo` uma vez dentro de `.fi-topbar-end`; `HierarquiaTest` e `PainelLoginTest` passaram a cobrar as classes `selo selo-demo` e `selo rl-selo` no HTML, para a pílula compartilhada (`resources/css/selo.css`) não sair de uma das três telas. Suíte: **398 testes / 2.919 asserções** (+7 asserções)._

### 7. Banco: as 49 invariantes estruturais

`db/verificar-schema.sql` guarda as regras que o banco não deixa violar. "Quem pode violar hoje" é a
coluna que importa: **a aplicação não escreve**, então quase tudo é guardado só pelo DDL — a coluna
"teste exigido quando houver escrita" é o débito que o item 6 assume.

| # | Invariante (paráfrase fiel do rótulo) | Prova hoje | Teste exigido com escrita |
| :-- | :--- | :--- | :--- |
| 1 | as 9 tabelas do baseline existem | job `DDL e invariantes`; migration baseline | — |
| 2 | `busca_digitos`/`busca_texto` são calculadas na escrita | DDL (trigger) | ao editar contato |
| 3 | grafia com ponto normaliza para só dígitos | DDL | ao editar contato |
| 4 | fixo sem hífen normaliza para 10 dígitos | DDL | ao editar contato |
| 5 | busca por prefixo de DDD+9 acha os três móveis | `BuscaTest`/`ContatosTest` (leitura) | — |
| 6 | trecho no meio do número acha a grafia com ponto | `ContatosTest` (leitura) | — |
| 7 | busca sem acento e sem caixa acha "Cartório" | `BuscaTest` (leitura) | — |
| 8 | `norm_texto` serve para qualquer tabela | DDL + leitura | — |
| 9 | sinônimo recusa termo com acento ou caixa | `SinonimoSeederTest` | admin de léxico |
| 10 | sinônimo recusa expansão vazia | `SinonimoSeederTest` | admin de léxico |
| 11 | sinônimo recusa termo repetido | `SinonimoSeederTest` | admin de léxico |
| 12 | sinônimo aceita termo normalizado com expansão | `SinonimoSeederTest` | admin de léxico |
| 13 | o léxico lê a chave normalizada de volta | `BuscaTest` (leitura) | — |
| 14 | fórum sem comarca é recusado | DDL | criar/editar local |
| 15 | Sede com comarca é recusada | DDL | criar/editar local |
| 16 | chave de local fora do formato é recusada | DDL | criar/editar local |
| 17 | dois fóruns homônimos na mesma comarca são recusados | DDL | criar/editar local |
| 18 | nome igual em comarca diferente é permitido | DDL | criar/editar local |
| 19 | nó sem local é recusado | DDL | criar/editar nó |
| 20 | irmãos homônimos são recusados | DDL | criar/editar nó |
| 21 | nó novo entra com pai nulo | DDL | criar nó |
| 22 | nó apontando para si mesmo é recusado | DDL | editar nó |
| 23 | e-mail sem arroba é recusado | DDL | editar contato |
| 24 | telefone com letras é recusado | DDL | editar contato |
| 25 | contato sem valor é recusado | DDL | editar contato |
| 26 | contato sem local é recusado | DDL | editar contato |
| 27 | tipo de contato fora da lista é recusado | DDL | editar contato |
| 28 | chave de contato duplicada é recusada | DDL | criar contato |
| 29 | dois e-mails no mesmo nó com descrições diferentes convivem | DDL | criar contato |
| 30 | apagar local com nós é bloqueado | DDL (FK sem cascata) | excluir local |
| 31 | apagar nó com contato é bloqueado | DDL | excluir nó |
| 32 | apagar comarca com fórum é bloqueado | DDL | excluir comarca |
| 33 | as três tabelas não têm colunas `arquivado_*` | DDL + `db/testar-schema.sh` (invariante negativa) | — |
| 34 | Fax, que o catálogo do PJES não tem, é recusado | DDL | editar contato |
| 35 | trigger mantém `atualizado_em` | DDL | editar qualquer linha |
| 36 | histórico aceita autor opaco + `request_id` | DDL | escrever histórico |
| 37 | autor com CRLF é recusado no histórico | DDL | escrever histórico |
| 38 | histórico sem `antes` nem `depois` é recusado | DDL | escrever histórico |
| 39 | histórico aceita entidade `util` | DDL | escrever histórico |
| 40 | histórico recusa entidade de auditoria administrativa | DDL | escrever histórico |
| 41 | procedência consultável por `fonte` | `ContatoTest` (selo), `UteisTest` (aviso único) | editar procedência |
| 42 | `/contatos?local=` só com `no_id` nulo devolve o bloco do local | `ContatosTest` (filtro por local) | — |
| 43 | escopo por comarca resolve por `local.comarca_id`, sem `COALESCE` | `EscopoTest` | — |
| 44 | local aceita uma coordenada aproximada | DDL | carga de coordenada (`db/carregar-geo.py`) |
| 45 | segunda coordenada para o mesmo local é recusada | DDL | carga de coordenada |
| 46 | precisão fora da lista (`endereco`/`cep`/`municipio`/`manual`) é recusada | DDL | carga de coordenada |
| 47 | latitude fora da faixa é recusada | DDL | carga de coordenada |
| 48 | coordenada sem fonte é recusada | DDL | carga de coordenada |
| 49 | apagar local leva a coordenada junto | DDL (cascata) | excluir local |

As 21 invariantes de **carga** e as 7 de **plano** também rodam em `db/testar-schema.sh`, mas só com
`SEED_JSON` — o job do CI roda sem seed, de propósito (não pendurar o CI de push na disponibilidade do
repositório irmão). Medida de hoje no host: **79 PASS** (49 estruturais + idempotência + reaplicação
em banco antigo + 21 de carga + 7 de plano).

### 7b. Capa por CEP (ideia 01, #5)

A feature mudou a capa, não o contrato de leitura: o CEP vive na query (`/?cep=`), não em sessão. O
que os testes provam — e o que eles deliberadamente não provam:

| Requisito | Prova |
| :--- | :--- |
| Sem CEP, a capa é o catálogo (nada quebra) | `MapaPorCepTest`: "abre sem CEP com o campo e a ordem do catálogo" |
| CEP válido ordena por distância e mostra km | `MapaPorCepTest`: "ordena as comarcas pela distância"; ordem extraída dos `data-comarca` |
| Comarca sem coordenada vai ao fim, com traço | o mesmo teste (São Mateus no fixture, sem `locais_geo`) |
| O mapa recebe o ponto de partida | o mesmo teste: `"origem":{...}` no `#malha-dados` |
| CEP malformado, inexistente ou API fora do ar não derrubam a capa | 3 casos (`assertOk` + aviso + catálogo) |
| A coordenada do CEP é consultada uma vez | `Http::assertSentCount(1)` em duas requisições |
| Haversine e normalização | `DistanciaTest` (3 casos + dataset de 9 grafias) |
| Regras de `locais_geo` no banco | invariantes 44–49 do `verificar-schema.sql` |

**O que não é provado:** a geocodificação em si (rede, Nominatim/BrasilAPI) e a precisão da coordenada
— o CSV é dado derivado, fora do git, e a tela declara o grau (`endereco`, `cep`, `municipio`) em vez
de prometer rua. Remedido em 18/12/2026: 73 de 73 locais com coordenada, os 73 em nível de endereço
(72 fóruns + Sede, esta pelo endereço oficial do Palácio da Justiça), nenhum pino vazado.

### 8. Deploy e imagem

| Requisito | Prova |
| :--- | :--- |
| o Dockerfile constrói com contexto na raiz e o DDL entra na imagem | job `Imagem de produção` |
| `migrate --force` cria as 19 tabelas num Postgres vazio | mesmo job (mede `migrations` = 9 e as 19 tabelas) |
| `GET /healthz` responde 200 com `ok`, `banco.ok`, `latencia_ms` numérico e `commit` nulo (sem `RENDER_GIT_COMMIT` no job) | mesmo job (último passo, `jq -e`) |
| o léxico de sinônimos entra no boot (61 termos) | mesmo job (mede a expansão de um termo) |
| `/up` não toca no banco | mesmo job (`/up` responde com o banco recém-subido) |
| toda URL gerada sai em `https://` atrás do proxy do Render (assets do `@vite`, `href`, `action`) | `HttpsTest` — 2 casos: `X-Forwarded-Proto: https` confiado (`trustProxies`) e `forceScheme` com `APP_ENV=production` |
| segundo start (wake do free tier) não quebra | mesmo job (`docker restart`) |
| seed do host leva a base a 69 · 73 · 856 · 1.807 | medido à mão: `db/carregar-seed.py` + `psql`, conferência do README |

O runbook vive no §Deploy do `README.md`; o ensaio do seed (schema + carga em banco vazio) foi refeito
em 11/12/2026 e fechou a mesma linha de conferência.

### 9. Privacidade e documentação

| Requisito | Prova |
| :--- | :--- |
| nenhum telefone/e-mail real nem marca institucional na árvore | `varrer_privacidade.py` (job), com `.privacidade-sinteticos` para fixture |
| fixture sintética casa com a allowlist, forma por forma | a varredura falha quando só uma grafia está declarada |
| número citado em doc existe no manifesto | `verificar-contagens.py` (job) |
| SHA citado em doc existe no `origin` | `verificar-shas-citados.py` (job) |
| exemplo de telefone em formulário é isento (`3333-00NN`) | o job de privacidade varre `.github/` também |

### 10. Observabilidade barata (item 11, #178)

| Requisito | Prova |
| :--- | :--- |
| `/healthz` responde 200 com `ok`, `banco.ok`, `latencia_ms` e commit de 7 caracteres; `Cache-Control: no-store`; sem cookie de sessão | `SaudeTest` — 2 casos (forma e `no-store`) |
| `/healthz` responde 503 com `ok: false` quando o banco não responde | `SaudeTest` (`BancoVivo` trocado no container) |
| `/healthz` e `/up` não entram no `eventos`; o `/up` continua 200 sem tocar no banco | `SaudeTest` + job `Imagem de produção` |
| contagem por padrão de rota (`local/{chave}`), nunca o caminho concreto; soma no mesmo registro do dia | `ObservabilidadeTest` — 2 casos |
| 404 conta como `(sem rota)` com status 404 | `ObservabilidadeTest` |
| resumo do dia: total, erros (≥400), erros de servidor (≥500), `por_status` e top 5 rotas ordenadas | `ObservabilidadeTest` (`ResumoDiario::doDia`) |
| resumo impresso no log na primeira requisição de outro dia, uma vez só (marcador em cache) | `ObservabilidadeTest` (data viajada + `Log::spy`) |
| `php artisan eventos:resumo --dia=` imprime console e log; recusa data inválida; dia vazio diz "nenhuma requisição" | `ObservabilidadeTest` — 3 casos |
| canal `json` emite uma linha JSON por evento, com `message`, `level_name` e `context` | `ObservabilidadeTest` (stream temporário + `JsonFormatter`) |

Em produção o `render.yaml` fixa `LOG_CHANNEL=json` e `LOG_LEVEL=info`; a prova de que a linha sai
formatada no stderr do container é o mesmo par canal+formatter do teste acima, não um `docker logs`
medido no job — e o resumo na virada do dia com `CACHE_STORE=database` só se mede no Render.

## O que não é provado

| Lacuna | Por que | Gatilho para fechar |
| :--- | :--- | :--- |
| **Escrita (demais telas)** (excluir, editar sinônimo) | o `/admin` já edita Comarcas, Locais, Nós, Contatos, Úteis e Usuários, cria e remove Contatos/Úteis, decide Pedidos, confere e define senha, tudo testado contra Postgres (F-14); exclusão de estrutura e o léxico de sinônimos ainda não têm tela | item 6 — cada tela herda a Policy e exige teste de rota contra Postgres, nunca SQLite (F-14) |
| **Invariantes de carga no CI** | dependem do seed do v2, que mora no repositório irmão | rodar `db/testar-schema.sh` com `SEED_JSON` antes de release (hoje feito à mão: 79 PASS no host) |
| **Geometria do mapa** (enquadramento, discos, legenda, inset) | depende de viewport, CSS compilado e `window.__malha`; o Pest roda `withoutVite()` | já existe a régua (`tests/medicoes/`); virar gate quando o e2e do mapa tiver alvo versionado |
| **Fumaça de console (`pageerror === 0`)** | `tests/e2e/fumaca.js` mede o protótipo, que é gitignored | no dia em que a rota com `#mapa` existir no `apps/web`, o mesmo script aponta para a URL do app |
| **Ficha A4 impressa** | é `<section>` oculta; a régua de 44 px não a alcança | provada por Pest (HTML inteiro) e por PDF medido à mão |
| **Contraste em cima do mapa** | o `color-contrast` do axe fica em `incompletos` quando o texto é sobreposto pelo mapa ou imagem; os 13 pares cobrem a paleta declarada, não cada pixel do Leaflet | revisão manual nos dois temas; texto novo dentro do mapa entra com o par medido |
| **`unidade_id` e `contatos_q` no contrato** | o v2 resolve por id interno e o `q` dele lê `nome`/`cargo`, colunas que o modelo não tem | diferença declarada em `docs/paridade-contrato-v2.md`; não é lacuna de teste |
| **Léxico editável** (admin de sinônimos) | não existe tela; o léxico entra pelo seeder | item 6 (Resources restantes) |
| **Resumo diário na virada do dia no Render** (`CACHE_STORE=database`, sem tráfego à meia-noite) | o gatilho é a primeira requisição de outro dia; a suíte prova com cache em array e data viajada | conferir no log do Render depois do primeiro dia com tráfego; `php artisan eventos:resumo --dia=` lê o mesmo cálculo sob demanda |
| **Carga e desempenho sob concorrência** | não há produção ainda | depois do deploy, com métrica real |
| **Safari real do iPhone** | o WebKit 27.2 do Playwright (mesmo motor) passou as 13 telas × 2 temas em 23/12/2026, com `PW_BROWSER=webkit`; não houve iPhone físico | abrir no aparelho quando houver acesso; a régua é o mesmo comando |

## Fila anotada da §13 do plano (F-13 a F-17)

A §13 do `docs/plano-v3.md` listou cinco testes a escrever quando a primeira rota existisse. Estado em
11/12/2026:

| # | Teste | Estado |
| :-- | :--- | :--- |
| F-13 | payload por rota contra `docs/paridade/esperado.json` | **coberto em parte**: `HierarquiaTest` afirma o shape da hierarquia; as demais rotas são afirmadas por comportamento, não por fixture |
| F-14 | escrita contra Postgres no CI | **coberto em parte**: `/admin` edita Comarcas, Locais, Nós, Contatos, Úteis e Usuários contra Postgres em `PainelAdminTest`, `PainelLocaisTest`, `PainelNosTest`, `PainelContatosTest`, `PainelUteisTest` e `PainelUsuariosTest`; faltam as telas que não existem (excluir estrutura, léxico) |
| F-15 | portar os 9 testes de procedência do v2 | **coberto em parte**: selo e aviso provados por `ContatoTest`/`UteisTest`; a edição de contato e de telefone útil pelo `/admin` grava `fonte = edição manual` com a data de hoje, como no v2 (`PainelContatosTest`, `PainelUteisTest`); herança e casos do v2 ainda por portar |
| F-16 | smoke de console (Playwright) | **aberto**: a sonda manual existe, o gate não |
| F-17 | RBAC e escopo | **coberto nos 12 casos sem HTTP e nas rotas do `/admin` de Comarcas, Locais, Nós, Contatos, Úteis e Usuários** (login, escopo, edição; Úteis só com escopo total; Usuários com `UsuarioPolicy` própria); falta repetir para telas futuras |

## Regras de manutenção

1. **Requisito novo entra com a linha na matriz no mesmo PR.** Requisito sem teste é linha na seção de
   lacunas, com motivo — nunca ausência silenciosa.
2. **Teste que sai muda o número no mesmo commit.** A contagem citada em README/plano sai do log do CI;
   contagem do seed sai de `.contagens`. `verificar-contagens.py` roda no CI e acusa a divergência.
3. **Invariante nova no `db/verificar-schema.sql` ganha a linha correspondente aqui** — e, se a
   aplicação puder violá-la, o teste de aplicação junto. A contagem de invariantes aparece em cinco
   documentos (README, `db/README`, plano §14, ADR-010 e a nota de continuidade): atualize todas na
   mesma rodada.
4. **Documento de teste não promete gate que não existe.** Se a prova é manual, escreva "manual" e o
   comando — a régua que ninguém roda não é gate, e chamar de gate o que é medição é o jeito mais
   barato de mentir no relatório.

_Atualizado em 29/12/2026 (papel único `EDITOR`): `GESTOR_COMARCA` saiu do modelo (ADR-012) — `PapelUnicoTest` (4 casos) cobre os três papéis e os mapas de rótulo/descrição, a recusa do papel extinto em `CriarUsuario` e `AlterarPapel`, o sufixo do autor no histórico (`Historico::autorDe`) e a conversão de uma conta `GESTOR_COMARCA` em `EDITOR` pela migration `0001_01_01_000009_papel_unico_editor.php`, com o CHECK `usuarios_papel_check` recusando o papel antigo (SQLSTATE 23514). Os testes de escopo passam a criar `EDITOR` (a factory perdeu `gestor()`) e a troca de papel nos testes de usuários usa `DEMO`; `PainelUteisTest` chama o perfil de comarca de "editor com acesso de comarca". A tabela de `usuarios` fica com 3 papéis e a suíte vai a **402 testes / 2.933 asserções** (+4 testes, +14 asserções)._

_Atualizado em 30/12/2026 (gaveta do painel no celular): `PainelAdminTest` ganhou o caso do botão **Fechar navegação** — uma vez no HTML, dentro do `.fi-sidebar-header` depois do logo, com `aria-label` e `x-on:click="$store.sidebar.close()"` —, e a suíte vai a **403 testes / 2.940 asserções** (+1 teste, +7 asserções). As medições de alvo de toque (44 px abaixo de 1024 px), overflow (320–414) e campos de 16 px no celular são prova manual em Playwright/WebKit e Chromium, não gate: o `acessibilidade.mjs` só percorre rotas públicas._

_Atualizado em 31/12/2026 (remediação da auditoria): `SegurancaDaFolhaTest` (escape `\3C`/`\3E` e recusa de `<>` nos forms), `ContatoDaSedeTest` (Sede `MUN0000` sem comarca), `DecisaoDePedidoTest` (dupla aprovação e concessão com trava no Postgres), `LimitesDeRequisicaoTest` (429 em API, busca, balcão, favoritos e CEP), `ConsultasEmLoteTest` (orçamento de consultas em comarca e histórico), `AutorizacaoDeAcoesTest` (Gate dentro das Actions de usuário, validação de nome/e-mail e pedido com e-mail inválido), `CacheDeComarcasTest` (cache e invalidação de `ListarComarcas`), `BlindagemDeProducaoTest` (sessão segura, CORS, proxies confiáveis, token do `/healthz` e headers do nginx) e `ConsultasDeApoioTest` (uma carga de `TelefoneUtil`, CTE única e JSON corrompido em `ListarContatos`). A suíte vai a **432 testes / 3.087 asserções** (+29 testes, +147 asserções). O upsert síncrono em `eventos` (`B-12`) foi mantido como está e documentado no código: não há Redis nem fila no Render free, e o contrato de privacidade/observabilidade não muda._
