# Medição do mapa — o recorte da fatia 2 (#75)

A fatia 2 troca a capa por mapa + lista de comarcas. Antes de desenhar, o que precisa existir é a
**régua**: os números que a tela tem de bater e o contrato mínimo para que ela seja medida. Sem isso,
"o mapa está bom" volta a ser opinião, e o protótipo já fixou os números em §5 do `plano-v3.md`.

Este documento é o recorte de medição, não a especificação visual — a especificação é o §5.

## Números que a tela tem de bater

| O que | Referência | Onde foi medido |
| --- | --- | --- |
| Enquadramento da home | **zoom 8,25** em 1440×900 (área livre 896 × 788 px) | protótipo e v3, `enquadramento.mjs` |
| Enquadramento em janela baixa | **zoom 7,75** em 1408×768 (área livre 656 px de altura; a 8,25 o estado mede 783) | protótipo e v3, `enquadramento.mjs` |
| Enquadramento da comarca | **zoom 12,5** em 1440×900 | `plano-v3.md` §5 (passo 4) |
| Enquadramento no celular | **zoom 6,75** em 390×844 | protótipo e v3, `enquadramento.mjs` |
| Área livre (retângulo do enquadramento) | rail 64 + 28 à esquerda · painel 424 + 28 à direita · 28 acima e abaixo (topbar 56 entra no topo) | protótipo e v3 |
| Inset "Grande Vitória" | **160 × 264 px** (era 144×208; 112×208 entre 13 e 14/12), 16 px à direita do rail e **36** do pé (caixa em `x 80`, `y 600` em 1440×900, acima do crédito do IBGE), só com **zoom < 9,5** e viewport **≥ 1280** — 160 é o mínimo em que a dica de 91 px cabe em qualquer direção sem cortar | v3, `enquadramento.mjs` (14/12/2026) |
| Controle de zoom | dois botões de **44 × 44 px** (grupo 46 × 90), no alto à direita: **28 px** do topo e borda direita na da legenda (painel + 40); no celular, 12 px do topo e 12 da direita | v3, `enquadramento.mjs` (13/12/2026) |
| Malha municipal | **78 polígonos**, **9 sem comarca** (hachura) | IBGE, UF 32 |
| Município pequeno | extensão < 0,6° ganha `pad(0.14)` | protótipo |

Duas regras que a régua cobra e que não são de gosto: o zoom é o maior múltiplo de **0,25** que cabe,
aplicado **sem animação** no primeiro quadro (animar deixava o mapa em 7 e saltava depois); e legenda
e inset entram como **obstáculo** — o recorte desliza para o lado oposto, com 12 px de folga, e nunca
fica sob eles. O controle de **zoom** não é obstáculo, é composição, no alto à direita.

A pílula "Perto de mim" saiu do mapa em 14/12/2026 (foi para a linha do CEP, no painel), e com ela o
`bottom: 92`: o inset senta em `bottom: 36`, acima do crédito do IBGE (21 px de altura a 6 px do pé) —
com pé 16 a linha da fonte cobria a borda de baixo do cartão. A régua reprova crédito sobre o inset e
cobra a linha do CEP (campo, "Ver distâncias" e a mira do GPS) alinhada e com alvo de 34/44 px.

## A régua é executável

```bash
node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
COMARCA=MUN0001 node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
```

Mede, por cenário (`home` 1440×900, `home-1408` 1408×768, `celular` 390×844, `comarca` com
`COMARCA=`): zoom, retângulo desenhado do estado e as quatro margens dentro do retângulo livre, inset,
legenda, cobertura por legenda/inset, controle de zoom (dois alvos de 44 px no canto alto), a linha do
CEP (mesma linha e alvo do GPS) e o crédito fora do inset, contagem de polígonos, rolagem horizontal e
`pageerror`. Sai `1` quando algo não bate.

As margens e a cobertura saem da **caixa desenhada** (`window.__malha.caixa`, publicada pelo mapa em
pixels do container) — não de `mapa.getBounds()`, que é o viewport e devolvia sempre `0/0/0/0`. Até o
passo 3 a régua comparava página com container e passava sem medir; agora ela reprova um estado que
encoste na legenda ou saia do retângulo livre.

Tela que ainda não desenha mapa — as listagens de `/telefones`, `/emails`, `/whatsapp` e `/ramais` — falha com **"mapa ausente"**
e sai `1`, de propósito. Use `--tolerar-ausente` para rodar antes do mapa e só ver o relatório.

## Contrato que a aplicação precisa cumprir

Nada além disto, e nada disto é detalhe interno — é o que permite medir de fora:

| No / seletor | O que é |
| --- | --- |
| `window.__mapa` | a instância do Leaflet (`getZoom`, `getBounds`, `latLngToContainerPoint`) |
| `window.__malha` | `{ poligonos: 78, semComarca: 9, caixa: { esquerda, topo, direita, base } }` — a caixa é o retângulo desenhado em px do container |
| `[data-mapa="inset"]` | o inset da Grande Vitória |
| `[data-mapa="legenda"]` | a legenda |
| `[data-mapa="zoom"]` | o controle de zoom (dois botões de 44 px, no canto alto direito) |
| `.perto-campo` | a linha do CEP: campo, "Ver distâncias" e o botão de mira do GPS (medida só quando visível) |

Exposição em produção — **a decidir**, não decidido: o mais simples é `window.__mapa` existir sempre
(custa nada e não revela dado), mas se o dono preferir não deixar o mapa acessível pelo console na URL
pública, a exposição fica atrás de `APP_DEBUG` e a régua roda contra o servidor local e no job de
medição. Enquanto não houver decisão, a fatia 2 expõe sempre e a régua mede as duas coisas.

## Ordem da fatia 2 (para não desenhar duas vezes)

1. Malha do IBGE (UF 32) versionada em `apps/web/resources/malha/` com o crédito e a data de coleta;
   `window.__malha` preenchido no load. — **feito em 10/12/2026**: ver “Passo 1, entregue” abaixo.
2. `enquadrar()` — retângulo livre, múltiplo de 0,25, sem animação; a régua passa a medir zoom.
   — **feito em 10/12/2026**: ver “Passo 2, entregue” abaixo.
3. Inset e legenda como obstáculo; a régua passa a medir cobertura.
   — **feito em 10/12/2026**: ver “Passo 3, entregue” abaixo.
4. Lista de comarcas na home e `/comarca/{chave}`; a régua passa a medir a comarca.
   — **feito em 10/12/2026**: ver “Passo 4, entregue” abaixo.
5. Pontos de densidade e hachura dos 9 sem comarca — o que fecha o estado 1 da #75.
   — **feito em 10/12/2026**: ver “Passo 5, entregue” abaixo.

Cada passo só termina quando a linha correspondente da régua fica verde. A régua não substitui o
teste de acessibilidade: os dois rodam antes do PR.

## Passo 1, entregue (10/12/2026)

| O que | Onde / medida |
| --- | --- |
| GeoJSON da malha | `apps/web/resources/malha/uf32-municipios.geojson` — 153.934 bytes, SHA-256 `b65b4ce5…669e19`, 78 polígonos. Fonte, crédito e data de coleta (10/12/2026) em `apps/web/resources/malha/README.md`; os bytes são os da API, sem reformatar |
| Servido ao navegador | entrada própria do Vite (`resources/js/mapa.js`, carregada só pela capa): o GeoJSON sai como asset com hash (`assets/uf32-municipios-*.geojson`) e chega por `?url` — não entra no bundle |
| Contagem de “sem comarca” | os códigos das comarcas vêm do banco (`CodigosIbgeDasComarcas` → `#malha-dados`), não de constante no JS: 69 casam com a malha e **9 não têm comarca** no seed real |
| Contrato | `window.__malha = { poligonos: 78, semComarca: 9 }` depois do fetch |
| Prova | `node tests/medicoes/malha.mjs` (78 polígonos, 9 sem comarca, GeoJSON 200, sem `pageerror`) e `tests/Feature/MalhaTest.php` (malha inteira da UF 32 + códigos injetados na capa) |

A régua de enquadramento respondia **“mapa ausente”** até o passo 1; o passo 2 desenhou a malha e
passou a medir zoom. A geometria é byte a byte a mesma que o protótipo mediu, então o recorte não muda
de forma por causa da coleta.

## Passo 2, entregue (10/12/2026)

| O que | Onde / medida |
| --- | --- |
| Desenho | `resources/js/mapa.js` (Leaflet 1.9, sem tiles: o oceano é o fundo do app) desenha os 78 polígonos da malha e publica `window.__mapa` |
| Enquadramento | `enquadrar()` acha o maior múltiplo de 0,25 que cabe na área livre e centraliza no **meio do retângulo livre**, não no meio do container; `setView(..., { animate: false })` |
| Área livre | medida no DOM: painel 424 + 28 à direita e 28 em cima/embaixo no desktop; no celular, folha de 56 dvh no pé + 10 de folga |
| Inset | mini-mapa da Grande Vitória (7 municípios, **160 × 264** desde 14/12/2026; 144×208 antes) criado só quando fica visível; `role="img"` com nome e o SVG interno `aria-hidden` |
| Trindade | o IBGE põe Trindade e Martim Vaz (lng ≈ -29,3) no MultiPolygon de Vitória; o desenho corta a geometria fora da janela do litoral (21,7 S / 17,4 N · 42,4 O / 39,2 L, a mesma do protótipo) e o **arquivo versionado continua íntegro** — sem esse corte o “estado” mede 12° de largura e o enquadramento cai para 6,5 |
| Prova | `node tests/medicoes/enquadramento.mjs` → **8,25** (1440×900), **7,75** (1408×768), **6,75** (390×844), inset 160×264 (144×208 na medição original), sem `pageerror`; `node tests/medicoes/malha.mjs` continua verde; Pest verde (70 testes na ocasião); acessibilidade OK |

Duas correções de moldura que o passo 2 obrigou, porque os números antigos não fechavam:

- **1408×768 não dá 8,25.** A área livre tem 656 px de altura e o estado a 8,25 mede 783: o protótipo
  mede **7,75** ali. A referência da régua estava copiada de §5 sem medir a janela baixa.
- **O inset não fica a 224 px do canto.** No protótipo ele está em `x 80`, `y 668` (16 px à direita do
  rail, 24 do pé). A régua só cobra o tamanho, mas o comentário e este documento diziam 224.

A lista de comarcas saiu da capa neste passo e voltou no passo 4, junto com a rota `/comarca/{chave}` — a
home volta a ser mapa **e** lista. O teste `HierarquiaTest` passou a provar o mapa e o código IBGE no
`#malha-dados` no lugar da lista; o contrato de contagem (comarcas + Sede, nunca "locais") foi para o
cabeçalho do painel, e quem cobre a lista e o painel é o `ComarcasTest`.

## Passo 3, entregue (10/12/2026)

| O que | Onde / medida |
| --- | --- |
| Legenda | `components/mapa.blade.php` + `app.css`: base direita, oposta ao recorte e no mesmo pé (24 px); **176 × 127 px** em 1440×900 desde o passo 5 (era 202 × 76 com um item só); `role="group"` com `aria-labelledby`; as amostras são discos dimensionados pela mesma fórmula do mapa (4–17 px de raio), nas cores que o mapa lê de `--mapa-disco` / `--malha-contorno` |
| Conteúdo contado | título e nota (“78 municípios · 9 sem comarca”) preenchidos por `preencherLegenda()` a partir de `window.__malha` — sem constante escrita à mão; as amostras de disco e o item “sem comarca” entraram no passo 5 |
| Obstáculo | `desviar()` mede no DOM as caixas de `[data-mapa="inset"]` e `[data-mapa="legenda"]` (elemento `hidden`/`display:none` não conta) e escolhe o deslocamento menor que limpa as duas com **12 px** de folga: horizontal primeiro — a regra do plano —, vertical se não couber, sempre dentro do retângulo livre |
| Ordem do primeiro quadro | o inset só aparece depois do primeiro `enquadrar()`; se ele apareceu, o recorte é refeito — enquadrar com o inset ainda `hidden` deixava o estado sob ele |
| Crédito | desceu para debaixo do recorte (`left: 16`, `bottom: 6`): o canto direito é da legenda. No celular, segue acima da folha |
| Caixa desenhada | `window.__malha.caixa` (px do container), publicada por `publicarCaixa()` depois de enquadrar, em `zoomend`/`moveend` e no `resize` |
| Prova | `node tests/medicoes/enquadramento.mjs` → verde nos três cenários: em 1440×900 o estado (479 × 783) desliza **17 px** para a esquerda para ficar a 12 px da legenda; 1408×768 e 390×844 sem obstáculo; `malha.mjs` verde; Pest **71 testes / 666 asserções**; acessibilidade OK |

Quatro correções de moldura que o passo 3 obrigou:

- **A régua não media o estado.** As margens saíam de `mapa.getBounds()`, que é o viewport: davam
  `0/0/0/0` em qualquer tela, e a cobertura comparava página com container. Agora `window.__malha.caixa`
  publica o retângulo desenhado, e margem e cobertura são medidas nele — foi essa correção que fez a
  régua reprovar a primeira versão da legenda, com o estado 5 px sob ela.
- **A largura da legenda depende do webfont.** Enquadrar antes de a JetBrains Mono chegar mede uma caixa
  menor (202 px é a medida final); `document.fonts.ready` refaz o enquadramento se a pessoa ainda não
  mexeu no mapa.
- **`[data-mapa]` genérico no harness de acessibilidade** tratava a legenda como superfície de mapa e
  cobrava `role="img"`: o seletor passou a listar `#mapa`, `.mapa`, `[data-mapa="inset"]` e
  `.leaflet-container`.
- **`phpunit.xml` sem `DB_DATABASE`.** Um `pest` local rodava com `RefreshDatabase` contra o banco de
  desenvolvimento e o esvaziava (aconteceu nesta sessão; o seed foi refeito). O arquivo agora aponta
  para `diretorio_teste` sem `force` — o `DB_DATABASE` do CI continua vencendo.

Fora dos cenários da régua, **1280×800** mostra o limite da regra: a caixa do estado a 8 mede 403 px e
o vão entre o inset (à esquerda) e a legenda (à direita) é 390 px, então não há posição que limpe os
dois com 12 px. O enquadramento fica no centro e a legenda cobre o canto sudeste do *bbox* — oceano,
não município; a regra volta a fechar em 1440×900, 1408×768 e 390×844, que são os cenários medidos.

## Passo 4, entregue (10/12/2026)

| O que | Onde / medida |
| --- | --- |
| Lista da capa | `ListarComarcas` + `inicio.blade.php`: **69 comarcas + a estrutura central**, ordem do catálogo (`ordem_num, ordem_idx, nome`) e **70 links** para `/comarca/{chave}`. Seção é rótulo do bloco contíguo ("Grande Vitória", depois "Interior"), nunca reordenação: comarca da RMGV fora do bloco abre seção própria em vez de desaparecer. Linha de **44 px** de altura mínima, nome em uma linha só (reticências), meta "2 fóruns · 26 unidades" e contatos em numeração tabular |
| Painel da comarca | `ObterComarca` + `comarca.blade.php`: cabeçalho (olho, nome, código IBGE), bloco de três números com **61,5 px** em 1440×900 e um cartão por fórum com endereço e "15 unidades · 81 contatos". A soma dos cartões fecha com o topo (Vitória: 15 + 11 = 26 unidades, 81 + 85 = 166 contatos). O cartão virou link para `/local/{chave}` na fatia 3 |
| Estrutura central | `MUN0000` é **local**, não comarca: a mesma view abre sem polígono ("sem polígono no mapa · contatos da administração central"), troca "fóruns" por "—" e lista as unidades, com a linha "Sem unidade" quando há contato solto no local (Sede: 5 de 286) |
| Foco do mapa | `<x-mapa :foco>` entrega `#malha-dados` com o código IBGE a enquadrar; `mapa.js` enquadra o município da comarca aberta — **zoom 12,5** em 1440×900 —, destaca (accent, `fillOpacity` 0,46) e **recua o resto da malha** (0,12 contra 0,3 de preenchimento), porque o contorno de 1,6 px sozinho não separava a comarca do estado |
| Rota | `GET /comarca/{chave}` serve comarca e estrutura central; chave inexistente ou de outro tipo (`FOR0001`) responde **404** — o que não está no banco não vira página vazia |
| Acessibilidade | `PAGINAS` do harness ganhou a comarca e a sede. A chave da comarca **não é fixa**: o script abre a `/` e mede a rota do primeiro link de comarca da lista — no CI o seed é o sintético e as chaves saem da factory, então `MUN0001` responde 404 e uma chave fixa derrubava o job. O painel da comarca recebeu `tabindex="0"` + anel de foco próprio, porque rolava sem controle focável dentro; os links do passo seguinte tornaram o atributo dispensável e ele saiu (ver fatia 3) |
| Prova | Pest **76 testes / 694 asserções**; `node tests/medicoes/enquadramento.mjs` verde nos três cenários da home e, com `COMARCA=MUN0001`, **12,5** na comarca; `acessibilidade.mjs` OK nas 8 páginas, sem violação A/AA em claro e escuro |

Três correções de moldura que o passo 4 obrigou:

- **O bloco de números desaparecia na Sede.** `.numeros-mapa` é item flex do painel e tem `overflow: hidden`:
  o mínimo automático do item vai a zero, e com a lista passando da altura o bloco encolhia a **2 px** (só
  borda e gap) — o Vitória parecia certo porque o conteúdo cabia. `flex: none` devolve os 61,5 px.
- **A classe era `numeros-tres`; o CSS cobrava `.tres`.** Os três números ficavam na grade 2×2 com uma
  célula vazia. O seletor passou a `.numeros-mapa.numeros-tres`, e a captura mostra as três colunas.
- **`scrollable-region-focusable` no painel da comarca.** A Sede só tem texto dentro de uma região que
  rola: sem controle focável, o teclado não alcança a rolagem. O `aside` recebeu `tabindex="0"` com um
  anel de foco que não depende do padrão do navegador.

## Passo 5, entregue (10/12/2026)

| O que | Onde / medida |
| --- | --- |
| Disco de densidade | Um `L.circleMarker` por comarca com polígono — **69 discos** —, raio `4 + 13·√(contatos/máximo)`, de **4 a 17 px** (diâmetro 8–34). Desenhados do menor para o maior: na RMGV os centros ficam a 20–30 px uns dos outros e quem cresce por cima some. Pane `discos` (z 450) acima dos polígonos; a dica traz nome e contagem, a mesma frase do painel; o clique abre `/comarca/{chave}` |
| Hachura | Padrão `<pattern id="hachura">` de 6×6 a 45°, linha de 1,6 px em `--malha-fill` a 85%, no mesmo `<svg>` dos polígonos: os **9 sem comarca** trocam o preenchimento pela hachura e mantêm o contorno tracejado. Hover acende o contorno e **mantém** a hachura — foco, hover e repouso dizem a mesma coisa |
| Contagem | `window.__malha` ganhou `discos` e `hachurados`: a régua cobra `discos = 78 − semComarca` e `hachurados = semComarca` (9 no seed real; 78 na base sintética, onde toda comarca está sem código) |
| Legenda | Três amostras de disco com as contagens do banco (mínimo, mediana e máximo — no seed: **2, 12 e 166**), dimensionadas pela mesma fórmula (`ajustarLegenda`: 11, 15 e 34 px), e o item "sem comarca". A caixa ficou em **176×127**, em coluna: numa linha só ela ia a 355 px, entrava no retângulo do estado e a régua cobrava a folga de 12 px |
| Payload | `#malha-dados` passou de lista de códigos para `{comarcas: [{chave, nome, ibge, contatos}], foco, rotaComarca}`: o disco carrega a mesma contagem da linha do painel, e a rota vem do servidor, não de string montada no JS. `ListarComarcas` é a fonte única — a página da comarca reusa a mesma consulta, e o disco de Vitória não some justo quando ela está aberta |
| Prova | `node tests/medicoes/malha.mjs`: 78 polígonos, 9 sem comarca, **69 discos**, **9 hachurados**, nota da legenda; `enquadramento.mjs` verde nos três cenários da home; Pest cobre o payload do disco e a comarca sem código IBGE (que não ganha disco nem amostra) |

O que fica para a fatia 4, onde o plano já põe: no celular o disco cai para **74%**, ganha alvo
invisível de 22 px e o toque de dois tempos (1º mostra a dica, 2º abre). O passo 5 mede desktop; a
escala móvel não entra aqui para não medir duas vezes a mesma decisão.

O que custou para chegar aqui:

- **Padrão criado antes do primeiro `setView`.** `criarHachura` procurava o `<svg>` do renderer, que
  só nasce no primeiro quadro: o `fill="url(#hachura)"` ficava apontando para um padrão que não existia
  — 9 hachurados no atributo, nenhum na tela. O padrão passou a ser criado depois de `enquadrar()`, e
  `contarHachurados` só conta se o `<pattern>` está no DOM (sem ele, o número seria mentira).
- **A legenda cresceu e virou obstáculo.** Com três amostras e o item da hachura numa linha só, a caixa
  ia a 355 px e entrava no retângulo do estado; a régua cobrava a folga de 12 px. Em coluna com
  `max-width: 176px`, ela fica à direita do desenho.
- **Amostra da hachura em 12 px lia como “proibido”.** Duas linhas num quadrado pequeno viram um
  risco diagonal; a amostra foi a 14 px com a mesma espessura do padrão (1,6 px), e aí lê como textura.

## Fatia 3, passo 1, entregue (10/12/2026)

A página do local é a primeira tela de **detalhe** da Direção A: a mesma rota resolve os três níveis que
têm tela (fórum, estrutura central e unidade) e o setor continua sem tela própria, como o §5.9 fixou.

| O que | Onde / medida |
| --- | --- |
| Rota | `GET /local/{chave}` com `ObterLocal` + `LocalController` + `local.blade.php`. Chave inexistente ou de setor sob unidade ausente responde **404**; setor ativo responde **302** para `/local/{unidade}#{chave}` (o pai pode mudar sem a chave do setor mudar, então o navegador não guarda o destino) |
| Contatos do local | O bloco de contatos do local segue a ordem impressa no catálogo: `ordem_num, ordem_idx, chave`, sem forçar o "Geral". O seed ordena cada bloco (fórum/Sede antes das unidades, rótulo agrupado no primeiro lugar em que aparece) em 18/12/2026; antes disso a consulta forçava `descricao = 'Geral'` ao topo porque o seed o punha fora do primeiro lugar em **70 dos 73 locais**. Fórum de Linhares (`FOR0050`): **5 contatos diretos**, 19 unidades e **41 contatos** na régua |
| Setores | Seção com `id="{chave}"` e cabeçalho `<button>` com `aria-expanded` + `aria-controls`: recolher esconde só as linhas, nunca a seção nem a contagem. Setor sem contato diz "sem canal cadastrado" (ausência é informação, §5.9.2). Unidade com mais de **8** setores abre com os três primeiros e, logo depois deles, **uma** linha "ver os outros N−3 setores" (seta para baixo; "mostrar os 3 primeiros" e seta para cima quando aberta), no formato das linhas de unidades, com 44 px e `x-cloak` — sem JS a linha some e a lista aparece inteira (o HTML sai com todos e o recorte é do JS). Extremo medido: "Desembargadores" (`UNI0667`), **30 setores e 38 contatos** |
| Âncora | Chegada com `#UNI####` (link direto, favorito, busca) expande a seção e rola até ela: medido em 1440×900 com o painel em 84 px, o alvo chega a **98 px** (`scroll-margin-top` 12). O `:target` pinta o bloco com 7% do accent, e a linha do corte troca para "mostrar os 3 primeiros" — a âncora não fica escondida atrás do recorte |
| Endereço e cópia | Endereço com CEP, "Google Maps" (`target=_blank` + aviso de nova aba) e "copiar"; e-mail em `mailto:` com cópia. O `copiar` saiu de dentro da listagem e virou `resources/js/copiar.js`, delegado uma vez no `app.js`: uma implementação para as duas telas, com fallback de `execCommand` |
| Navegação | O cartão do fórum na comarca, a linha da unidade e o destino **Sede** do rail levam à página. O rail aponta para `/local/MUN0000` desde 13/12/2026 — a Sede não é comarca, e `/comarca/MUN0000` montava outra tela para o mesmo nome (hoje responde 302; ver `docs/auditoria-v3-vs-prototipo.md`). A trilha é Comarcas › comarca › fórum, sem repetir o nível atual — o `h1` já diz onde se está |
| Mapa | O mesmo `<x-mapa>`: o local não tem polígono próprio, então o `foco` é o IBGE da comarca do local e o enquadramento é o mesmo da comarca. Medido: `/local/FOR0050` e `/comarca/MUN0047` (Linhares) dão **zoom 10,5** e o mesmo centro; a estrutura central abre sem foco, no estado inteiro |
| Acessibilidade | `PAGINAS` foi de 8 para **10**: entram `/local/MUN0000` (local-sede) e o primeiro fórum que a comarca descoberta linka (local) — nenhuma chave é fixa, pelo mesmo motivo do passo 4. `acessibilidade.mjs` OK: sem violação A/AA em claro e escuro nas duas telas, **15 e 10 controles** medidos no celular com **0 abaixo de 44 px**, mapa com `role="img"` + descrição. O painel perdeu o `tabindex="0"`: com links dentro, o teclado alcança a rolagem pelo próprio conteúdo (a comarca também) |
| Prova | Pest **84 testes / 742 asserções** (6 novos em `LocalTest`); Pint limpo; Larastan **0 erros**; `enquadramento.mjs` verde na home (8,25 / 7,75 / 6,75) e na comarca (12,5) |

O que custou para chegar aqui:

- **`No` sem `endereco`/`cep` no docblock.** `ObterLocal` lê o endereço próprio da unidade (18 dos 856 nós
  têm um); o Larastan acusou propriedade indefinida e a correção foi anotar as colunas no modelo, não
  silenciar a análise.
- **Hash qualquer expandia os 30 setores.** O `x-init` só olhava se havia `location.hash`; agora procura o
  elemento antes de abrir tudo, então âncora morta não vira "ver todos".
- **O botão de cópia vivia dentro da listagem por canal.** Duplicar o listener na página do local seria a
  segunda cópia da mesma regra; ele virou módulo e a listagem passou a usá-lo também.

## Fatia 3, passo 2, entregue (11/12/2026)

A ficha do contato é a **última tela** da Direção A: não há nível abaixo dela, então ela não lista
setores nem filhos — fecha com o valor, as ações e o caminho de volta. A unidade manda no topo e no
"voltar"; o valor é o que se copia.

| O que | Onde / medida |
| --- | --- |
| Rota | `GET /contato/{chave}` com `ObterContato` + `ContatoController` + `contato.blade.php`. Chave inexistente, contato de local ausente ou de nó ausente responde **404** — a mesma regra da página do local e da comarca |
| Dono e "voltar" | O título é o **dono** do contato: unidade (contato de setor), fórum (contato do próprio local) ou estrutura central (`MUN0000`, que na v3 é local). O chip "voltar" aponta para `/local/{dono}` — com `#UNI####` quando o contato é de setor — e o `aria-label` diz o destino ("Voltar para unidade · Secretaria"). Nunca `history.back()`: link direto, favorito e busca chegam sem histórico. Medido: `C000002` → `/local/UNI0011#UNI0040`; `C001803` (Sede) → `/local/MUN0000`, rótulo "estrutura central" |
| Hierarquia | Rótulo `tipo · descrição` em mono caixa alta (com o setor numa linha própria, `setor · Nome`, ligado à âncora da unidade, desde 14/12/2026) e valor em destaque: telefone em **20 px** (1,25 rem) e e-mail em **17 px** (1,0625 rem) — o endereço longo cabe nos 390 px sem cortar. Medido em `C001803` (Telefone · Geral) e `C000001` (`3jecivel-vitoria@exemplo.jus.br`, E-mail · Institucional) |
| Ações por tipo | Telefone e ramal: copiar + `tel:`; e-mail: copiar + `mailto:`; WhatsApp: copiar + `wa.me` **só com número completo**. O `tel:` existe no HTML mas o CSS o esconde fora do celular (`.so-celular`), então no desktop não há botão de ligar; número mascarado (contém `X`) não gera `wa.me` nem `tel:` — a ficha explica "número mascarado na demonstração" no `title`. Medido: o seed tem **1.510 contatos mascarados** e os 297 restantes são e-mails, então a ficha real mostra copiar + compartilhar (e "abrir e-mail" no e-mail); o "ligar" só aparece com número discável, e é o teste que o cobre |
| Compartilhar | `navigator.share` quando existe, com queda para cópia do **link canônico** (`route('contato', chave)`), não o texto da tela: quem recebe abre a mesma ficha. O aviso sai em `role="status"` + `aria-live="polite"` e o toast some em 2,4 s |
| Irmãos | "outros contatos" lista o que é do **mesmo dono** — mesmo local e mesmo nó — sem repetir o próprio, na ordem do catálogo (`scopeNaOrdemDoCatalogo`, o mesmo escopo da página do local). Medido: `C001803` tem **4** irmãos; `C000746` (ramal de setor) tem **0** e o bloco não aparece |
| Endereço | Do dono, com fallback nó → local, e o par endereço/CEP sai **do mesmo nó** (CEP de um endereço com rua de outro não existe). Link "Google Maps" com `target=_blank` e aviso de nova aba, mais "copiar" do endereço completo. Medido: `C000002` → "…Edifício Manhattan Work Center. Vitória/ES CEP 29045-250" uma vez só |
| Mapa | O mesmo `<x-mapa>` com o `foco` no IBGE da comarca do dono: `C000002` (Vitória) abre em **zoom 12,5**, o mesmo da comarca; a ficha da Sede usa o mesmo enquadramento da página do local |
| Linha do local | A linha de contato ganhou alvo: `a.linha-contato-alvo` leva à ficha e o botão copiar fica **fora** do `<a>`, para o toque na cópia não abrir a ficha. O `sr-only` do valor mascarado continua dentro do link |
| Acessibilidade | `PAGINAS` foi de 10 para **11**: a ficha entra com a chave descoberta no primeiro `a.linha-contato-alvo` de uma página do local — tenta `/local/MUN0000` e depois o fórum descoberto, porque a Sede do seed sintético do CI não tem contato e o fórum tem. `acessibilidade.mjs` OK: **0 violações** A/AA em claro e escuro, **13 controles** medidos no celular com **0 abaixo de 44 px** — o `h1` virou alvo de 44 px e o link da comarca, que fica dentro de `<p>`, segue isento pela régua |
| Prova | Pest **93 testes / 792 asserções** (9 novos em `ContatoTest`); Pint limpo; Larastan **0 erros**; build do Vite OK |

O que custou para chegar aqui:

- **CEP era o endereço de novo.** `endereco()` recebia a coluna como string e caía no nó, então o CEP
  voltava igual ao endereço quando o nó tinha rua e CEP vazio. A correção foi resolver o **nó que doa o
  endereço** uma vez e ler as duas colunas dele — o teste passou a cobrar o par na query do Maps.
- **A constraint da tabela `contatos` recusa ramal de quatro dígitos.** `contato_numero_tem_digito`
  exige 8–13 dígitos ou `XX` de máscara; fixture com `1234` quebrou o insert. Nos testes, ramal é
  mascarado (`XXXX`) ou telefone completo.
- **O título linkado media 29 px no celular.** A régua de 44 px não isenta link dentro de `h1`; o
  `.contato-dono a` virou `inline-flex` com `min-height: 44px` na media query.
- **Ramal mascarado gerava `tel:` vazio.** `preg_replace` de `XXXX` devolve `''` e o botão abriria o
  discador sem número; a condição passou a exigir número completo (`strlen($discavel) >= 8`) e não
  mascarado — o seed inteiro é mascarado, então foi o teste que pegou, não a tela.

## Fatia 3, passo 4, entregue (11/12/2026)

Favoritos e ficha A4, medidos no Chromium do Playwright contra o seed real (`UNI0667`,
"Desembargadores": 30 setores e 38 contatos) e as fixtures de `FavoritosTest`/`FichaImpressaoTest`.

- **A estrela é de nó e não muda a tela.** `aria-pressed` alterna sem recarregar; a chave
  `ramal:favoritos` guarda `{"v":1,"chaves":[…]}` e sobrevive ao reload. 32×32 px no desktop e 44×44 px
  em 390 px, ao lado do título e fora do botão recolhível do setor — recolher não esconde o favorito.
- **`/favoritos` em 390 px não estoura:** zero de `scrollWidth` excedente, item de 68 px com o nome e o
  metadado em duas linhas (o contexto é o que diferencia dois favoritos de mesmo nome) e o "X" em
  44×44 px, separado do link. No desktop o item tem 59 px e o "X", 36×36.
- **A ficha A4 sai em duas folhas com o seed cheio.** 30 blocos e 38 linhas, colunas de 78 mm, margem
  de tinta de 14,8 mm no topo e 12 mm nas laterais; a folha 1 termina em 19,6 mm e nada é cortado. O
  setor homogêneo imprime o tipo no título (`GABINETE … · RAMAL`), então a linha repete só o nome.
- **O rodapé fixo do protótipo não sobrevive ao Chrome.** `position: fixed; bottom: 0` ancora na caixa
  de conteúdo: a última linha de contato passa por baixo dele (visto na folha 1 antes da correção) e
  `bottom` negativo não é pintado — sai do papel. A nota de demonstração passou a fechar a peça em
  fluxo, e o plano §5.5 registra a medida; repetir a nota a cada folha exigiria fatiar a ficha à mão.
- **O gate de acessibilidade cobre a tela nova:** `/favoritos` entra no estado vazio (contexto sem
  `localStorage`), 21 regras A/AA sem violação nos dois temas e 5 controles, nenhum abaixo de 44 px.

O que custou:

- **O `fixed` do rodapé.** Duas tentativas antes de aceitar a medida: `bottom: 0` cobria o último
  contato e `bottom: -16 mm`/`-9 mm` desaparecia. A saída foi o rodapé em fluxo — a nota fecha a ficha
  mesmo que não se repita.
- **O metadado truncado no celular.** `white-space: nowrap` com reticências comia o contexto
  ("Sede Administrativa") e sobrava `38 c…`; no celular ele quebra em duas linhas, com `\u00a0` entre
  número e palavra para não separar "38" de "contatos".
- **O teste cobrava o que a tela não tem.** A primeira versão de `FavoritosTest` esperava a estrela do
  setor na página do **fórum**; a estrela do fórum é do fórum, e os setores só existem na página da
  unidade. Passou a medir a ficha recortando o HTML a partir de `class="ficha-impressao"`, porque a
  lista da tela também escreve `Ramal · Balcão` — a asserção precisava do papel, não da página.

## Fatia 3, passo 5, entregue (11/12/2026)

Telefones úteis e município sem comarca, medidos no Chromium do Playwright contra o seed real
(11 números de apoio, 78 municípios, 9 sem comarca) e as fixtures de `UteisTest`/`MunicipioTest`.

- **`/uteis` não pertence à hierarquia.** Lista plana na ordem de `ordem_idx` (11 números no seed),
  valor em mono, `tel:` só com 8+ dígitos e nenhum `X`, cópia sempre. No seed real os 11 estão
  mascarados, então a tela tem **0 `tel:`** e duas notas honestas: nenhum tem documento de origem
  (o v2 grava `fonte='seed_mascarado.json'`) e todos estão mascarados.
- **Cabe em 1440×900.** 11 linhas de 40 px; o painel mede 786 px de `clientHeight` e 786 de
  `scrollHeight` — sem rolagem interna. Em 390×844, os 14 controles medem ≥44 px e
  `scrollWidth` = 390 (sem overflow). O sufixo "mascarado" saiu de cada linha: a nota explica uma
  vez, e o `title` guarda o nome longo que a coluna trunca.
- **Município com comarca é 302, não 301.** `GET /municipio/3200102` (Afonso Cláudio) →
  `/comarca/MUN0013`; o vínculo pode mudar sem o IBGE mudar, então o navegador não deve guardar o
  destino. O arquivamento saiu do banco e das regras em 29/12/2026.
- **Município sem comarca mantém o estado inteiro.** `GET /municipio/3201159` (Brejetuba): zoom
  **8,25**, o mesmo da home, sem enquadrar o município; 78 polígonos, 9 hachurados, destaque com
  `stroke-dasharray="6 4"` em accent e tooltip "Brejetuba / sem comarca". O texto conta a base:
  "Esta base registra comarca para 69 deles; os outros 9 não têm comarca própria no registro".
- **Código fora dos 78 é 404.** `/municipio/9999999` e `/municipio/123` não viram estado vazio: a
  afirmação "sem comarca" só vale onde o município existe. Os nomes vêm da API do IBGE (78 pares em
  `resources/malha/municipios.json`), não do GeoJSON, que só carrega `codarea`.
- **Busca híbrida.** Telefone útil com valor real continua discando na hora (`tel:`/`mailto:`/`wa.me`);
  o mascarado, que não disca, abre `/uteis#chave` — a linha inteira vira o caminho para a página.
- **Acessibilidade:** `/uteis` e `/municipio/3201159` entraram no harness; 0 violações A/AA nos dois
  temas (27 e 23 regras), 14 e 4 controles no celular, nenhum abaixo de 44 px; foco visível em todos.
- **Prova:** Pest **123 testes / 936 asserções** (14 novos em `UteisTest`+`MunicipioTest`, `MalhaTest`
  ampliado); build do Vite OK; `php -l` limpo. Pint/Larastan ficaram para o CI (o PHP local era o 8.3);
  desde 13/12/2026 os dois rodam aqui com o PHP 8.6 do `PATH` — ver `docs/convencoes-laravel.md`.

## Zoom visível e a pílula fora do inset (13/12/2026)

Dois achados do dono no mapa da capa, com captura: o botão **"Perto de mim"** cobria o inset da Grande
Vitória, e o mapa não tinha **como dar zoom** sem gesto. O Leaflet já respondia a duplo toque, pinça e
caixa; a roda estava desligada e não havia alvo na tela. O §5.5 do plano já previa o controle ("à
direita, alinhado com a borda do painel; no celular no canto superior direito") — faltava na
implementação.

| O que | Onde / medida |
| --- | --- |
| Coluna da esquerda | o pé é da pílula (44 px em `bottom: 32`); o inset sobe para `bottom: 92` — 16 px de intervalo e a mesma borda de 16 px do card —, e o crédito segue em `bottom: 6`. Medido em 1440×900: pílula 136×44 em `x 80`/`y 824`, inset `x 80`/`y 600` (base 808), 16 px entre os dois; em 1408×768, pílula em `y 692` e inset em `y 468`–`676` |
| Controle de zoom | `components/mapa.blade.php` + `app.css` + `mapa.js`: grupo **46×90** com dois botões de **44×44**, `role="group"` com nome e `aria-label` por botão; passo **0,5** encaixado no `zoomSnap` 0,25; `disabled` nos limites **6** e **13**, sincronizado no `zoomend`; o clique marca `estado.mexido` para o `resize` não devolver o recorte |
| Roda | `scrollWheelZoom: true`. O `+` leva 8,25 → 8,75 → 9,25 → **9,75** (o inset some na terceira), a roda leva 9,75 → 12 e os botões param em **6** e **13** com `disabled` |
| Celular | a pílula vai para `top/left: 12` e o zoom para `top/right: 12`, os dois com 44 px e sem sobreposição em 390×844 |
| Régua | cobra o controle (presença, 44 px por botão, canto alto à direita) e **reprova a pílula sobre o inset**; o inset passou a ser cobrado em `pé 92`. Chave nova `zoomCtl` — `zoom` já era o número do mapa |
| Prova | `enquadramento.mjs` verde nos três cenários (inset `x 16`/`pé 92`, "pílula abaixo do inset, 16 px", zoom `46×90`); Pest **145 testes / 996 asserções**; acessibilidade **16 páginas, 0 violações, 0 alvos < 44 px**; build do Vite OK |

O que custou:

- **Media query antes da base não vence.** O bloco de 767 px de `.perto-mapa` vinha **antes** da
  declaração base; com a mesma especificidade vence a última, então `bottom: auto` era sobrescrito por
  `bottom: 32` e a pílula esticava a altura toda (136×744 medidos em 390×844). A regra móvel passou para
  depois das declarações de base — o defeito existia desde a fatia 4 e ninguém tinha medido a caixa do
  contêiner, só a do botão.
- **Chave de métrica não pode colidir.** A caixa do controle entrou como `zoom` no objeto da régua e
  sobrescreveu o número do mapa: o esperado `8.25` passou a comparar com `[object Object]`. Renomeada
  para `zoomCtl`.
- **Mover o inset não mexe no recorte nos cenários medidos.** Em 1440×900 o estado desenha 479×783 e
  está a 17 px da legenda, longe da coluna da esquerda; em 1408×768 e 390×844 o inset nem entra como
  obstáculo. A régua confirma as quatro margens depois da mudança.

## Pinos de fórum e o inset clicável (13/12/2026)

As duas primeiras peças da #97 que faltavam no mapa: **fórum com marcador** e **município do inset
clicável**. O protótipo era a régua (`IDEIAS PARA O V3/wireframe/resources/js/mapa.js`, `montarPinos` e
`montarInset`), e o §5.5 já tinha decidido o desenho: losango, não pino de gota; alvo de 44 px; do zoom de
comarca em diante; vazado quando a posição é aproximada; **fórum e losango acendendo um ao outro**.

| O que | Onde / medida |
| --- | --- |
| Dado | `ListarComarcas` passou a devolver `pinos`: `chave`, `nome`, `comarca` (chave), `comarca_nome`, `lat`, `lon`, `aprox`. É `locais_geo` × `locais` (`tipo = 'FORUM'`, ativo); no seed real, **70 pinos**, sendo **49 vazados** (`precisao` `municipio`/`cep`) e **21 cheios** (`endereco`) *(números de 13/12/2026; em 17/12/2026: 73 pinos, 72 cheios e 1 vazado — ver seção de 17/12/2026)*. O fórum sem coordenada e a Sede não viram pino *(a Sede ganhou pino próprio e ponto na #104 — seção abaixo)* |
| Payload | `<x-mapa>` ganhou `pinos` e `rotaLocal`; as seis telas com mapa e a capa passam o array. `window.__malha` ganhou `pinos` (total) e `pinosNaTela` (camada ligada ou não) |
| Desenho | `resources/js/mapa.js` (`criarPinos`) + `app.css`: losango de **13 px** num alvo de **44 px** (`divIcon` de 44, `iconAnchor` 22), pane própria em **455** — acima dos discos (450) e abaixo do ponto do CEP (460). Vazado é `border-style: dashed`; aceso é preenchimento teal com anel |
| Zoom | `ZOOM_PINOS = 10.25`: no estado inteiro (8,25) nenhum pino; quatro cliques no `+` levam a **10,25**, e os 70 entram. Na comarca e no fórum, a página já nasce com pino |
| Dica | nome em `<strong>` e meta em `.dica-meta` (`Vitória · posição aproximada`); no celular entra o "Toque de novo **Abrir ›**", porque o primeiro toque só abre a dica |
| Clique | pino → `/local/{chave}`; no fórum aberto o próprio pino nasce aceso (`.pino-ativo`). No celular, primeiro toque abre a dica e o segundo navega |
| Espelho (§5.5) | `comarca.blade.php` passou a marcar o cartão com `data-forum`; `ligarEspelho()` acende o pino e abre a dica no hover **e no foco** do cartão, e o hover do pino acende o cartão (`.espelho`, barra teal à esquerda) |
| Inset | o recorte deixou de ser lupa e virou atalho: clique no município usa a mesma função do polígono grande — comarca quando tem, `/municipio/{ibge}` quando não —, e o hover acende o polígono correspondente no mapa principal |
| Régua | `node tests/medicoes/pinos.mjs`: 70 no payload, 0 no estado inteiro, 70 no zoom 10,25, alvo 44×44, losango 13 px, 49 vazados *(números de 13/12/2026; em 17/12/2026, rodada 2: 73 pinos, 0 vazados — ver seção própria no fim)*, dica com nome, clique abrindo o fórum, **70 pinos já no primeiro quadro da página do fórum**, pino aceso, 7 municípios no inset com `cursor: pointer`, clique abrindo a comarca, espelho nos dois sentidos e zero `pageerror` |
| Prova | Pest **148 testes / 1.023 asserções** (3 novos em `MapaPinosTest`), PHPStan **0**, Pint OK, build do Vite OK, acessibilidade **16 páginas, 0 violações A/AA** nos dois temas |

O que custou:

- **`--mapa-ink` não servia para o pino no tema claro.** O token existia branco nos dois temas (ninguém o
  usava); no claro, o losango cheio ficava branco sobre mapa claro e sumia. O wireframe usa `#08141f` no
  claro — o token passou a esse valor, e o losango troca de cor com o tema sem repintura no JS.
- **Enquadramento antes do `zoomend`.** Em comarca e fórum, o `enquadrar()` inicial roda antes de o
  listener existir; a camada só entrava no primeiro zoom manual e essas páginas abriam **sem pino**. A
  régua passou a cobrar pino no primeiro quadro da página do fórum, e `camadaPinos.atualizar()` é chamado
  depois do enquadramento final.
- **Mapa é `role="img"`, então o município do inset não é botão.** O protótipo torna cada `<path>` um
  `role="button"` com Tab; aqui o caminho de teclado é o painel (os polígonos grandes já são atalhos de
  mouse e a lista de comarcas carrega a navegação). O cursor `pointer` e o hover ficam iguais aos do mapa.

## Destaque da busca e o chip Grande Vitória (13/12/2026)

As duas peças da #97 que faltavam do §5.5: o mapa **respondendo à busca** e o **atalho da Grande
Vitória** onde o recorte não está. O protótipo era a régua (`IDEIAS PARA O V3/wireframe`), mas a busca
daqui é outra: devolve comarca, local, nó e contato, e o mapa só sabe acender município — daí a
`App\Actions\ComarcasDoResultado`, que resolve cada linha até a comarca que a contém.

| O que | Onde / medida |
| --- | --- |
| Contrato | `<x-mapa>` ganhou `destaques` (IBGE das comarcas com resultado, sem pino e sem zoom) e `destaqueSede`; `BuscaController` calcula os dois a partir do **recorte exibido** (`$resultado['resultados']`), não do total: acender comarca fora da página seria o mapa mentindo |
| Resolução | `ComarcasDoResultado`: chave de comarca direto; `comarca_id` do local; local do nó; local do contato. Telefone útil **não acende** — é lista do estado, não de comarca |
| Aceso × recuado | comarca com resultado mantém o polígono e ganha o disco com anel claro (`fill-opacity` 0,3; disco `weight` 2); as outras 54 vão a `0.12` e o disco a `0.2`/`0.4`; os 9 sem comarca mantêm a hachura, apagada (`0.35`/`0.5`) |
| Recorte | o inset repete a leitura: anel de 2 px (`ESTILO_INSET_REALCE`) no que tem resultado, `0.7` no resto. Em `q=cartorio`, **5 dos 7** da RMGV |
| Legenda | amostra `.legenda-anel` 14×14 ("com resultado") só quando há destaque |
| Sede | a Sede é local (`MUN0000`), sem polígono: quando o resultado inteiro cai nela, a faixa `.aviso-sede` ("Resultado na Sede Administrativa · sem posição no mapa") leva para `/local/MUN0000`. Com qualquer comarca acesa, a faixa não aparece — o mapa já respondeu |
| Chip | `.mapa-chip` 146×44 no desktop em `x 80`/`pé 92` (o lugar do recorte) e, no celular, acima da folha (`pé = altura da folha + 34`); nasce `hidden`; enquadra os 7 e troca o rótulo para "Todo o estado" (o mesmo botão desfaz) |
| Quando aparece | a regra é uma só, `recorteCabe()`: **o chip existe onde o recorte não está** — celular, janela estreita ou zoom ≥ 9,5 — e sai acima de `ZOOM_PINOS` (10,25), salvo na volta da região. Em 1440×900, o `+` leva 8,25 → 9,75 e o chip entra; o clique enquadra a região em **zoom 10** |
| Régua | `node tests/medicoes/destaque.mjs`: 5 cenários (desktop com resultado, desktop Sede, desktop sem termo, celular com resultado, celular Sede), 30 conferências — contagem de polígonos por `fill-opacity`, anéis do recorte, amostra da legenda, altura e canto do chip, a ida e a volta do enquadramento, a faixa a 44 px e fora do zoom |
| Prova | Pest **153 testes / 1.047 asserções** (5 novos em `BuscaDestaqueTest`), acessibilidade **16 páginas, 0 violações, 0 alvos < 44 px**, `malha`/`enquadramento`/`pinos` verdes, build do Vite OK |

O que custou:

- **A ordem dos ouvintes de `zoomend` mentiu no chip.** O `atualizarInset` é ligado ao mapa **depois** do
  `ligarChip`, então o chip lia `#inset.hidden` antes de o recorte ser recalculado e ficava escondido em
  9,75. A regra virou função (`recorteCabe`), lida pelos dois — o chip não depende mais de ordem.
- **`opacity` no polígono não apaga o preenchimento.** O `style` do Leaflet só leva `opacity` para o
  traço; a hachura recuada continuava com `fill-opacity: 1`. Quem recua o padrão é `fillOpacity` (0,35).
- **O `style` do `L.geoJSON` recebe a *feature*, não a camada.** O inset chamava `parte.feature` no
  seletor de estilo e recebia `undefined`; os sete municípios saíam recuados mesmo com resultado.
- **Ícone sem `width`/`height` mede o contêiner.** O `<svg>` do `x-icone` é dimensionado por CSS em todo
  o app; a faixa da Sede, sem regra, esticou o ícone para 357 px e a pílula para 359. A faixa declara
  16×16.
- **"com resultado" também é texto da descrição do mapa.** A primeira asserção do Pest procurava a
  frase no HTML inteiro e achava a legenda *e* a descrição; a amostra passou a ser cobrada pela classe
  (`legenda-anel`), que só existe com destaque.

## Sede no mapa e o espelho painel ↔ mapa (#104, 13/12/2026)

As duas frentes da #104: a **Sede deixou de ser a exceção invisível do mapa** — ganhou pino próprio e,
quando `locais_geo` tem a coordenada, o mapa abre no **ponto** dela — e o **painel e o mapa passaram a
acender um ao outro em toda comarca**, não só no cartão de fórum.

| O que | Onde / medida |
| --- | --- |
| Pino da Sede | `criarPinos` lê `tipo` do payload (`FORUM` \| `SEDE`): a Sede é `divIcon` de **22×22**, `border-radius: 7px`, fundo `--mapa-ink` (claro no escuro, escuro no claro) com **anel de 1,5 px em `--mapa-disco`** e **frontão + arquitrave + três colunas + embasamento** em SVG (15 px) — no mesmo alvo de 44 px. O losango de 13 px fica dizendo "prédio do fórum"; a Sede é outra coisa. Aceso, o brasão inverte (fundo `--mapa-disco`, glifo `--bg`) e cresce 1,12. **Por que não é teal cheio como antes:** a Sede cai sobre o disco teal de Vitória e, com o mesmo preenchimento, sumia dentro dele; o brasão claro com anel da cor do fundo separa os dois contornos |
| Ordem | a consulta põe `FORUM` primeiro e a Sede por último (`ORDER BY (l.tipo = 'SEDE')`), mas a ordem de criação não bastava: o Fórum Cível fica a **240 m** do Palácio e o losango cobria metade do brasão. O pino da Sede leva `zIndexOffset: 500` — dentro da mesma pane, ele desenha por cima |
| Endereço | o seed do v2 traz `Av. Exemplo, 1000 - Centro` como placeholder; o `DiretorioSeeder` sobrepõe **Rua Desembargador Homero Mafra, 60 — Enseada do Suá, Vitória/ES — CEP 29050-906**, o endereço oficial do cabeçalho dos atos do tribunal (constante `SEDE_ENDERECO`, não edição do JSON do v2 — que fica congelado) |
| Ponto | `ComarcaController`, `LocalController` e `BuscaController` calculam `focoPonto` (lat, lon, precisão) e o `<x-mapa>` repassa; `enquadrar()` ganhou `zoomFixo`, e `ZOOM_SEDE = 11.25` é decisão, não conta de `getBoundsZoom`. Sem coordenada, `focoPonto` é nulo e a página volta ao estado inteiro |
| Busca | com o resultado inteiro na Sede, o mapa enquadra o ponto e **a faixa `.aviso-sede` sai**; a faixa fica como fallback para quando não há coordenada. Com qualquer comarca acesa, nada de ponto — o mapa já respondeu |
| Espelho | as linhas de comarca do painel carregam `data-ibge` (a chave não serve para achar a malha); `realcar(codigo, ativo)` acende **três** desenhos de uma vez — o polígono grande, o município do recorte e a linha (`.espelho`, barra teal) — e é chamado pelos três no hover **e no foco**. A Sede é a única linha sem `data-ibge` (não tem polígono) |
| Dicas | todo polígono do mapa grande agora tem dica com o nome do município (antes só o hachurado tinha); o recorte ganhou a mesma dica em `.dica-inset` (11 px, padding menor), porque a miniatura tem 144 px |
| Régua | `tests/medicoes/sede.mjs`: ponto no payload, zoom **11,25**, brasão **22×22** com raio 7 px e glifo, alvo 44×44, dica "Sede Administrativa · estrutura central", clique em `/local/MUN0000`, o mesmo nas páginas da Sede e da busca (`q=help desk`), e zero brasão no estado inteiro. `tests/medicoes/espelho.mjs`: **69 linhas** com `data-ibge` (1 sem — a Sede), todas com polígono, hover na linha → traço **1,6** e `.espelho`, foco idem, realce saindo no blur, polígono → linha, dica do município ("Vitória") e do recorte em **11 px** |
| Prova | Pest **162 testes / 1.088 asserções** (9 novos: 7 em `MapaSedeTest`, 2 em `MapaEspelhoTest`; `MapaPinosTest` reescrito para 3 pinos com `tipo`), PHPStan **0**, Pint OK, build do Vite OK, acessibilidade **16 páginas, 0 violações A/AA** nos dois temas, réguas `pinos` (71 no payload, 70 no DOM em 10,25), `destaque`, `malha` e `enquadramento` verdes |

O que custou:

- **`getBounds` de um ponto é degenerado.** Um `LatLngBounds` de lado zero faz `getBoundsZoom` devolver o
  zoom máximo; o enquadramento da Sede precisava de um zoom *decidido*. `enquadrar(camada, mapa, zoomFixo)`
  existe por isso, e `alvoPonto` cumpre o mesmo contrato (`getBounds`) para o resto do código não ter dois
  caminhos.
- **A régua do espelho não tinha como achar o polígono.** `mapa.js` publica `window.__malha.poligono(codigo)`
  e `recorte(codigo)` — o mesmo tipo de gancho de `caixa` e `pinos`, não API do site.
- **`caixa` de um ponto mede 0×0.** Para dizer se o brasão caiu no visível, `window.__malha.livre` passou a
  publicar o retângulo livre (o que sobra do lado do painel) em pixels do container.
- **`scale(1.12)` infla o rect.** O brasão aceso mede 24,6 px na régua; tamanho de desenho se mede pelo
  `getComputedStyle` (22 px), não pelo `getBoundingClientRect`.
- **O glifo tem quatro `<path>`.** São frontão, arquitrave, colunas e embasamento — contar elementos agora
  mede *peças*, não traços; a régua confere que o glifo existe e que o desenho é o de tribunal, não a
  contagem de riscos (a versão anterior era um `<path>` só, com quatro subcaminhos).
- **O seed mascarado não traz a coordenada da Sede.** O endereço, sim: é institucional e público, e o
  seeder o sobrepõe. O ponto vem do OSM (`-20.3139988, -40.2922971`, `precisao='endereco'`,
  `fonte='nominatim'`) e vive no banco de medição — o mesmo insert está no cabeçalho de
  `tests/medicoes/sede.mjs`. Como a precisão é de endereço, o brasão sai **cheio**; tracejado é para
  precisão de município ou CEP.
- **O hover sintético fica preso.** O evento `mouseover` despachado à mão não gera `mouseout`; a régua solta
  o realce antes da conferência de "nada aceso sem hover".

## Segunda passada da Sede: endereço oficial, brasão e o disco que acende a lista (13/12/2026)

| O que | Onde / medida |
| --- | --- |
| Endereço | `DiretorioSeeder::SEDE_ENDERECO` / `SEDE_CEP`: **Rua Desembargador Homero Mafra, 60 - Enseada do Suá, Vitória/ES**, CEP **29050-906**. O placeholder do seed (`Av. Exemplo, 1000 - Centro`, `29000-000`) continua no JSON do v2, congelado; a correção é do seeder, para valer em `db:seed` |
| Ponto | `-20.3139988, -40.2922971` (Palácio da Justiça, OSM), `precisao='endereco'`, `fonte='nominatim'` — antes `-20.320247, -40.337021` (`manual`, Centro), **4,4 km** fora. O ponto não está no seed: vive no banco de medição (insert no cabeçalho de `tests/medicoes/sede.mjs`) |
| Brasão | 22×22, raio 7, fundo `--mapa-ink`, anel 1,5 px `--mapa-disco`, glifo de 15 px com frontão + arquitrave + três colunas + embasamento. `zIndexOffset: 500` para não ficar debaixo do losango do Fórum Cível, a 240 m. Medido nos dois temas: glifo legível e separado do disco de Vitória |
| Disco → painel | `criarDiscos` recebe `espelhar` (`realcar` + `scrollIntoView({block:'nearest'})`) *(superado em 17/12/2026: `scrollIntoView` e `espelharDisco` saíram; o hover só realça — ver seção de 17/12/2026)*. Medido no navegador: hover em Muniz Freire, Dores do Rio Preto e Jerônimo Monteiro acende `.linha-comarca.espelho` e leva o painel a `scrollTop` 1550 — antes o espelho existia só no sentido painel → mapa |
| Contagem no município | a dica do polígono passou a usar `comarcaPorIbge` (o mapa que já existia para o clique): `Cariacica · 137 contatos`, `Domingos Martins · 19 contatos`. Antes só o disco — 10 a 18 px no meio do município — dizia o número |
| Realce | `.linha-comarca:hover` e `a.cartao-forum:hover` com tinta teal (`color-mix` 13% / 9%) e borda teal; `.espelho` mais forte (22% / 15% + barra de 3 px), porque o realce vem de fora e precisa ser achado no canto do olho |
| Texto | o resumo do painel virou **"69 comarcas e a Sede · 1.807 contatos"** (era "e a estrutura central"): mesmo rótulo do rail, mais curto, sem inventar hierarquia. "estrutura central" fica onde explica o nível — a linha da Sede e o olho do painel |
| Rail | a Sede passou a abrir `/local/MUN0000` (13/12, noite — a página do local é a tela dela; `/comarca/MUN0000` fica como 302 para link antigo); `Comarcas` trocou o mapa dobrado pelo **pino** do protótipo, e a marca virou o **"R" com o ponto** do protótipo |
| Atalho | `Ctrl K` do `atalho.js` ganhou o selo `<kbd>` no campo (sai abaixo de 768 px), como no protótipo |
| Prova | Pest **162 testes / 1.088 asserções**, acessibilidade **ACESSIBILIDADE OK** (0 violações A/AA em claro e escuro; `color-contrast` segue em "incompletos", que não é contraste aprovado — desde 22/12/2026 o gate mede os 13 pares de tokens nos dois temas; ver `docs/acessibilidade.md`), build do Vite OK, conferência no navegador dos itens acima nos dois temas |

## Terceira passada: dica contada no inset, brasão desviado e a Sede fora da lista (13/12/2026, noite)

| Ponto | Medida |
| --- | --- |
| Dica no recorte | `criarInset` monta `<strong>` com o nome e `.dica-meta` com a contagem, na mesma frase do polígono grande (`Cariacica · 137 contatos`). Medido em 1440×900 no zoom 9: **Serra / 59 contatos**, **Vitória / 166 contatos**, **Cariacica / 137 contatos**, **Vila Velha / 92 contatos**. Antes a miniatura era o único desenho que respondia só o nome — e os sete municípios da Grande Vitória ficam pequenos e colados nela, sem espaço para o disco dizer o número |
| Dica na borda do recorte | a caixa tem **~76×34 px** e a miniatura **144×208**: centrada, ela saía pela borda em Guarapari (−10 px à esquerda) e Fundão (−4 px em cima). `sticky: false` ancora a dica no centro do município, e `direcaoDaDica` escolhe o lado pelo centro projetado — Fundão desce, Guarapari abre à direita. Medidas as **7 dicas**: **0 cortadas** (folga mínima 5 px). A seta do Leaflet fica presa embaixo nas quatro direções, então `.dica-inset::before` sai de cena: na miniatura a caixa é o próprio ponteiro |
| Escopo novo no `estado` | `comarcaPorIbge` e `semComarca` passaram a ser funções do `estado`, não variáveis do `iniciar`: o `criarInset` é montado antes de `comarcaPorIbge` existir no escopo, e sem isso a dica da miniatura não resolve a comarca |
| Brasão × Fórum Cível | 240 m entre os dois, ≈4 px no zoom de abertura. `desviarSede()` mede com `mapa.latLngToContainerPoint` e leva o brasão ao primeiro canto livre de `CANTOS` (±17 px); medido no zoom 12,5: classe `pino-desviado`, `--desvio-x: -17px`, `--desvio-y: -17px`, haste de **24 px a −135°**, 1,5 px, teal a 65% ligando o canto do brasão ao ponto exato. Acima do zoom 14 a distância passa de 34 px e o desvio some sozinho. O `zIndexOffset: 500` sozinho não bastava: empilhava, mas sumia com o losango |
| Título e marca | `<title>` da moldura: **"Ramal · diretório de contatos do Espírito Santo"**; wordmark: **"Ramais e contatos do Espírito Santo"** (era "Diretório de contatos", que repetia a categoria) — substituído em 14/12 pela marca final **"Ramal · contatos do Judiciário do Espírito Santo"**. O rodapé da ficha impressa saiu de "do PJES" para "do Espírito Santo" — era o único lugar com a sigla da instituição |
| Destino da Sede | rail, linha do painel e pino do mapa abrem **`/local/MUN0000`**. `/comarca/MUN0000` responde **302** para a página do local, em vez de montar a tela de comarca para um local sem polígono; a tela da comarca perdeu o ramo da Sede (`foco-ponto`, seção "unidades", olho "estrutura central") |
| Lista de comarcas | a Sede saiu da primeira posição: seção **"Estrutura central · 1 local"**, depois **"Grande Vitória · 7 comarcas"** e **"Interior · 62 comarcas"**. Cabeçalho de coluna **"contatos"** com `aria-hidden="true"` — cada linha já anuncia "contatos: N" ao leitor de tela |
| Prova | Pest **164 testes / 1.089 asserções** em 21,5 s; Pint `passed`; PHPStan **0 erros**; build do Vite OK. Testes novos: rótulo da coluna com a contagem da seção e a Sede em seção própria com o link do local; a Sede na rota de comarca virou teste de **redirect** |

## Revisão do recorte, dica medida e GPS na linha do CEP (14/12/2026)

| Ponto | Medida |
| --- | --- |
| Recorte | `.inset` passou de 112×208 para **160×264**, `left: 16`, `bottom: 36` (o crédito do IBGE ocupa 6..27 e com pé 16 cobria a borda de baixo do cartão). No 1440×900 a caixa fica em `x 80`, `y 600`; o mapa interno mede 142×223,8 e o desenho dos sete municípios, 122×218. Com 112 o desenho media 83×148 e a dica de 91 px não cabia em direção nenhuma dentro dos 94 px do quadro |
| Título | "GRANDE VITÓRIA" numa linha: `white-space: nowrap`, texto de 100 px em 9,5 px de fonte, em caixa de 142 (21 px de folga de cada lado; com 11 px desde 15/12/2026 são 110,9 px e 15,5 px de folga — ver seção final) |
| Dica | `#inset-mapa` passou a `overflow: visible` (era `overflow: hidden` o que cortava a dica). `direcaoDaDica(ponto, tamanho, dica)` recebe a **caixa real medida no DOM** (91×35 px em "Cariacica · 137 contatos", não a estimativa de 76 px de antes) e ancora em `parte.getCenter()` — o centroide do polígono, que é o mesmo ponto que o Leaflet usa em `_prepareOpen` — e não no centro da bounding box. Ordem das direções: `top` → `bottom` → `right` → `left`. Medidas as 7 dicas por hover real: **0 cortadas**, folga mínima 1 px (Guarapari); Fundão desce, Vitória abre à esquerda, as outras cinco em cima. Antes: Guarapari −25 px e Fundão −6 px |
| Linha do CEP | O GPS saiu da terceira linha do cabeçalho e virou o **quadrado de mira ao lado do campo** (`[data-perto-gps]`, `hidden` sem JS, 34 px no desktop e 44 no toque): campo, "Ver distâncias" e mira na mesma linha. Com GPS aplicado, o formulário mostra "distâncias a partir de você · limpar"; "Localizando…" em tom neutro (`[data-tipo="buscando"]`) e a falha em vermelho |
| Chip | `.mapa-chip` desceu de `bottom: 92` para `36` (o lugar do inset quando o inset não aparece; o 92 era acima da pílula que saiu do mapa) |
| Régua | `enquadramento.mjs` cobra 160×264, pé 36, crédito fora do cartão, a linha do CEP alinhada (mesmo topo) e o alvo do GPS 34/44 px; a checagem da pílula (`.perto-mapa`) saiu, o seletor agora é `.perto-campo` |
| Pinos no celular | Revisados em 390×844, dsf 3, `?lat=-20.320&lon=-40.340`: 5 selos de 15 px legíveis, sem sobreposição entre si nem com o losango vizinho, nenhum cortado pela folha, pelo crédito ou pela borda |
| Prova | Pest **164 testes** verdes; PHPStan **0 erros**; `enquadramento.mjs` verde nos três cenários; Playwright no celular com GPS negado (aviso + botão reabilitado) e concedido (navega para `?lat=-20.320&lon=-40.340` e mostra a linha de estado); varredura de privacidade com 0 telefone/e-mail nos caminhos do diff |

## Navegação, contagens e simetria dos painéis (14/12/2026)

| Ponto | Medida |
| --- | --- |
| Resumo de Comarcas | **"69 comarcas · 1.521 contatos"**. `ListarComarcas` passou a somar `contatos` das comarcas (`array_sum`) em vez de `Contato::count()`: **1.807** é a base inteira, com **286** da Sede; **1.521** é só comarcas (conferido no Postgres: 1.807 total, 1.521 com `locais.comarca_id IS NOT NULL`, 1 Sede, 69 comarcas ativas). O teste novo separa 4 contatos de comarca + 3 da Sede e exige 4 no painel |
| Sede fora de Comarcas | O painel da Sede não tem `<nav class="trilha">` nem "Comarcas" (a condição é `$local['comarca'] || $local['forum']`; Sede tem `forum` nulo e `comarca` nula) e não tem botão de voltar (`$voltar` só nasce para fórum ou unidade). Unidade da Sede mostra só o elo da Sede e o voltar aponta para `/local/MUN0000` |
| Rótulos | ~~O olho de todos os painéis do mapa é "ESPÍRITO SANTO"~~ (saiu em 14/12/2026, ver a seção final); a linha abaixo do título é `rótulo · fórum/comarca` ou `rótulo`, e o `MUN####` saiu do `ficha-meta`/`ficha-pe` (continua na URL e nas chaves internas). Comarca: `comarca · IBGE …`; município: `município · IBGE …` |
| Voltar | `<x-voltar :href :para>` é um link (não `history.back()`), usado em comarca (→ início), local (fórum → comarca; unidade/fórum da Sede → estrutura central; Sede não tem), contato (→ dono, via `dono.rotuloVoltar`) e nas listas planas (→ início). Mesmo alvo de toque de 44 px no celular |
| Voltar ao topo | `<x-voltar-topo />` no fim de cada painel (âncora real `#painel-mapa`, `data-voltar-topo`); `voltar-topo.js` mede `scrollHeight > clientHeight`, esconde quando o conteúdo cabe (área de 1440×900 na comarca: 786 = 786, botão oculto) e mostra quando rola (início 3.874 × 786), com rolagem suave, foco no `#painel-titulo` e respeito a `prefers-reduced-motion`. Em Favoritos mede a página; `setTimeout` no lugar de `rAF` para aba em segundo plano |
| Favoritos | "Ver comarcas" e "Ver sede" no estado vazio e no rodapé `.favoritos-atalhos`, com o mesmo peso e altura; "Ver sede" aponta para `/local/MUN0000` |
| Topbar e simetria | Em ≥1024 px, `.topbar` vira grid `1fr minmax(0, 520px) 1fr` (marca à esquerda, busca centralizada, ações à direita); `.marca-topo small` subiu para **12,5 px**; `.painel-mapa` uniformizado (gap 16, padding 22, h1 24 px) e `.cabeca-*` sem gaps próprios (superado em 15/12/2026: cabeçalho de local/comarca com 4 px entre a linha e o subtítulo) |
| Quatro melhorias aprovadas | 1) **Voltar ao topo** nas telas legadas `/telefones`, `/whatsapp`, `/emails` e `/ramais`: `<x-voltar-topo alvo="topo-folha" />` no fim da `.pagina`, com `#topo-folha` no `.folha` e `scroll-margin-top` de 68 px (122 no celular, onde a topbar legada tem 109 px); 2) **teclado na busca** (`resources/js/busca.js`): ↑/↓ percorrem os `a.linha-busca`, ↑ no primeiro volta ao campo, `Home`/`End` vão aos extremos, `Esc` no campo limpa o termo e em resultado devolve o foco ao campo com o texto selecionado; lembrete `.busca-atalhos` some no toque; 3) **Copiar link** no cabeçalho de comarca e local (`data-copiar` + `copiar.js`, rótulo estável `min-width: 104px`), na linha do olho, sem apertar o título; 4) **ficha A4 para fórum e Sede** via `ObterLocal::fichaDoLocal()`: contatos diretos + árvore na ordem do catálogo, folhas sem canal ditas e unidades intermediárias sem contato sem cabeçalho vazio; fórum de teste saiu com **41 blocos / 81 linhas em 3 páginas A4** e a Sede com **166 blocos / 286 linhas**; nenhum bloco estourou a largura de 688 px da coluna de impressão |
| Simetria global | Tokens de geometria (`--raio-painel 16`, `--espaco-painel 16`, `--padding-painel 22`, `--gutter 28`) aplicados a topbar, painel, folha e favoritos; em 1440×900 a topbar mede **56 px de altura com padding 0 28**, o painel abre em **x 988, y 84, 424×788**, a `.folha` em **y 84, 960 px** e Favoritos em **y 84** — todos no mesmo topo; o cabeçalho de comarca/local virou duas linhas (então olho + ações na primeira, título inteiro na segunda — o olho saiu em 14/12/2026 e a primeira linha ficou só com as ações), então "Sede Administrativa" cabe em uma linha (h1 27 px de altura, 363 px de largura; superado em 15/12/2026: o título volta para a primeira linha, ao lado das ações quando cabe e acima delas quando o nome é longo — ver seção final); a folha legada ganhou o mesmo raio de 16 px; no celular (390×844) nenhuma tela tem overflow horizontal e os três botões da Sede cabem na linha do olho (211 px) |
| Prova | Pest **168 testes / 1.131 asserções** em 16,1 s; Pint `passed`; PHPStan **0 erros**; build do Vite OK; ficha conferida em `Page.printToPDF` (A4, 3 páginas no fórum, nenhum `scrollWidth > clientWidth` em blocos/linhas); teclado da busca e cópia do link exercitados no navegador (rótulo vira "copiado" e volta em 1,6 s); novos testes em `FichaImpressaoTest`, `ComarcasTest`, `LocalTest`, `BuscaTelaTest`, `RamaisTest` e `ListagemContatosTest` |

## Painéis sem olho, setor do contato e comarca de um só fórum (14/12/2026)

| Ponto | Medida |
| --- | --- |
| Olho | `<p class="painel-olho">Espírito Santo</p>` saiu de início, busca, úteis, município, comarca e local (a regra `.cabeca-linha .painel-olho` morreu junto). Resta só o de Favoritos, que diz "guardados neste navegador". O estado é o mesmo em toda a base; o título e a trilha já dizem o lugar |
| Ações do local | Ordem **copiar link → imprimir → estrela** (a estrela fecha o grupo, na ponta). `title`: "Copiar link", "Imprimir/Salvar PDF", "Salvar nos favoritos"; `aria-label` do imprimir: "Imprimir/Salvar PDF de {nome}"; o da estrela trocou "Guardar" por "Salvar" no Blade e no `favoritos.js` |
| Trilha | Em 390×844 a trilha de `C001015` (`COMARCAS › CACHOEIRO DE ITAPEMIRIM › FÓRUM DESEMBARGADOR HORTA ARAÚJO`) quebra em duas linhas (itens de 53, 169 e 228 px; `ol` com 356 px de largura e 88 px de altura), sem `scrollWidth > clientWidth` e sem reticências. Em 1440×950 o painel de 424 px comporta a trilha em uma linha. Desde 15/12/2026 os elos usam `inline-flex` com `align-items: center` e o texto dos dois alinha no mesmo topo (ver seção final) |
| Setor | `<p class="contato-setor">setor · Nome</p>` entre o título da unidade e o rótulo `tipo · descrição`, com link para `/local/{unidade}#{setor}`. Medido em `C001015`: "setor · Cartório" → `/local/UNI0393#UNI0408`. O painel de contato continua: é a única tela com `tel:`/`mailto:`/`wa.me`, copiar/compartilhar e os outros contatos do mesmo dono. Desde 15/12/2026 o parágrafo fica em fluxo inline (sem `display: flex`), então "setor ·" e o valor começam na mesma linha e o link só quebra quando a linha acaba *(superado em 17/12/2026: o setor virou título e favorito; a unidade subiu para o fio da trilha e `.contato-setor` saiu)* |
| Favoritos | "fórum" → "fórum/órgão" na ajuda, no vazio e no `tipo` de `ResolverFavoritos`; "Ver comarcas"/"Ver sede" sem `text-transform` (minúsculas como os demais elos). Comarca não é favoritável: o favorito é de nó (fórum/órgão, unidade, setor) e a comarca é agrupamento/rota de passagem |
| Comarca de um fórum | `GET /comarca/MUN0029` responde **302 → /local/FOR0032** (Cachoeiro de Itapemirim, um fórum ativo); `ComarcaController` conta os fóruns ativos de locais ativos pelo mesmo recorte de `ObterComarca` (`ObterLocal::comarca()` e `ObterContato` devolvem `foruns: int`); o painel de seleção só existe com 2+ ou 0 fóruns. No `FOR0032`: trilha `COMARCAS › CACHOEIRO DE ITAPEMIRIM` com a comarca em `<span class="trilha-texto">` (sem link) e voltar "Voltar para as comarcas"; com 2+ fóruns o voltar é "Voltar para comarca · Linhares" |
| Subtítulo e código | `contato-dono a` passou a usar `text-decoration` (sublinhado nas duas linhas do título, não só na última) — defeito antigo que apareceu com "Núcleo de Audiência de Custódia – Subnúcleo Sul" em 390 px |
| Prova | Pest **171 testes / 1.155 asserções** verdes; build do Vite OK; sem overflow horizontal em 390×844 nas telas medidas |


## Cabeçalhos, trilha, setor, Comarcas e topbar (15/12/2026)

*(O cabeçalho do local/comarca desta seção foi superado na seção final: as ações descem para abaixo do rótulo.)*

| Ponto | Medida |
| --- | --- |
| Cabeçalho do local | O `h1` entrou para dentro de `.cabeca-linha`, antes de `.cabeca-acoes`, com `flex: 0 1 auto`, `min-width: 0` e margem 0 (a regra `.cabeca-linha + h1` morreu). Em 1440×950 o "Fórum Cível" divide a linha com os botões (centros em 205 px; h1 127,3 px + ações 186,6 px em 378 px úteis). No `FOR0005` o nome de duas linhas "Fórum Desembargador Antônio José Miguel Feu Rosa" ocupa a largura toda e as ações descem para a linha de baixo, alinhadas à direita (8 px de vão) — o título nunca fica abaixo dos botões. Em 390×844 o "Fórum Cível" ainda cabe ao lado das ações (vão de 28,7 px) e o nome longo fica em duas linhas acima delas |
| Local e comarca | `.cabeca-local` e `.cabeca-comarca` viraram coluna com `gap: 4px` entre a linha do título e o subtítulo (`local-meta`/`comarca-chave`); comarca com "Vitória" mede centros iguais (168 px) para h1 e botão |
| Trilha | `.trilha a, .trilha-texto` com `display: inline-flex; align-items: center`: o texto dos elos mede o mesmo `y` (156,25 px em 1440; 503,63 px em 390), acabando com o desnível de 3,25 px entre o `<a>` de 20 px (44 no celular) e o `<span>` de 13,5 px; em `FOR0005` "Comarcas › Serra" alinha na mesma linha |
| Setor no contato | `.contato-setor` sem `display: flex`: "setor ·" e "Gabinete, Assessoria e Sala de Audiência da 10ª Secretaria Inteligente (1º, 6º, 8º e 9º JECs)" começam na mesma linha (236,4 px em 1440; 606,4 px em 390) e o link quebra na largura do painel (2 linhas, caixa de 30,8 px); contato com "Cartório" segue em uma linha |
| Comarcas | `.painel-comarcas .cabeca-lista h1` com `margin-top: -4px` (substitui os 8 px): a tinta de "Comarcas" fica a **24 px** da borda superior (era 36) e a 24 px da esquerda — medido em pixel na captura 1440×950; `.painel-comarcas > .lista-comarcas` sobe 6 px (vão de 16 para 10 px de caixa). A dica do CEP termina em 257 e `CONTATOS` começa em 276: 19 px de tinta livre entre os dois |
| Inset da Grande Vitória | `.inset-titulo` de 9,5 para **11 px** com `line-height: 1.3`: a caixa do título continua com 22,3 px, o cartão segue 160×264 e o mapa interno 142×223,7; `enquadramento.mjs` verde em 8,25 / 7,75 / 6,75. "GRANDE VITÓRIA" mede 110,9 px em 142 (15,5 px de folga de cada lado) e o texto fica centrado (104,5..215,4 no cartão 89..231) |
| Topbar | `.marca-topo` sem padding lateral (era `0 6px`): a logo começa em x 28, a calha esquerda, e as ações terminam em 1412 = 1440 − 28 (simetria de 28 px nas duas pontas); marca com 341,1 px em 1440 e centro vertical nos 44 px. Entre 1024 e 1319 px o `small` sai (em 1319 a coluna `1fr` tem 308,5 px para 341 px de marca com texto; sem o texto a marca fica em 83,5 px); a partir de 1320 px volta (vão de 30,9 px até a busca em 1320; a busca segue centralizada, x 460..980 em 1440). Em 390×844 menu em x 16, marca em 72, ações terminando em 374 (16 px da borda). *(Superado em 29/12/2026: o glifo ancora no eixo dos ícones do rail — caixa em x 18,5 e "Ramal" em 53,5 — item 46 de `docs/v3-interface.md`.)* |
| Prova | Pest **171 testes / 1.155 asserções** verdes; `enquadramento.mjs` **OK** nos três cenários; build do Vite OK; capturas em 1440×950 e 390×844 de início, comarca, local e contato sem overflow horizontal |

## Ações abaixo do rótulo no cabeçalho (15/12/2026, noite)

*(Superada na seção final: as ações voltam para a linha do título quando cabem; no celular seguem abaixo do rótulo.)*

| Ponto | Medida |
| --- | --- |
| Ordem | Título → rótulo → botões de ação → números em `local.blade.php` (Sede, fórum, unidade) e `comarca.blade.php`. `.cabeca-linha` saiu do markup e do CSS (morreu junto `.cabeca-linha h1`); o `h1` de `.cabeca-local`/`.cabeca-comarca` fica com `margin: 0` e o `gap: 4px` do cabeçalho dá o respiro entre título, rótulo e ações |
| Local | Em 1440×950 a Sede mede h1 363×27 em y 107, `.local-meta` em y 138 (15 px de caixa) e `.cabeca-acoes` 187×32 em x 1187, y 157 (vãos de 4 px). No `FOR0005` o nome em duas linhas (363×55 em y 189) leva o rótulo a y 248 e as ações a y 267 — não volta a dividir a linha com o título |
| Comarca | Em 1440×950 "Vitória": h1 378×27 em y 153, `.comarca-chave` em y 184 e `.cabeca-acoes` 115×30 em x 1274, y 203. Em 390×844 a coluna mede 356 px e o cabeçalho não tem `scrollWidth > clientWidth` |
| Celular | Em 390×844 a Sede punha `.cabeca-acoes` 211×44 em x 162, abaixo do rótulo (superado em 16/12/2026: as ações só descem quando não cabem — ver a seção de 16/12/2026); a página não tem overflow horizontal (docSW 390) |
| Contato | Não mudou: a estrela segue ao lado do título do dono (`.cabeca-dono`) e a fileira copiar/ligar/whatsapp/e-mail/compartilhar já fica abaixo do valor — o cabeçalho do contato não usa `.cabeca-acoes` |
| Prova | `assertSeeInOrder` novo em `LocalTest` (`painel-titulo` → `local-meta` → `cabeca-acoes`) e `ComarcasTest` (`painel-titulo` → `comarca-chave` → `cabeca-acoes`); Pest **171 testes / 1.157 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `npm run build` OK; capturas em 1440×950 e 390×844 |

## Ações na linha do título quando cabem (15/12/2026, noite)

| Ponto | Medida |
| --- | --- |
| Regra | Título e rótulo viram `.cabeca-titulo` (coluna flex à esquerda); `.cabeca-acoes` é o segundo item de `.cabeca-local`/`.cabeca-comarca` com `flex-wrap: wrap`. Quando a largura intrínseca do bloco (maior entre título e rótulo) + 8 px + ações cabe na linha, os botões dividem a linha do título; quando não cabe, o wrap os derruba para abaixo do rótulo, alinhados à direita. Sem JS |
| Desktop (1440×950, painel 422) | **Fórum Cível** (`FOR0001`): cabeçalho 46 px, h1 127×27 em y 189, rótulo em y 220, ações 187×32 em x 1202, y 189 (mesma linha); **Vitória** (`MUN0001`): cabeçalho 46 px, h1 150×27 em y 153, rótulo em y 184, ação 115×30 em x 1274, y 153; **Sede** (`MUN0000`): 222 + 8 + 187 > 378, cabeçalho 82 px, h1 em y 107, rótulo em y 138, ações 187×32 em y 157; **`FOR0005`** (duas linhas, 55 px): cabeçalho 110 px, rótulo em y 248, ações em y 267 |
| Celular (390×844) | **(superado em 16/12/2026 — ver a seção de 16/12/2026, o cabeçalho não força mais coluna)** O cabeçalho forçava `flex-direction: column` em `max-width: 767px` (alvos de 44 px): Sede 92 px (h1 y 430, rótulo y 459, ações 211×44 em y 478), Fórum Cível 92 px, Vitória 92 px (ação 115×44 em y 540); `docSW` 390 e zero overflow no cabeçalho. O seletor `.painel-mapa .cabeca-local h1`/`.cabeca-comarca h1` com `margin: 0` vence a margem de 6 px que `.painel-mapa h1` aplicava no celular (o cabeçalho encolheu de 104 para 92 px) |
| Contato | A estrela continua ao lado do título do dono (`.cabeca-dono`) e a fileira de ações abaixo do valor. Na ficha de contato de setor, `data-favorito` é a **unidade** (o dono), não o setor — `ContatoTest` cobre com `assertSee`/`assertDontSee` |
| Prova | Pest **171 testes / 1.159 asserções** verdes; PHPStan **0 erros**; `npm run build` OK; capturas e medidas em 1440×950 e 390×844 |

## Ajuste do painel de Úteis: ações, número-link, favorito e gaveta acima do painel (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado, com
`UTL0001` trocado por um número sintético discável (`(27) 3232-0000`) para ver o link e depois
restaurado).

| Ponto | Medida |
| --- | --- |
| Cabeçalho (`/uteis`) | `.cabeca-uteis` 378×109 em 1440×950 (h1 em y 107, rótulo em duas linhas y 138–180, `.cabeca-acoes` 187×32 em x 1202, y 184): empilha como a Sede, porque "Telefones úteis" + 8 + 187 > 378. Três ações: `copiar link` 115×30, imprimir 32×32, estrela 32×32 — mesmas peças de `local`/`comarca`. **Nenhum `.botao-voltar`** na página |
| Celular (390×844) | `.cabeca-uteis` 356×116 (h1 y 432, rótulo y 461, ações 211×44 em x 162, y 504); `docSW` 390 sem overflow; os três botões com 44 px de altura |
| Número-link | Número real vira `<a class="util-valor util-valor-link" href="tel:2732320000">` (sintético: `(27) 3232-0000` está em `.privacidade-sinteticos`) com cor `--accent` (`rgb(45, 212, 191)`) e fio inferior de 40% de opacidade; altura do alvo 44 px no celular; no print `color: inherit; border-bottom: 0`. A cópia fica em `.util-acoes`, fora do link |
| Quebra do número no celular | Com o "discar" fora, `.util-fim` de 46% para **52%**: o valor passa de 97 px (duas linhas, 36 px de altura) para **112×18** em uma linha; o bloco do nome fica com 129 px |
| Favorito `UTEIS` | `GET /favoritos/dados?chaves=UTEIS` devolve `chave=UTEIS, nome="Telefones úteis", tipo=lista, contexto="Espírito Santo", contatos=null, url=/uteis`; `/favoritos` omite a contagem quando `contatos` é `null` |
| Gaveta × painel | `.gaveta` `z-index` 60 → **600** (acima de `.painel-mapa`, 500): o pé `rail-em-breve` ("Gestão em breve") fica em y 784–832 e o `elementFromPoint` no centro devolve `rail-em-breve` dentro da gaveta (antes devolvia `linha-nome` do painel). `.toast` 60 → **560** (acima do painel, abaixo da gaveta) |
| Ícone do rail | `@case('uteis')` virou bocal pequeno + interrogação: bocal `translate(.6 7.6) scale(.55)` com `vector-effect="non-scaling-stroke"` (sem ele o traço caía de 1,7 para 0,94), "?" com `stroke-width` 1,9 e ponto 2,4; lido em 22 px no rail e no zoom 3× |
| Impressão | Em `emulateMedia('print')`: `.cabeca-acoes` e `.util-acoes` somem, cabeçalho permanece, link sem cor nem sublinhado |
| Prova | Pest **176 testes / 1.190 asserções** verdes (`UteisTest` 7, `FavoritosTest` 7); Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0 dado real; `npm run build` OK; capturas em 1440×950, 1280×900 e 390×844 |

## Terceira rodada do painel de Úteis: agrupamento, cópia no mascarado, ícone e respiro (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado: os 11
números com X; o link `tel:` é coberto pelo `UteisTest` com `(27) 3232-0000`, que está em
`.privacidade-sinteticos`).

| Ponto | Medida |
| --- | --- |
| Respiro do cabeçalho (`/uteis`) | `.cabeca-uteis` 378×117 em x 1011, y 107 (antes 378×109); h1 y 107; `.painel-linha` 378×42 em y 138; `.cabeca-acoes` 187×32 em x 1202, y 192 — **12 px** entre o fim do rótulo (180) e o topo das ações (192), antes 4 px |
| Agrupamento | **8** `.linha-util` para **11** `.util-numero`: Central de ajuda 1, Banco (SAC) 1, Banco (Ouvidoria) 1, Corregedoria 1, Escola de formação 2, Previdência (perícia) 3, Sindicato 1, Ordem dos Advogados 1. Cada número mantém o `id` da chave (`/uteis#UTL0005`…), então a âncora da busca continua valendo |
| Número mascarado | É `<button class="util-valor util-valor-link util-valor-copia" type="button">`, não mais `<span>`: 11 botões, 0 `<a>` no seed mascarado; cor `rgb(45, 212, 191)` (`--accent`), fio inferior de 40% de opacidade, JetBrains Mono 13 px, `cursor: pointer`. Clique copia `(27) 3232-XXXX` (lido de `navigator.clipboard.readText()`), mostra `.toast` "Número copiado" com `toast-visivel` e some em 2,4 s — o mesmo toast de `compartilhar.js`, agora em `resources/js/aviso.js` |
| Número real | `UteisTest` prova `<a class="util-valor util-valor-link" href="tel:2732320000">` **e** a pílula de copiar fora do link (`aria-label="Copiar Detran: (27) 3232-0000"`) — o comportamento de 15/12/2026 de manhã segue igual |
| Ícone do rail | `@case('uteis')` virou `<circle cx="12" cy="12" r="8.7">` + haste `M12 11.2v5.1` (traço 1,9) + ponto `M12 7.8h.01` (traço 2,6); `r="8.7"` aparece **2** vezes no HTML (`/uteis`): rail e gaveta do celular |
| Celular (390×844) | `.cabeca-uteis` 356×124 em x 17, y 386; `.cabeca-acoes` 211×44 em x 162, y 466; `.util-numero` 112×44; `docSW` 390 **sem overflow** e `scrollWidth` do painel igual ao `clientWidth`; alvo de toque do número 44 px |
| Impressão | Em `emulateMedia('print')`: `.cabeca-acoes` `display: none`; o número-botão sai com `color: rgb(17, 17, 17)` e `border-bottom: 0` |
| Prova | Pest **177 testes / 1.201 asserções** verdes (`UteisTest` 8); Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0 dado real; `npm run build` OK |

## Quarta rodada do painel de Úteis: lista igual à de contatos do local e ícone de telefone (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado — 11
números com X; o `tel:` do número real é coberto pelo `UteisTest` com `(27) 3232-0000`).

| Ponto | Medida |
| --- | --- |
| Linha | **11** `.linha-util`, uma por número, **47–48 px** de altura (a linha de contato da Sede: 47 px); quadrado de ícone 28×28 em x 1011, y 263; valor 112×18 em x 1049, y 262 — mono 13 px peso 500, `rgb(234, 251, 255)`; subtítulo `Telefone · Central de ajuda` 271×15 em y 280; pílula 59×30 em x 1330, y 262 — **as mesmas caixas da linha de contato da Sede** medidas no mesmo navegador: ícone 28×28, valor 18 px de altura, pílula 59×30 em x 1330 |
| Formato | o **número é o título** e `Telefone · <nome>` desce para a linha de baixo: 11 subtítulos, com "Escola de formação" duas vezes e "Previdência (perícia)" três (o nome repete só ali, nunca como título); pílula "copiar" visível em maiúsculas por `text-transform` (o DOM diz `copiar`); cada `<li>` leva `id="UTL..."` |
| Número mascarado | `<button class="contato-valor util-valor-copia" data-copiar="(27) 3232-XXXX" data-aviso="Número copiado">`; o clique copia `(27) 3232-XXXX` (`navigator.clipboard.readText()`) e mostra o `.toast` "Número copiado" com `toast-visivel`; a pílula repete a ação |
| Número real | `UteisTest` prova `<a class="contato-valor util-valor-link" href="tel:2732320000">(27) 3232-0000</a>` e a pílula fora do link (`aria-label="Copiar Detran: (27) 3232-0000"`) |
| Ícone do rail | `@case('uteis')` = `<circle cx="12" cy="12" r="9.1">` + `<g transform="translate(6.46 6.5) scale(.46)">` com o handset do Lucide e `vector-effect="non-scaling-stroke"`; `r="9.1"` aparece **2** vezes no HTML (`/uteis`), rail e gaveta. Candidatos testados no rail: bocal + ondas (perto do bocal de Telefones), mesa (barra + trapézio, lido como impressora), círculo + fone (escolhido) |
| Celular (390×844) | linha **74** px; `.contato-valor` e `.botao-copiar` com 44 px de alvo; `docSW` 390 **sem overflow**, `scrollWidth` do painel igual ao `clientWidth` |
| Impressão | Em `emulateMedia('print')`: `.linha-util .botao-copiar` `display: none`; o valor imprime em `rgb(17, 17, 17)` e subtítulo e fonte em `rgb(71, 85, 105)`; o ícone mantém a cor de acento |
| Prova | Pest **177 testes / 1.203 asserções** verdes (`UteisTest` 8); Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0 dado real; `npm run build` OK |

## Quinta rodada do painel de Úteis: ícone de telefone de disco (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado; a
página é a mesma, só o glifo do rail mudou).

| Ponto | Medida |
| --- | --- |
| Ícone do rail | `@case('uteis')` = monofone `M6.8 4.1h10.4…` + base `<rect x="3.3" y="12.4" width="17.4" height="7.5" rx="2">` + disco `<circle cx="12" cy="16.15" r="2.55">`; `svg` **22×22 px** em x 20,5, y 246,97, `stroke-width` 1,7 (herdado do `svg`) |
| Ocorrências no HTML | string do novo `path` aparece **2×** em `/uteis` (rail e gaveta do celular); `circle[cx="12"][cy="12"][r="9.1"]` do ícone antigo: **0** |
| Candidatos no rail | Playwright 3×, escuro e claro, trocando só o `innerHTML` do `svg` alvo: casco em arco leu como maleta; disco com ponto central leu como câmera; base retangular + disco vazado leu como telefone de disco/aparelho de mesa e foi o escolhido |
| Celular (390×844) | gaveta aberta pelo botão "Abrir navegação" com o telefone de disco; `docSW` 390 = `innerW`, **sem overflow** |
| Prova | Pest **177 testes / 1.203 asserções** verdes (`UteisTest` 8); Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0 dado real; só Blade (sem `npm run build`) |

## Sexta rodada do painel de Úteis: nome do serviço com presença (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado), em
1440×950 (escuro e claro) e 390×844. O número continua sendo o título; o que mudou foi o peso do
nome do serviço na linha, sem seção nem acordeão.

| Ponto | Medida |
| --- | --- |
| Texto | **11** `.linha-util` e **11** `.util-nome`; ocorrências de `Telefone ·` no painel: **0** (antes eram 11 prefixos, todos iguais — os 11 itens são `tipo = Telefone`); "Escola de formação" 2×, "Previdência (perícia)" 3×, agora só no nome |
| Tipografia | `.util-nome` **12 px, peso 500**, `line-height` 16,8 px, cor `rgb(234, 251, 255)` (escuro) / `rgb(16, 26, 36)` (claro), a mesma de `--text`; número segue `.contato-valor` mono **13 px/500**; fonte 9,5 px mono; vão número→nome de 1 px |
| Altura da linha | **49,3–50,3 px** no desktop (era 47–48 px na quarta rodada); **75,8–76,8 px** no celular (era 74 px) — 2 px a mais por linha, 22 px no total das 11 |
| Caixas (1440) | conteúdo do painel 422 px de `clientWidth` (424 px de borda, 378 px de conteúdo interno); `.util-nome` 271×17 px na primeira linha, `.contato-valor` 112×18 px; `scrollWidth` 422 = `clientWidth` 422 |
| Papel | Em `emulateMedia('print')`: `.util-nome` em `rgb(17, 17, 17)`, peso 500, 12 px; `.linha-util .botao-copiar` com `display: none` |
| Celular (390×844) | `.util-nome` 12 px; `docSW` 390 = `innerW` 390; painel 388 = 388; **sem overflow** |
| Prova | Pest **177 testes / 1.204 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0; `npm run build` OK |

## Sétima rodada do painel de Úteis e títulos do painel (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado), em
1440×950 (escuro e claro) e 390×844. Duas mudanças: o nome do serviço saiu de `--text` e o título
de 24 px que abre o painel ganhou a mesma margem superior e esquerda.

| Ponto | Medida |
| --- | --- |
| Cor do subtítulo | `.util-nome`: **12 px, peso 500**, `line-height` 16,8 px, `rgb(140, 163, 182)` no escuro (`--text-muted`) e `rgb(76, 97, 117)` no claro; antes era `rgb(234, 251, 255)` / `rgb(16, 26, 36)` (a mesma de `--text`). `.contato-valor` segue em `--text`: `rgb(234, 251, 255)` / `rgb(16, 26, 36)` |
| Contraste | `--text-muted` sobre `--surface`: **6,53:1** no escuro (`#8CA3B6` em `#111C2E`) e **6,41:1** no claro (`#4C6175` em `#FFFFFF`) *(superado em 17/12/2026: `#455b70` → 6,2:1 sobre `#edf1f5` e 7,0:1 sobre `#fff`)*; o valor em `--text` fica em 16,06:1 / 17,57:1. Ambos acima de 4,5:1 para texto pequeno |
| Linha | **49,3–50,3 px** no desktop e **75,8–76,8 px** no celular — as alturas da sexta rodada não mudaram; o painel continua sem overflow (`scrollWidth` 422 = `clientWidth` 422 em 1440; 388 = 388 em 390; `docSW` 390 = `innerW` 390) |
| Papel | Em `emulateMedia('print')`: `.util-nome` em `rgb(71, 85, 105)` (`#475569`), `.contato-valor` em `rgb(17, 17, 17)` (`#111`) e `.linha-util .botao-copiar` com `display: none` |
| Títulos (1440) | Comarcas, Sede, Telefones úteis e Busca: caixa do `h1` em **x 23, y 19** (tinta em **x 24, y 24**; Úteis mede x 23 pela tinta do "T"); antes Sede e Úteis ficavam em tinta y 28 e Busca em y 35–36. `.cabeca-topo` aplica `margin-top: -4px`; `.cabeca-municipio h1` passou a `margin: 0` e fica alinhado a comarca/local depois do voltar (y 69) |
| Títulos (390) | Topo do painel: Comarcas e Úteis em y 57, Sede e Busca em y 55 (o vão entre `.puxador` e `<header>` é 16 px nos painéis de Comarcas/Úteis e 14 px nos de local/Busca — o que difere em 2 px é o vão do painel, não a margem do título); x 17 nos quatro; painéis filhos seguem com voltar/trilha acima (comarca/município y 121, local y 175) |
| Prova | Pest **177 testes / 1.204 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0; `npm run build` OK |

## Oitava rodada: serviço de Úteis favoritável e ícone redesenhado (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado),
em 1440×950 e 390×844. Cada subtítulo de `/uteis` passou a ser um local favoritável e o ícone
do rail foi refeito a partir das duas referências recebidas.

| Ponto | Medida |
| --- | --- |
| Estrelas | **11** `.linha-util`, **11** `.util-sub` e **11** botões de serviço; **8** grupos distintos: Escola de formação 2, Previdência (perícia) 3, os outros 6 com 1. A estrela fica dentro do subtítulo, depois do nome (`data-favorito="UTEIS-<slug>"`); `data-favorito="UTEIS"` da página continua **1** |
| Altura | Desktop **49,3–50,3 px** (mesmas alturas da sexta rodada); celular **75,8–76,8 px**; `scrollWidth` = `clientWidth` no painel (422/422 em 1440; 388/388 em 390) e `docSW` = `innerW` (390) |
| Botão | Desktop **22×22 px** (ícone 13 px), pseudo-elemento `::after` com `inset: -5px` = alvo de 32 px; celular **44×44 px** (ícone 13 px), `::after` com `inset: 0` — a régua de acessibilidade mede a caixa real do botão a 390 px, e a margem vertical `-14px` mantém a linha em 75,8–76,8 px; a caixa de 22/44 px não altera a altura da linha graças à margem vertical negativa |
| Interação | Clicar na 1ª estrela de Escola de formação deixa as **duas** com `aria-pressed="true"` e grava `{"v":1,"chaves":["UTEIS-ESCOLA-DE-FORMACAO"]}`; recarregar mantém as duas acesas; clicar na última apaga as duas e deixa `chaves: []`. Em `/favoritos`, o item resolve como **Escola de formação** · `setor · Telefones úteis · 2 contatos` e aponta para `/uteis#UTL0005` |
| Papel | `emulateMedia('print')`: `.util-sub .favorito-botao` com `display: none`; o nome e o número seguem no papel |
| Ícone | O `@case('uteis')` agora é monofone em arco, base em sino e anel de disco, 22×22 px no rail (`x-icone`), traço 1,7; o vão entre fone e base ficou visível no recorte em 4× (a versão anterior tinha base retangular e disco `r=2,55`) |
| Prova | Pest **179 testes / 1.220 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0; `npm run build` OK |

## Nona rodada: Úteis agrupada por serviço e ícone do rail ampliado (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado),
em 1440×950 e 390×844. Cada serviço de `/uteis` virou um grupo com uma estrela no cabeçalho e o
ícone do rail foi ampliado para o tamanho dos vizinhos.

| Ponto | Medida |
| --- | --- |
| Estrutura | **8** `.grupo-util`, **8** `.util-grupo-cabeca`, **11** `.linha-util`, **0** `.util-sub`; **9** botões `data-favorito` no painel = 8 estrelas de serviço (uma por grupo) + a da página (`UTEIS`); a contagem `.util-grupo-conta` só sai nos grupos com 2+ números — Escola de formação `2` e Previdência (perícia) `3`, os outros 6 sem contagem. Âncoras `UTL0001`–`UTL0011` seguem na linha |
| Altura | Cabeçalho de grupo **44 px** no desktop e **56 px** no celular (8+4 px de padding + estrela real de 44 px); linhas **44–45 px** / **58–59 px**; estrela do grupo **32×32 px** no desktop e **44×44 px** no celular, borda direita em x 1389 (mesma das pílulas); `scrollWidth` = `clientWidth` no painel (422/422 em 1440; 388/388 em 390) e `docSW` = `innerW` (390); `scrollHeight` 1215 no desktop e 1510 no celular |
| Interação | Clicar em `[data-favorito="UTEIS-ESCOLA-DE-FORMACAO"]` deixa o botão com `aria-pressed="true"`, rótulo "Remover Escola de formação dos favoritos" e grava `{"v":1,"chaves":["UTEIS-ESCOLA-DE-FORMACAO"]}`; em `/favoritos` o item resolve como **Escola de formação** · `setor · Telefones úteis · 2 contatos` e aponta para `/uteis#UTL0005` (comportamento de `ResolverFavoritos` inalterado) |
| Papel | `emulateMedia('print')`: as 8 estrelas de `.util-grupo-cabeca` com `display: none`; `.util-nome` em `rgb(71, 85, 105)`, `.contato-valor` em `rgb(17, 17, 17)` e fio entre grupos em `rgb(203, 213, 225)` |
| Ícone | Mesmo desenho do telefone de disco, ampliado no `@case('uteis')`: monofone em arco com `<g transform="translate(12 6.4) scale(1.22) translate(-12 -6.4)">` e `vector-effect="non-scaling-stroke"` (traço 1,7 preservado), base retangular `x 3,8–20,2 × y 12,7–20,6`, `rx="2,5"`, e disco `r="2,4"`. Caixa do svg 22×22 px; tinta (getBBox) **19 × 18,1 unidades** em x 2,5, y 2,5 = 17,4 × 16,6 px, contra 15,6 × 17,3 da oitava rodada; vizinhos: Sede 19,6 × 16, Telefones 16,2 × 16,2, Ramais 17,2 × 17, Comarcas 12,8 × 16,8, Favoritos 16,2 × 15,6 |
| Prova | Pest **179 testes / 1.225 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0; `npm run build` OK |

## Décima rodada: fone de chamada no rail, linha centrada e notas fora (15/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado),
em 1440×950 e 390×844. O ícone de Úteis foi trocado, a linha de contato foi centrada e as duas
notas de rodapé do painel saíram.

| Ponto | Medida |
| --- | --- |
| Alinhamento | Desktop: `.linha-util` com `align-items: center`; `li`, `.contato-icone`, `svg`, `.contato-valor` e `.botao-copiar` com centro em y **316,6** (antes o texto ficava em 310,1 — 6,5 px acima do ícone). Celular: todos em y **667,7** (antes o ícone ficava em 660,7 — 7 px acima do número). `.linha-util .contato-icone { margin-top: 0 }`; altura da linha segue **44 px** no desktop e **58 px** no celular |
| Notas | Painel com **0** `.uteis-nota` e `innerText` sem "documento de origem" nem "mascarados"; `$mascarados`/`$semFonte` saíram do controller e `mascarados`/`sem_fonte` de `ListarUteis`; `UteisTest` afirma `assertDontSee` das duas frases. O número mascarado segue sem `href` de `tel:` e com o valor-botão de copiar |
| Ícone | `@case('uteis')` = fone com duas ondas de chamada (bocal Lucide `M13.832 16.568…` + ondas `M14.05 2a9 9…` e `M14.05 6A5 5…`), 22×22 px no rail, tinta **20 × 20 unidades** (x 2–22, y 2–22), traço 1,7; **2×** no HTML servido (`/uteis`: rail e gaveta), **0×** o `rect` da nona rodada (`x="3.8" y="12.7"`) |
| Largura | `scrollWidth` = `clientWidth` no painel (422/422 em 1440; 388/388 em 390); `docSW` = `innerW` em 1440; no celular `innerW` 390 e `docSW` 390 |
| Prova | Pest **179 testes / 1.226 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `varrer_privacidade.py` 0; `npm run build` OK |

## Refinamento: busca paginada com filtro, três métricas na comarca e rail sem "em breve" (16/12/2026)

Medido no Chromium do Playwright contra o servidor local (`127.0.0.1:8000`, seed mascarado), em 1440×900 e 390×844.

| Ponto | Medida |
| --- | --- |
| Busca | `?q=cartorio`: título "cartorio", destaque **154**, chips "todos 154 · unidades e setores 86 · contatos 68" (36 px de altura no desktop, 3 chips em uma linha), linha "Mostrando 1–20 de 154 resultados", 20 `.linha-busca`, navegação "Página 1 de 8" com `rel="next"` |
| Filtro | `?q=cartorio&tipo=contato`: chip contatos com `aria-current="page"`, "Mostrando 1–20 de 68 contatos · ver todos", um grupo (20 contatos); `pagina=2` mostra "Mostrando 21–40 de 68 contatos", "Página 2 de 4", `rel="prev"` e `rel="next"` corretos |
| Tipo inválido | `?tipo=inventado` cai em todos (dois grupos no fixture); `?tipo=util` sem resultado avisa "Nenhum resultado deste tipo para 'cartorio'." e oferece "ver todos" |
| Comarca no celular | `.numeros-mapa.numeros-tres`: `grid-template-columns` **117,3 px × 3** em 390 px; células 117×56 px em x 18/136/255, y 601; `dd` 19 px, `dt` 9 px, sem quebra nem corte (FÓRUNS 2 · UNIDADES 26 · CONTATOS 166) |
| Favoritos | três `.favoritos-acao` no cartão vazio ("Ver comarcas", "Ver sede", "Ver telefones úteis" → `/`, `/local/MUN0000`, `/uteis`) e os mesmos três no rodapé; no celular quebram em duas linhas (2 + 1), 44 px de altura, sem corte |
| Rail | `innerText` = "Comarcas Sede Telefones Úteis Ramais Favoritos" (sem "Gestão"); `svg.getBBox()`: Telefones **16,2 × 16,2** e Úteis **16,2 × 16,2** (Sede 19,6 × 16; Ramais 17,2 × 17; Comarcas 12,8 × 16,8; Favoritos 16,2 × 15,6) |
| Prova | Pest **181 testes / 1.254 asserções** verdes; Pint `passed`; PHPStan **0 erros**; `npm run build` OK |

## Ações ao lado do título no celular quando cabem (16/12/2026)

| Ponto | Medida |
| --- | --- |
| Regra | Saiu o `flex-direction: column` que `max-width: 767px` aplicava em `.cabeca-local`, `.cabeca-comarca` e `.cabeca-uteis`. O cabeçalho segue o mesmo `flex-wrap: wrap` do desktop: `.cabeca-titulo` + 8 px + `.cabeca-acoes` na mesma linha quando a largura intrínseca cabe; só desce (alinhado à direita, via `margin-left: auto`) quando o nome é longo. Sem JS |
| Vitória no celular (390×844) | `h1` 150×25 em x 17, y 492; `.cabeca-acoes` 115×44 em x 258, y 492 — **mesma linha**, 91 px de folga entre o título e o botão; `docSW` 390 e zero overflow no painel |
| Fórum Cível (`FOR0001`) | `h1` 117×25 em x 17; `.cabeca-acoes` 211×44 em x 162, mesma linha; os três botões (copiar link 115×44, imprimir 44×44, estrela 44×44) mantêm alvo de 44 px |
| Nome longo (`FOR0031`, 52 caracteres) | `h1` 356×50 em duas linhas em y 546; ações descem para y 620, alinhadas à direita (x 162–373) — comportamento pedido |
| Telefones úteis | `h1` 356×25 em y 428; ações 211×44 em y 508, abaixo (150 + 8 + 211 > 356); título e botões sem corte |
| Desktop (1440×900) | Sem regressão: Vitória `h1` 150×27 e ações 115×30 em y 153; Fórum Cível `h1` 127×27 e ações 187×32 em y 189; Úteis com ações em y 188 |

## 16/12/2026 — descritor da marca em 768–1023 e busca na gaveta do celular

| Ponto | Medida |
| --- | --- |
| Defeito medido (antes) | Em `/telefones` a 768×1024 o campo da busca tinha 207,2 px (105,2 px de texto após `padding` 36+66) para um placeholder de 131 px: sobra −26 px, cortado; virava 0 em 794 e +1 em 795. Causa: `.marca-topo small` (341,1 px) visível em 768–1023, onde a topbar ainda é flex (o grid só entra em 1024) |
| Correção | A regra que escondia o descritor em 1024–1319 virou `@media (min-width: 768px) and (max-width: 1319px)`; a partir de 1320 o descritor volta (marca 341,1 px) |
| Topbar depois (768, 790, 794, 795, 1024, 1319, 1320, 1440) | `small` `none` até 1319 e `block` em 1320; sobra do placeholder 217 · 239 · 243 · 244 · 287 · 287 · 287 · 287 px; busca 449,8 px em 768 e 520 px de 1024 em diante; topbar 56 px em todas; `scrollWidth` = `clientWidth` (sem overflow) |
| Busca no celular (390×844, `/`) | A topbar do mapa esconde o campo abaixo de 768; a gaveta ganhou `.gaveta-busca` no topo: campo 203×44 (sobra 52 px de placeholder) e botão 44×44, painel 280×844 sem rolagem; os seis destinos seguem com 48 px (primeiro em y 75); enviar "vitoria" leva a `/busca?q=vitoria` e a topbar mostra o termo; Esc fecha a gaveta |
| Em 320×568 | Campo 203×44 e botão 44×44 cabem no painel de 280; `scrollWidth` = `clientWidth` = 320 |

## 16/12/2026 — rail aceso nas telas filhas e foco da gaveta

| Ponto | Medida |
| --- | --- |
| Item aceso no rail (desktop 1440) | `/` Comarcas; `/comarca/MUN0001` Comarcas; `/municipio/3205309` (302 para a comarca) e `/municipio/3200102` (302 para o local) Comarcas; `/local/FOR0001`, `/local/UNI0001` (unidade de fórum), `/contato/C000003` e `/contato/C000004` (do fórum) Comarcas; `/local/MUN0000`, `/local/UNI0660` e `/local/UNI0661` (unidades da Sede), `/contato/C000918`, `/contato/C000932` e `/contato/C000946` (da Sede) Sede; `/uteis` Úteis; `/telefones` Telefones; `/busca?q=vitoria` nenhum |
| Gaveta 390×844, abertura | Foco vai para `div#gaveta` (`tabindex="-1"`), não para o campo — no celular o teclado não sobe junto com o menu |
| Ordem do Tab (9 controles) | `#busca-gaveta` → botão Buscar → Comarcas → Sede → Telefones → Úteis → Ramais → Favoritos → Fechar → volta a `#busca-gaveta`; Shift+Tab no campo vai para Fechar |
| Fechamento | Esc e botão Fechar removem o diálogo e devolvem o foco a `.botao-menu` |

## 17/12/2026 — tema claro, hover, pinos e ficha do contato

| Ponto | Medida |
| --- | --- |
| Paleta clara (1440×950) | fundo `rgb(237, 241, 245)` (`#edf1f5`), painel `#fff` a 92%, tinta `#101a24`, suave `#455b70`, acento `#0b6b62`, borda `#5e7690`, contorno da malha `#5f7a94`, preenchimento `#7d97b1` a 30% (→ `#cbd6e1`). Pares WCAG 2.1 AA: texto/fundo 15,5:1, suave/fundo 6,2:1, suave/branco 7,0:1, acento/fundo 5,6:1, branco/acento 6,4:1, borda 4,7:1, contorno da malha 3,9:1 (fundo) e 4,5:1 (branco). A paleta de 12/12 (`#f6f8fa`, malha `#c2d1de`) dava `#e6ecf2` e a malha sumia |
| Hover | `--hover-bg: color-mix(in srgb, var(--text) 8%, transparent)` (clareia no escuro, escurece no claro); `.botao-tema` e `.botao-menu` trocam borda e tinta para `--accent`. Medido com `Input.dispatchMouseEvent` no `.botao-tema` (1390, 27.5): tinta/borda iam de `rgb(16,26,36)`/`rgb(94,118,144)` para `rgb(11,107,98)` (`#0b6b62`) e fundo para `color(srgb 0.063 0.102 0.141 / 0.08)`. **49 regras `:hover`** no CSS compilado |
| Hover do mapa/pino | `scrollIntoView` e `espelharDisco`: **0 ocorrências** em `mapa.js`; o hover acende `.espelho` na linha/cartão e realça o polígono sem mover `.painel-mapa.scrollTop`. `ESTILO_ATIVO.fillOpacity` 0,32 → 0,40 (malha 0,30, foco 0,46) para o realce aparecer no claro |
| Pinos | payload com **73 pinos** (72 fóruns + a Sede), **1 vazado** (`FOR0068`, precisão `manual` na Praça Três Poderes, `-18.981342, -40.741050`); 72 `endereco` (71 fóruns + Sede). `FOR0057` (`-19.153765, -40.626414`) e `FOR0071` (`-18.861950, -41.123005`) pelo nó do OSM (`osm/overpass`); `locais_geo` recarregado via `db/carregar-geo.py`. Antes: 70 pinos, 49 vazados |
| Ficha do contato de setor | `<h1 id="painel-titulo">` = nome do setor; estrela `data-favorito="{setor}"`; fio `Sede › ...`/`Comarcas › ...` com a unidade antes do título; "voltar" para `/local/{unidade}#{setor}`; `.contato-setor` removido do Blade e do CSS. `ContatoTest` 11 casos / `FavoritosTest` 7 casos verdes |
| Suíte | `php artisan test`: **190 testes / 1.322 asserções** verdes; `npm run build` OK; Pint `passed`, PHPStan 0, privacidade 0 |

## 17/12/2026 — rodada 2: dica no botão de tema, discos no centroide, pinos emendados e rótulos do dono

Mesma data da rodada anterior; corrige o que ficou faltando e aprofunda a medição. Tudo verificado contra o
banco local (`locais_geo` e `localStorage`) e o app em `127.0.0.1:8000` com Playwright (`chromium`, `1440×900`).

| Item | Medição |
|---|---|
| Dica do botão de tema | `.botao-tema` ganhou `::after` com `content: attr(data-dica)`. Em repouso (`dark`): `data-dica="Mudar para o tema claro"`, `aria-pressed="false"`, pseudo `content` `"Mudar para o tema claro"`, `opacity: 0`, `visibility: hidden`, caixa `169 × 28,9688 px`. No hover: `opacity: 1`, `visibility: visible` (mesma caixa). Após o clique (`light`): `data-dica="Mudar para o tema escuro"`, `aria-pressed="true"`, pseudo `"Mudar para o tema escuro"`. O botão fica em `x=1368, y=5,5, 44×44` (borda direita 1412 em viewport 1440); **dica superada no mesmo dia** — passou ao texto em duas linhas com estado e ação e a caixa para 239/251 × 43,94 px (ver "Botão de tema: hover anterior e dica com estado e ação"). |
| Disco por município | O ponto do disco era a **média dos vértices** do maior anel; ela caía fora do município em `3203908` (Nova Venécia) e `3203007` (Iúna). Passou a ser o **centroide de área** (shoelace), e o disco só usa outro ponto quando o centroide cai fora: Nova Venécia passou a ficar dentro; Iúna ficou fora do centroide e usa o ponto interior mais distante da borda (fallback). Resultado: **78 de 78** polígonos com o centro final dentro do próprio município; `window.__malha.discos` = 69 discos de comarca renderizados |
| Pinos corrigidos | Banco local: **73 de 73** locais com `precisao='endereco'`, 0 vazados (`nominatim` 1 + `nominatim/endereco` 2 + `nominatim/search` 21 + `osm/overpass` 2 + `photon/endereco` 18 + `photon/nome` 28 + `photon/rua` 1). `FOR0002`: `endereco`, `nominatim/endereco`, `-20.277345, -40.300166`, CEP `29066-380` (Avenida Fernando Ferrari, 1000). `FOR0068`: `endereco`, `photon/rua`, `-18.982187, -40.739468` (endereço de rua em Águia Branca, CEP `29795-000`). `db/geocodificar.py` passou a tentar endereço antes do nome, aceita só logradouro no Photon (`photon/rua`) e tem `--chaves` para refazer chaves isoladas |
| Rótulos de contatos | Página do fórum (`FOR0001`): `#titulo-contatos` = **CONTATOS DO FÓRUM 9**; Sede (`MUN0000`): **CONTATOS DA SEDE 5**. Ficha do contato (`#titulo-irmaos`): `C000003` = **OUTROS CONTATOS DO FÓRUM 6**; `C000045` = **OUTROS CONTATOS DA UNIDADE 1**; `C001267` = **OUTROS CONTATOS DO SETOR 2**; `C001803` = **OUTROS CONTATOS DA SEDE 4** (a Sede deixou de usar "estrutura central"). Ficha impressa da Sede contém **Contatos da sede** (título do bloco na `ObterLocal`) |
| Playwright | `tests/acessibilidade/node_modules` instalado via `npm ci` (Playwright já declarado no `package.json`/`package-lock.json`, versão `1.65.0`); `node acessibilidade.mjs http://127.0.0.1:8000 relatorio` passou; o `node_modules` fica fora do git |
| Suíte | `php artisan test`: **191 testes / 1.333 asserções** verdes (novos casos/asserções de rótulo em `LocalTest`, `ContatoTest` e `FichaImpressaoTest`); `npm run build` OK; Pint `passed`, PHPStan 0, privacidade 0 |

## 17/12/2026 — contatos do local recolhem como um setor

| Item | Medição |
| --- | --- |
| Cabeçalho | `#contatos` (fórum, sede e unidade) ganhou `<button class="secao-botao">` dentro do `h2.secao-titulo`, com `aria-expanded`, `aria-controls="contatos-lista"` e a lista num `div.secao-corpo` com `x-show`. O botão tem **44 px** de altura e sangra 6 px de cada lado (`width: calc(100% + 12px); margin: 0 -6px`): em 1440×900 vai de x 1005 a 1380 e o rótulo fica em x **1011**, o mesmo do título "unidades" logo abaixo; em 390×844, 368 px de largura (11–379), sem overflow |
| Abrir/fechar | Em `FOR0002` (25 contatos): `aria-expanded` `true → false → true`, `#contatos-lista` `block → none → block`, seta `rotate(90deg)` (para baixo) → `rotate(0)` (para a direita) → `rotate(90deg)`. Com a lista recolhida, o rótulo e a contagem **25** continuam visíveis; as 25 linhas somem |
| Sem JS | O `x-show` só esconde com Alpine: o HTML sai com a lista inteira e `aria-expanded="true"`, então a página sem JS continua aberta |
| Prova | `LocalTest` ganhou um caso para fórum, unidade e sede, mais asserções no caso do fórum; suíte **192 testes / 1.344 asserções** verdes; Pint `passed`, PHPStan 0, privacidade 0, acessibilidade OK (25 regras), `npm run build` OK |

## 17/12/2026 — outros contatos, setores e hover do tema

| Item | Medição |
| --- | --- |
| Outros contatos da ficha | `contato.blade.php` ganhou o mesmo cabeçalho de `#contatos`: `bloco-recolhivel` com `x-data`, `button.secao-botao` dentro do `h2#titulo-irmaos` (`aria-expanded`, `aria-controls="irmaos-lista"`), contagem e `secao-seta`, e a lista num `div.secao-corpo#irmaos-lista` com `x-show`. Em `C000012` ("outros contatos da unidade", 1 linha): `aria-expanded` true→false, lista block→none, contagem visível; sem JS fica aberta |
| Setores da unidade | O `.setor-corpo` não tinha `x-show`: o botão alternava `aria-expanded` e a seta, mas as linhas ficavam. Agora `x-show="aberto('<chave>')"` lê o mesmo `fechados` do `alternar`. Em `UNI0046` (11 setores): clique no 2º setor → `aria-expanded` true→false, corpo block→none, seta rotate(90deg)→rotate(0); reabre no segundo clique. "ver os 11 setores" alterna 3↔11 seções visíveis |
| Hover do tema | `.botao-tema:hover`: fundo `color-mix(in srgb, var(--accent) 12%, var(--surface))` (escuro ≈ rgb(20,50,63), claro ≈ rgb(226,237,236)), borda e glifo em `--accent`; o sol roda 45° e a lua inclina −20° na transição de 0,35 s; `:active` desce 1 px e reduz para 0,96. Sem `box-shadow` externo: o anel fica só no `:focus-visible`. Contraste do glifo sobre o hover: 7,2:1 no escuro e 5,3:1 no claro (AA); **hover superado no mesmo dia** — o botão voltou ao véu neutro com transição de 0,15 s (ver "Botão de tema: hover anterior e dica com estado e ação"). |
| Prova | Suíte **192 testes / 1.349 asserções** verdes (2 asserções novas em `LocalTest`, 3 em `ContatoTest`); Pint `passed`, PHPStan 0, acessibilidade OK, privacidade 0, `npm run build` OK |

## 17/12/2026 — o corte de setores vira uma linha

| Item | Medição |
| --- | --- |
| Linha do corte | `local.blade.php`: o antigo botão-pílula acima da lista virou `div.ver-todos-caixa[x-cloak] > button.ver-todos` depois do `@foreach` dos setores, com `aria-expanded` estático e `:aria-expanded`, texto em `span.ver-todos-texto` (`x-text`: "ver os outros N−3 setores" ↔ "mostrar os 3 primeiros") e `span.ver-todos-seta` com o mesmo chevron de 13 px. CSS: 44 px de alvo em qualquer largura, `padding 8px 6px` alinhado ao `.setor-botao`, borda superior em `--rule`, hover com 13% de `--mapa-disco` e texto em `--text` (sem barrinha, que lê como selecionado), seta para baixo quando recolhido (`rotate(90deg)`) e para cima quando aberto (`rotate(-90deg)`), `:focus-visible` com anel de 2 px para dentro |
| Medição (1440×900, `UNI0046` com 11 setores) | recolhido: 3 seções visíveis, linha logo abaixo da terceira (base da 3ª em y=1126, topo da linha em y=1129), rótulo "ver os outros 8 setores", `aria-expanded="false"`, seta para baixo, alvo 44 px de altura e 363 px de largura; clique: 11 seções visíveis, "mostrar os 3 primeiros", `aria-expanded="true"`, seta para cima; segundo clique volta a 3. Em 390×844: 44 px de altura, 356 px de largura, sem estouro horizontal; foco por teclado com anel de 2 px para dentro |
| Prova | Suíte **192 testes / 1.353 asserções** verdes (4 asserções novas no caso do corte em `LocalTest`); Pint `passed`, PHPStan 0, acessibilidade OK (25 regras aprovadas), privacidade 0, `npm run build` OK |

## 17/12/2026 — Botão de tema: hover anterior e dica com estado e ação

| Item | Medição |
| --- | --- |
| Hover | O hover do `.botao-tema` voltou ao estado anterior à rodada de 17/12/2026: `.botao-tema:hover` troca borda e tinta para `--accent` sobre o véu neutro (`background: var(--hover-bg)`), transição de **0,15 s** em borda, tinta e fundo. No escuro o fundo composto mede `rgb(34,46,63)` (acento `rgb(45,212,191)`, contraste **7,4:1**); no claro, `rgb(236,237,237)` (`#0b6b62`, **5,4:1**). Saíram a mistura de 12% do acento, o giro do glifo (sol 45°, lua −20°) e o `:active` que descia 1 px; no hover o glifo fica `transform: none` (medido no Playwright com o mouse sobre o botão em x=1368, y=6, 44×44) |
| Dica | O `::after` ganhou duas linhas com `white-space: pre` e `text-align: left`: o estado em uso e o que o clique faz. Em repouso (`dark`): `data-dica="Tema escuro\nClique para mudar para o tema claro"`, `aria-pressed="false"`, `content` `"Tema escuro\a Clique para mudar para o tema claro"`, `opacity: 0`, `visibility: hidden`, caixa **239 × 43,94 px**. No hover: `opacity: 1`, `visibility: visible` (mesma caixa), dica de x 1173 a 1412 e y 58 a 101,9. Após o clique (`light`): `data-dica="Tema claro\nClique para mudar para o tema escuro"`, `aria-pressed="true"`, `content` `"Tema claro\a Clique para mudar para o tema escuro"`, caixa **251 × 43,94 px** (x 1161 a 1412). Em 390×844 a dica fica em x 123–374 e em 320×700, em x 53–304: não corta à esquerda |
| Camada | `.topbar` passou de `z-index: 50` para **550** (e `.pular`, de 100 para 560): com 50, o `.painel-mapa` (500) cobria a segunda linha da dica, que pende abaixo dos 56 px da barra; a gaveta (600) e o toast (560) continuam acima. Captura em 1440×900 com a dica sobre o painel de Comarcas: as duas linhas visíveis |
| Docs e régua | `verificar-shas-citados.py`: o token de 7–40 hex agora precisa de ao menos uma letra `a-f` (código numérico do IBGE, como `3203908`, deixa de ser lido como SHA), e a declaração órfã de um SHA do v2 saiu de `.shas-citados`; `--estrito` sai 0 |
| Prova | `TemaTest` novo (6 asserções); suíte **193 testes / 1.359 asserções** verdes; Pint `passed`, PHPStan 0, privacidade 0, `npm run build` OK |

## 18/12/2026 — Sede: endereço oficial e pino no mapa

| Item | Medição |
| --- | --- |
| Causa | O servidor local é recarregado por `db/carregar-seed.py`, que gravava o placeholder do seed congelado da v2 — `Av. Exemplo, 1000`, CEP `29000-000` — em `MUN0000`, enquanto o `DiretorioSeeder` já trocava pelo endereço oficial. E `db/geocodificar.py` excluía a Sede do catálogo de 73 locais, então `locais_geo` ficava com 72 linhas, sem o ponto, e o mapa caía no aviso de "sem posição". |
| Endereço | Carga local e seeder agora gravam `Rua Desembargador Homero Mafra, 60 - Enseada do Suá, Vitória/ES`, CEP `29050-906`; `verificar-carga.sql` ganhou a 21ª invariante e a base passou a 77 PASS (50 estruturais + idempotência + 21 de carga + 5 de plano). |
| Pino | `db/geocodificar.py` passou a incluir `MUN0000` pelo endereço oficial; `locais-geo.csv` foi de 72 para 73 linhas (todas em `endereco`). `carregar-geo.py` gravou `MUN0000` em `-20.313999, -40.292297`, com `precisao='endereco'`, `fonte='nominatim/endereco'`, `obtido_em='2026-12-18'`; `locais_geo` local tem 73 linhas e 0 locais sem coordenada. |
| Tela e régua | `/local/MUN0000` mostra o endereço oficial e o CEP; o payload traz 73 pinos com `tipo=SEDE` e `focoPonto` em `-20.313999, -40.292297`; `tests/medicoes/sede.mjs` abre no zoom 11,25, desenha o brasão, acende no hover/clique e passa inteiro; a régua do brasão foi acertada do CSS antigo (18×18, raio 5) para o vigente (22×22, raio 7). |
| Prova | `php artisan test --compact`: **195 testes / 1.365 asserções** verdes; `db/testar-schema.sh` com `SEED_JSON`: 77 PASS e `CARGA OK`; `sede.mjs`: 16 verificações, "tudo medido, nada regrediu". |

## 19/12/2026 — Atalho "Telefones úteis" fora do fim do painel de Comarcas

| Item | Medição |
| --- | --- |
| Antes | Em 1440×950 (painel de 836 px): `.atalhos-mapa` em offsetTop 3.615 de uma rolagem de 3.736 px — 4,3 telas do painel, depois das 69 comarcas, invisível no primeiro quadro. Em 390×844: 3.659 de 3.780 px (painel 472 px). Só apareceria sem rolagem com lista curta (Perto de mim). |
| Depois | 0 `.atalhos-mapa` e 0 "Consultar →" no HTML servido; o painel termina com a última comarca e o "Voltar ao topo" (último filho `.voltar-topo`); rolagem de 3.676 px em 1440×950 (60 px menor) e 3.720 px em 390×844; `docSW` 1440 e 390, sem overflow horizontal. |
| Prova | `ComarcasTest` — "não repete o atalho de Úteis no fim do painel de Comarcas (19/12)"; suíte **192 testes / 1.354 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, `npm run build` OK. |

## 19/12/2026 — Aba Listas: as folhas A4 fora de `/uteis`

| Item | Medição |
| --- | --- |
| Rail | 4 itens no desktop (Comarcas, Sede, Úteis, Favoritos); Listas saiu na mesma rodada (19/12/2026) com as folhas globais e o painel, e a marcação de 5 itens é histórica. No celular o rail some e os destinos vão para a gaveta. |
| Painel (1440×900) | 424×788 px entre y 72 e 860; `scrollHeight` 786 = `clientHeight` 786 — as quatro folhas e o "Voltar ao topo" cabem sem rolagem. Quatro `.folha-item` de 378×71 px, ícone de 28×28; contagens 1.019 (Telefones), 47 (WhatsApp), 292 (E-mails) e 444 (Índice de ramais); `docSW` 1440 = `innerWidth`. |
| Painel (390×844) | Folha inferior de 390×473 px (56dvh); conteúdo de 601 px — rola 129 px e o 4º cartão (Índice de ramais) fica abaixo da dobra; cartões de 356×71 (alvo de toque: o cartão inteiro); `docSW` 390 = `innerWidth`, sem rolagem horizontal. |
| Página | `/listas` com título "Listas", seção "folhas para imprimir · 4" e um cartão por folha; sem botão de imprimir, sem favorito e sem "voltar" — é destino do rail, não folha. `/uteis` não tem mais `.folha-item`, `#folhas` nem o `@push('estilos')`; fecha na lista e no "Voltar ao topo". As quatro folhas voltam para `/listas`. |
| Mapa | O mapa de `/listas` segue o de `/uteis`: estado inteiro, 147 `path`s depois do carregamento, legenda "Contatos por comarca · 2 · 12 · 166 · sem comarca · 78 municípios · 9 sem comarca". |
| Prova | `ListasTest` — 3 casos; suíte **195 testes / 1.370 asserções** verdes; Pint `passed`; PHPStan 0; `npm run build` OK; gate `acessibilidade.mjs` — `ACESSIBILIDADE OK`, `/listas` com 0 violações axe em claro e escuro (27 regras aprovadas), 8 controles ≥ 44 px. |

## 19/12/2026 — moldura de papel única na ficha e em Úteis

| Item | Medição |
| --- | --- |
| Decisão | Direção A aprovada pelo dono (19/12/2026) na pergunta das duas linguagens: a ficha de `/local/{chave}` e a folha de `/uteis` passam a falar a língua de papel das folhas de `/listas`; papel branco, zero cor; a ficha continua em blocos e não vira tabela. |
| Moldura | `.ficha-topo` com `Ramal · Contatos do Judiciário do Espírito Santo` (Georgia 12 pt no wordmark, resto 8 pt em caixa alta) e data local `d/m/Y` à direita, fio 1,4 pt; olho mono 7,5 pt (`Ficha A4 · Unidade/Fórum/Sede`, `Folha A4 · Telefones úteis`); título Georgia 18 pt/400; contagem Georgia 20 pt no `dd`; bloco com fio 0,8 pt preto, 8,5 pt/600; valor mono 9 pt/600; linha pontilhada 0,4 pt `#bbb`; rodapé único à direita 7,5 pt `#444` com fio 0,4 pt. |
| `/uteis` | Peça `.ficha-impressao.ficha-uteis`: 8 blocos (um por serviço), 11 números em 2 colunas, fonte à direita quando existe (`Portal do Detran · desde 03/2026`); no print o painel sai (`.painel-uteis > .cabeca-uteis, .painel-uteis > section:not(.ficha-impressao)`) e a base vazia declara `.ficha-vazio`. |
| Ficha do local | Passou a esconder `.mapa-chip` — antes o chip "Grande Vitória" vazava no papel; `$meta` da Sede virou `sede` (o olho já é `Ficha A4 · Sede`), com **0** ocorrência de "estrutura central" no PDF da Sede; `aria-label` e "voltar" herdados ainda dizem "estrutura central". |
| PDF (A4, 594,96 × 841,92 pt) | `Page.printToPDF` (`printBackground=False`, `preferCSSPageSize=True`): MUN0000 **9** páginas (antes 9), UNI0667 **2** (2), FOR0001 **3** (3), `uteis` **1** (antes 1, pelo painel). Título de bloco em caixa alta foi testado e descartado: a Sede ia a **10** páginas (bloco "Mensageria" sozinho na última). |
| Texto/conteúdo | `pdftotext`: Sede abre com `Ramal · CONTATOS … 19/12/2026`, `FICHA A4 · SEDE`, 21 unidades / 286 contatos, `sede`; Desembargadores 30/38, `FICHA A4 · UNIDADE`; Fórum Cível 15/81, `FICHA A4 · FÓRUM`; Úteis `FOLHA A4 · TELEFONES ÚTEIS`, 11 números, 8 blocos, rodapé `Ramal · Contatos do Judiciário do Espírito Santo · Demonstração — dados fictícios · impresso em 19/12/2026 09:57`; 0 ocorrências de "Grande Vitória", "Voltar ao topo", "Copiar", "Buscar" ou "Ver no mapa". |
| Prova | `FichaImpressaoTest` (3 casos; olho novo, `.ficha-topo`, Sede sem "estrutura central"), `UteisTest` (10 casos; novo caso da folha impressa e vazio com `.ficha-vazio`); suíte **196 testes / 1.394 asserções** verdes; Pint `passed`; PHPStan 0 erros; `npm run build` OK. |

## 19/12/2026 — a Sede fala "sede" também nos rótulos

Fechada a pendência anotada na seção anterior: some a última ocorrência visível de "estrutura
central".

| Ponto | Antes | Depois |
| --- | --- | --- |
| Olho/painel do local (`ObterLocal::ROTULOS`) | `SEDE` → `estrutura central` | `SEDE` → `sede` (o `$meta` da Sede continua `sede`; `contatos da sede` casa por `rotulo === 'sede'`) |
| Voltar do contato ao dono Sede (`ObterContato`) | `rotuloVoltar: estrutura central` | `sede` — `Voltar para sede · Sede Administrativa` |
| Voltar da unidade da Sede (`local.blade.php`) | `para: estrutura central · Sede Administrativa` | `para: sede · Sede Administrativa` |
| Favorito da Sede (`ResolverFavoritos`) | `tipo: estrutura central` | `tipo: sede` (`contexto` segue `Espírito Santo`) |
| Dica do pino da Sede (`mapa.js`) | `Sede Administrativa · estrutura central` | `Sede Administrativa · sede` |
| `aria-label`/`descricao` do mapa em `/local` e `/contato` (Sede) | "a estrutura central", "A estrutura central não tem polígono…" | "a sede", "A sede não tem polígono…" |
| Testes | — | `LocalTest` (nome do caso, `Mapa do Espírito Santo com a sede`, `assertDontSee('estrutura central')`, `Voltar para sede · Sede Administrativa`), `ContatoTest` (`Voltar para sede · Sede Administrativa` + `assertDontSee`), `FavoritosTest` (novo caso `tipo: sede`, 8 casos), `tests/medicoes/sede.mjs` (dica `Administrativa\s*sede`) |
| Prova | — | suíte **197 testes / 1.399 asserções** verdes; Pint `passed`; PHPStan 0 erros; `npm run build` OK. Nenhuma ocorrência de "estrutura central" na página da Sede, no contato e na dica; sobra só em comentários internos. |

## 19/12/2026 — folhas de listagem: lugar à esquerda, contato à direita

Decisão do dono: em cada linha impressa o nome do lugar vem primeiro (à esquerda) e o
número/contato depois, alinhado à direita; quando a linha tiver só o contato, ele fica à esquerda.
Vale para as três folhas de contato — ficha do local e `/uteis` já têm o lugar como título do
bloco e ficaram intocadas.

| Ponto | Antes | Depois |
| --- | --- | --- |
| Colunas de `/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao` | `Telefone · Unidade · Setor · Comarca · local` (26/29/19/26%) | `Lugar` (unidade · setor; origem em 7,5 pt embaixo quando difere) · contato à direita (74/26%; e-mails 54/46% para caber endereço de até 53 caracteres) |
| Linha sem lugar | — | uma célula só (`colspan="2"`), contato à esquerda (`.so-contato`) — guarda: o `coalesce` de `ListarContatos` sempre dá uma unidade, então hoje não ocorre |
| Cabeçalho da tabela | `Telefone / Unidade / Setor / Comarca · local` | `Lugar / Telefone` (`.tabela th.th-valor` à direita; o `th.valor` sozinho perdia para `.tabela th` por especificidade) |
| `thead` (corrente) | `colspan="4"` | `colspan="2"`; segue repetindo em cada página (`display: table-header-group`) |
| Tela estreita (≤ 720 px) | prefixos `data-rotulo` em cada célula | sem prefixo em lugar e contato; contato volta a alinhar à esquerda |
| Índice de ramais | número à esquerda, ordem numérica | invertido na rodada seguinte (#152) — ver a seção "19/12/2026 (2)" abaixo |
| Ficha do local e `/uteis` | lugar no título do bloco | **sem mudança** |

Medido em `Page.printToPDF` (A4, `preferCSSPageSize`, sem background): telefones **55 → 47
páginas** (1.019 linhas), e-mails **14**, WhatsApp **3**, ramais **21** (na rodada seguinte). Prova em teste:
`ListagemContatosTest` novo caso "abre cada linha pelo lugar e fecha o contato à direita"
(`<th scope="col">Lugar</th>`, `<th scope="col" class="th-valor">Telefone</th>`, regex de
`cel-lugar … </td><td class="cel-valor">` com `Vitória · Fórum Cível` e com `Sede Administrativa`,
sem `cel-unidade`/`cel-setor` no HTML). Suíte **198 testes / 1.406 asserções**; Pint `passed`,
PHPStan 0.

## 19/12/2026 (2) — tudo na ordem do catálogo; o papel do contato vai para a linha do lugar

Pedido do dono: "Ordene tudo pela ordem do catálogo"; a descrição pendurada à direita sob o número
("Geral", "Sala ADM") incomodava. Duas mudanças na mesma rodada (#152):

| Ponto | Antes | Depois |
| --- | --- | --- |
| Ordem do Índice de ramais (`ListarRamais`) | `so_digitos(valor)` (numérica), mascarados no fim | ordem do catálogo — `l.ordem_num NULLS LAST, l.ordem_idx, ct.ordem_idx, ct.chave`, o mesmo `ORDER BY` de `ListarContatos`; o mascarado fica onde o catálogo o põe |
| Colunas de `/ramais/impressao` | `Ramal · Comarca · Unidade · Setor` (17/23/31/29%) | `Lugar` (74%) · `Ramal` (26%, à direita): unidade · setor, origem `comarca · local` embaixo (na Sede, "Sede Administrativa") |
| Descrição do contato nas três folhas de contato | 7,5 pt cinza embaixo do número, à direita | na linha do lugar, depois do setor: `.lugar-descricao` ("· Geral", "· Atendimento", "· Provisório"); repetida do setor → uma vez só (59 linhas do catálogo) |
| Coluna da direita | número + descrição | só o número (mono, alinhado à direita) |
| Textos | "ordem numérica"; nota "Enquanto o número não existe…" | sempre "ordem do catálogo"; a nota diz que os mascarados seguem a ordem do catálogo |

Medido em `Page.printToPDF` A4: telefones **47**, WhatsApp **3**, e-mails **14**, ramais **21**
páginas — nenhuma contagem mudou. `RamaisTest` reescreve os dois casos de ordem (ordem do catálogo;
mascarado na ordem do catálogo) e prende as duas colunas (`Lugar`/`th-valor`, `lugar-origem`,
regex `cel-lugar … cel-valor`); `ListagemContatosTest` prende o papel no lugar
(`<span class="lugar">1ª Vara Cível <span class="lugar-descricao">· Gabinete</span></span>`) e a
deduplicação do e-mail do cartório (`· Cartório` só no setor). Suíte **198 testes / 1.422
asserções**; Pint `passed`, PHPStan 0.

## 19/12/2026 (3) — acabamento das folhas (#153)

1. **"ordem do catálogo" no cabeçalho corrente** das três folhas de contato, como no Índice de
   ramais: `TELEFONES · ordem do catálogo · Todo o diretório · 1.019 telefones` (a linha do
   `tr.corrente` ganhou `· ordem do catálogo` depois do título; `ListagemContatosTest` prende).
2. **Número legível no celular:** no `@media screen and (max-width: 720px)` o `.valor` volta a
   **13 pt** (como o `.numero` de antes das duas colunas) nas folhas de contato e no Índice de
   ramais; o e-mail fica em **9,5 pt** (`.tabela-emails .valor`), porque 53 caracteres a 13 pt
   quebrariam em três linhas. A regra de papel não mudou: `Page.printToPDF` de telefones segue com
   **47 páginas**; captura de 390 px confirma o número maior sem estouro.
3. **Cartões de `/listas`** alinhados à leitura nova: "Os telefones do diretório, com o lugar à
   esquerda e o número à direita.", "Os números de WhatsApp, com o lugar à esquerda e o número à
   direita.", "Os e-mails de contato, com o lugar à esquerda e o endereço à direita." (o de ramais
   já dizia). Suíte **198 testes / 1.423 asserções**; Pint `passed`, PHPStan 0.

## 19/12/2026 (4) — Imprimir/Salvar PDF por canal no local; `/listas` sai

As medições de `/listas` e das folhas globais nesta página são históricas: em 19/12/2026 a aba,
as quatro folhas `*/impressao` e as rotas saíram do código, e o rail voltou a 4 destinos.

| Item | Medição |
| --- | --- |
| Controle dividido (1440×950) | `.imprimir-dividido` com botão de 31×30 px (`window.print()`, ficha inteira em um clique) e seta `summary` de 23×30 px; seta e botão alinhados na linha do título; seta abre `.menu-impressao` com "Todos os canais" e os canais do local. |
| Celular (390×844) | botão 44×44 px e seta 44×44 px (os dois alvos na régua de toque); com o painel `position: fixed` preso à seta, o menu abre acima quando a gaveta (56dvh) não tem espaço abaixo, com `maxHeight` e rolagem interna se não couber; itens com alvo ≥ 44 px; sem rolagem horizontal (`docSW = 390`). |
| Teclado e foco | clique fora e Esc fecham o `<details>`; com a aba em primeiro plano, o Esc devolve o foco ao `summary` (`.botao-ficha`). Sem JS o `<details>` ainda abre e fecha no teclado. |
| Papel (PDF A4) | `?imprimir=ramais` em `FOR0001`: **1 página** A4 (594,96 × 841,92 pt), fundo `(255,255,255)` conferido por pixel; olho com o canal, blocos vazios omitidos, `XXXX` preservado. `?imprimir=telefones` em `FOR0001`: **2 páginas** A4 na ficha filtrada (a antiga folha global tinha 3). |
| Provas | **190 testes / 1.397 asserções** verdes; Pint `passed`; PHPStan 0; `npm run build` OK; `FichaImpressaoTest` (10 casos), `RailAtivoTest` e `UteisTest` cobrem menu, canais, `?imprimir=`, rotas mortas e rail de 4 destinos. |

## 20/12/2026 (5) — cabeçalho e rodapé por página, folha curta por volume e tipo na contagem

| Item | Medição |
| --- | --- |
| Repetição por página | O partial `partials/folha-margens.blade.php` (em `@push('estilos')`) emite `@page` com `@top-left` (`Ramal · <local> [· canal]`), `@top-right` (`folha N de M`), `@bottom-left` (nota de demonstração) e `@bottom-right` (`impresso em d/m/Y H:i`); `@page :first` cala só o topo. Em PDF A4, tinta do topo a **5,8 mm** e do pé a **6,5 mm** (margem de 14 mm); rodapé em todas as folhas e `grep -c "FOLHA 1 "` = 0 na folha 1. O `<footer class="ficha-pe">` em fluxo e a sua regra saíram (a nota não duplica). |
| Páginas (antes = depois) | Sede **9**, Fórum Cível **3**, Unidade **2**, Úteis **1**, ramais da Sede **7**, telefones do Fórum **2** (`pdfinfo` nos seis PDFs de `Page.printToPDF`, A4 retrato, `printBackground: false`, `preferCSSPageSize: true`). |
| `string()` não serve | Teste isolado (`proto3.mjs`): `string-set`/`string(nome)` deixa o margin box vazio — 3 páginas, p1 "Titulo", p2 vazio. Por isso o texto dinâmico vai em `content:` literal num `<style>` da view, com escape de `\` e `"` (`$escaparCss`). |
| Folha curta | Gate novo (`<= 4` blocos **ou** `<= 8` blocos e `<= 14` linhas; `/uteis`: `$total <= 14 && count($grupos) <= 8`). `/uteis` (8 grupos/11 números) entra: uma coluna, título 10 pt, linha `1.4mm`, valor **11,5 pt**; continua em **1 página**, com **3,0%** de tinta (era 2,2% em duas colunas de 9 pt). |
| Tipo homogêneo | O `<em>` saiu do `.ficha-bloco-nome` e foi para `.ficha-bloco-conta` (`RAMAL · 7`), `nowrap`/`flex: none`. Linhas só-rótulo (`pdftotext -layout | grep -cE '^\s*(RAMAL|TELEFONE|WHATSAPP|E-MAIL)\s*$'`): Sede **63 → 0**, Fórum **11 → 0**. |
| `›` preso ao termo | `str_replace(' › ', " ›\u{00A0}", …)` no título do bloco; 0 linhas terminadas em `›` nos seis PDFs. |
| Meta da Sede | `.ficha-meta` só imprime se `$meta !== 'sede'`; o título já diz "Sede Administrativa". |
| Provas | **194 testes / 1.441 asserções** verdes; PHPStan 0; `npm run build` OK. `FichaImpressaoTest` ganhou os casos do `@page` e do tipo/`›`; `UteisTest` prova a folha curta e o cabeçalho/rodapé de página. |

## 22/12/2026 — folha da comarca também recortada por canal

Medido em PDF A4 em 22/12/2026 (Playwright `Page.printToPDF`, `printBackground: false`,
`preferCSSPageSize: true`, build local atualizado) na comarca de **Vitória** (`MUN0001`, 2 fóruns):

| Recorte | Páginas | Topo (fóruns · unidades · contatos do canal) | Grupo Fórum Cível |
|---|---|---|---|
| folha inteira | **5** | 2 · 26 · 166 | 15 unidades · 81 contatos |
| `?imprimir=telefones` | **3** | 2 · 20 · 100 | 12 unidades · 50 telefones |
| `?imprimir=emails` | **2** | 2 · 20 · 39 | 12 unidades · 14 e-mails |
| `?imprimir=whatsapp` | **1** | 2 · 17 · 23 | 9 unidades · 13 WhatsApp |
| `?imprimir=ramais` | **1** | 1 · 0 · 4 | 0 unidades · 4 ramais (só os ramais do fórum) |

- **Canal ausente:** Vila Velha (`MUN0002`, sem nenhum ramal) com `?imprimir=ramais` sai em **1
  página** com `FÓRUNS COM RAMAIS 0`, `UNIDADES COM RAMAIS 0`, `RAMAIS 0` e "Nenhum ramal nesta
  comarca."; a folha inteira dela continua **4 páginas** (2 · 18 · 91).
- **Contagens conferem com o banco:** Vitória tem 4 ramais, 39 e-mails, 100 telefones e 23
  WhatsApp, e 0/20/20/17 raízes (unidades) com ramal/e-mail/telefone/WhatsApp.
- **Cabeçalho e rodapé:** páginas 2+ levam `RAMAL · VITÓRIA · COMARCA · <CANAL>` e `FOLHA N DE M`;
  o rodapé com "Demonstração — dados fictícios" e "impresso em" aparece em todas as páginas.
  Zero vazamento de UI (`Voltar ao topo`, `Copiar`, `Buscar`, `Ver no mapa`, `Grande Vitória`,
  `Imprimir`), nenhuma linha termina em `›` e a primeira linha da coluna direita é sempre título de
  bloco nos PDFs medidos (sem órfãos).
-  O layout da folha não mudou desde o #160/#161; sem diff no código de impressão, os **204 testes /
  1.580 asserções** do #164 seguiam valendo naquela medição. Em 22/12/2026 a suíte passou por **209
  testes / 1.626 asserções** com os refinamentos #166–#168, fechou em **212 testes / 1.648
  asserções** com o X de limpar (#170) e as sugestões ao vivo (#171) e em 22/12/2026 está em **214
  testes / 1.655 asserções** com endereço, diversidade, realce e recentes (#173) e fechou em
  **216 testes / 1.865 asserções** com limpar recentes, sinônimos do balcão e ARIA do combobox (#174),
  sem tocar a folha A4; o menu só lista os canais existentes (Vitória oferece ramais; Vila Velha não).

## 22/12/2026 (2) — celular: legenda pelo ⓘ, folha cheia recolhe e a dica fica visível

Medido em Chromium 390×844 com toque real (`node tests/medicoes/celular.mjs http://127.0.0.1:8000`)
e no enquadramento (`node tests/medicoes/enquadramento.mjs`, que agora só exige a legenda fechada
no celular). Constantes: `COMARCA = 'MUN0001'`, folha `cheia`/`meia`, câmera `10,25`.

- **Botão ⓘ de 44 px** abaixo do zoom (`top:110px; right:12px`, alinhado ao canto direito em 378):
  nasce com a legenda fechada; abre o cartão sólido de **176×118** (4 itens), com **base 338 < folha
  371**; Escape fecha e devolve o foco ao botão; toque no mapa ou primeiro toque num pino também
  fecham. O cartão é opaco de propósito: translúcido deixava o chip "Grande Vitória" e os discos
  vazarem por trás do texto.
- **Pino a 20 px do pé do mapa, folha `meia`:** o primeiro toque abre a dica (base 329 ≤ 363) e o
  mapa desce só o excesso, no `panBy` de `manterDicaVisivel`.
- **Pino colado no topo:** o mapa desce e a dica fica inteira (topo 66 ≥ 64), sem entrar debaixo da
  topbar.
- **Pino colado na borda direita:** o mapa desliza para a esquerda até a dica terminar em 380 ≤ 382.
- **Folha `cheia`:** o primeiro toque recolhe para `meia` (evento `folha:definir`, consumido em
  `folha.js`) e a dica aparece (base 122 ≤ 363), sem roubar o gesto de abrir o pino.
- **Toque de verdade:** os cenários usam `page.touchscreen.tap`; com `page.mouse.click` o cursor
  ficava pairando e, depois do pan, outro pino passava debaixo dele e abria a própria dica.
- **Sem mudança na suíte PHP:** 231 testes / 1.925 asserções seguem valendo; Pint `passed`, PHPStan
  0 erros, `enquadramento.mjs` sem falhas nos dois viewports.

