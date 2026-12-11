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
| Inset "Grande Vitória" | **144 × 208 px**, 16 px à direita do rail e 24 do pé (caixa em `x 80`, `y 668` em 1440×900), só com **zoom < 9,5** e viewport **≥ 1280** | protótipo e v3, `enquadramento.mjs` |
| Malha municipal | **78 polígonos**, **9 sem comarca** (hachura) | IBGE, UF 32 |
| Município pequeno | extensão < 0,6° ganha `pad(0.14)` | protótipo |

Duas regras que a régua cobra e que não são de gosto: o zoom é o maior múltiplo de **0,25** que cabe,
aplicado **sem animação** no primeiro quadro (animar deixava o mapa em 7 e saltava depois); e legenda
e inset entram como **obstáculo** — o recorte desliza para o lado oposto, com 12 px de folga, e nunca
fica sob eles.

## A régua é executável

```bash
node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
COMARCA=MUN3205309 node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
```

Mede, por cenário (`home` 1440×900, `home-1408` 1408×768, `celular` 390×844, `comarca` com
`COMARCA=`): zoom, retângulo desenhado do estado e as quatro margens dentro do retângulo livre, inset,
legenda, cobertura por legenda/inset, contagem de polígonos, rolagem horizontal e `pageerror`. Sai `1`
quando algo não bate.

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
| Inset | mini-mapa da Grande Vitória (7 municípios, 144 × 208) criado só quando fica visível; `role="img"` com nome e o SVG interno `aria-hidden` |
| Trindade | o IBGE põe Trindade e Martim Vaz (lng ≈ -29,3) no MultiPolygon de Vitória; o desenho corta a geometria fora da janela do litoral (21,7 S / 17,4 N · 42,4 O / 39,2 L, a mesma do protótipo) e o **arquivo versionado continua íntegro** — sem esse corte o “estado” mede 12° de largura e o enquadramento cai para 6,5 |
| Prova | `node tests/medicoes/enquadramento.mjs` → **8,25** (1440×900), **7,75** (1408×768), **6,75** (390×844), inset 144×208, sem `pageerror`; `node tests/medicoes/malha.mjs` continua verde; Pest verde (70 testes na ocasião); acessibilidade OK |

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
| Painel da comarca | `ObterComarca` + `comarca.blade.php`: cabeçalho (olho, nome, código IBGE), bloco de três números com **61,5 px** em 1440×900 e um cartão por fórum com endereço e "15 unidades · 81 contatos". A soma dos cartões fecha com o topo (Vitória: 15 + 11 = 26 unidades, 81 + 85 = 166 contatos). O cartão ainda não é link: `/local/{chave}` é o próximo passo do plano |
| Estrutura central | `MUN0000` é **local**, não comarca: a mesma view abre sem polígono ("sem polígono no mapa · contatos da administração central"), troca "fóruns" por "—" e lista as unidades, com a linha "Sem unidade" quando há contato solto no local (Sede: 5 de 286) |
| Foco do mapa | `<x-mapa :foco>` entrega `#malha-dados` com o código IBGE a enquadrar; `mapa.js` enquadra o município da comarca aberta — **zoom 12,5** em 1440×900 —, destaca (accent, `fillOpacity` 0,46) e **recua o resto da malha** (0,12 contra 0,3 de preenchimento), porque o contorno de 1,6 px sozinho não separava a comarca do estado |
| Rota | `GET /comarca/{chave}` serve comarca e estrutura central; chave inexistente, arquivada ou de outro tipo (`FOR0001`) responde **404** — o que não está no banco não vira página vazia |
| Acessibilidade | `PAGINAS` do harness ganhou a comarca e a sede. A chave da comarca **não é fixa**: o script abre a `/` e mede a rota do primeiro link de comarca da lista — no CI o seed é o sintético e as chaves saem da factory, então `MUN0001` responde 404 e uma chave fixa derrubava o job. O painel da comarca recebe `tabindex="0"` + anel de foco próprio, porque rola sem controle focável dentro |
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
