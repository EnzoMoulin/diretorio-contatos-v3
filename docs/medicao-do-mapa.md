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
e inset entram como **obstáculo** — o recorte desliza até 12 px de folga, nunca cobre o sudoeste do
estado.

## A régua é executável

```bash
node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
COMARCA=MUN3205309 node tests/medicoes/enquadramento.mjs http://127.0.0.1:8000
```

Mede, por cenário (`home` 1440×900, `home-1408` 1408×768, `celular` 390×844, `comarca` com
`COMARCA=`): zoom, tamanho e as quatro margens do recorte, inset, legenda, cobertura do canto
sudoeste, contagem de polígonos, rolagem horizontal e `pageerror`. Sai `1` quando algo não bate.
As margens saem de `mapa.getBounds()` (o viewport), então pegam margem negativa e mapa fora da área
livre — não medem o contorno do estado; o que fecha a forma é o zoom mais as medidas do protótipo.

Rota que ainda não desenha mapa — a `/comarca/{chave}` até o passo 4 — falha com **"mapa ausente"**
e sai `1`, de propósito. Use `--tolerar-ausente` para rodar antes do mapa e só ver o relatório.

## Contrato que a aplicação precisa cumprir

Nada além disto, e nada disto é detalhe interno — é o que permite medir de fora:

| No / seletor | O que é |
| --- | --- |
| `window.__mapa` | a instância do Leaflet (`getZoom`, `getBounds`, `latLngToContainerPoint`) |
| `window.__malha` | `{ poligonos: 78, semComarca: 9 }` depois do `load` da malha |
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
4. Lista de comarcas na home e `/comarca/{chave}`; a régua passa a medir a comarca.
5. Pontos de densidade e hachura dos 9 sem comarca — o que fecha o estado 1 da #75.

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
| Prova | `node tests/medicoes/enquadramento.mjs` → **8,25** (1440×900), **7,75** (1408×768), **6,75** (390×844), inset 144×208, sem `pageerror`; `node tests/medicoes/malha.mjs` continua verde; Pest 70 testes / 662 asserções; acessibilidade OK |

Duas correções de moldura que o passo 2 obrigou, porque os números antigos não fechavam:

- **1408×768 não dá 8,25.** A área livre tem 656 px de altura e o estado a 8,25 mede 783: o protótipo
  mede **7,75** ali. A referência da régua estava copiada de §5 sem medir a janela baixa.
- **O inset não fica a 224 px do canto.** No protótipo ele está em `x 80`, `y 668` (16 px à direita do
  rail, 24 do pé). A régua só cobra o tamanho, mas o comentário e este documento diziam 224.

A lista de comarcas saiu da capa neste passo (volta no passo 4): a home agora é o mapa com o painel de
resumo. O teste `HierarquiaTest` passou a provar o mapa e o código IBGE no `#malha-dados` no lugar da
lista.
