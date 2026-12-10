# Malha municipal do Espírito Santo (UF 32)

`uf32-municipios.geojson` — os 78 municípios do ES em GeoJSON, usados pelo mapa da consulta
(fatia 2 da #75, `docs/medicao-do-mapa.md`).

| O que | Valor |
| :--- | :--- |
| Fonte | API de malhas do IBGE — `https://servicodados.ibge.gov.br/api/v3/malhas/estados/32?formato=application/vnd.geo+json&qualidade=intermediaria&intrarregiao=municipio` |
| Crédito | **Fonte: IBGE — malha municipal, UF 32** |
| Data de coleta | **10/12/2026** |
| Qualidade | `intermediaria` — a `minima` (43 KB) perde a forma dos municípios pequenos; a `maxima` (797 KB) não paga o peso na tela |
| Tamanho e hash | 153.934 bytes · SHA-256 `b65b4ce5d7c72504e99e363068c35206398ce5d380ec4d1e4065e17cd7669e19` |
| Geometria | 78 features · 78 códigos únicos, todos `32…` · 77 `Polygon` + 1 `MultiPolygon` |
| Propriedades | só `codarea` (código IBGE de 7 dígitos); o **nome** do município não vem do arquivo |

Os bytes são os que a API devolveu, sem reformatar: é o que deixa o SHA acima reconferir a
coleta. Para refazer a medição, basta repetir a URL da tabela e comparar o hash.

## Casamento com as comarcas

O app não guarda a lista de "sem comarca": ele cruza `codarea` com `comarcas.codigo_ibge` no
render (os 69 códigos vão para a página em `#malha-dados`). Medido no seed do v2 em 10/12/2026:
**69 municípios casam com comarca e 9 não têm comarca** — Brejetuba, Divino de São Lourenço,
Governador Lindenberg, Irupi, Ponto Belo, São Roque do Canaã, Sooretama, Vila Pavão e Vila
Valério. Base sem comarca com IBGE (a sintética do `migrate --seed` num clone sem o repo irmão)
dá 78 sem comarca, que é a verdade daquela base.

## Duas notas que evitam retrabalho

- **A malha inclui a ilha de Trindade** no polígono de Vitória, a ~1.100 km do continente. O
  arquivo versionado guarda a malha inteira; quem descarta a geometria fora da janela do
  litoral é o desenho do mapa (passo 2, `semIlhasLonge()` em `resources/js/mapa.js`), não a coleta.
- **Este arquivo é byte a byte o mesmo que o protótipo usa** (`IDEIAS PARA O V3/wireframe/
  data/es-municipios.geojson`, gitignored). A geometria do mapa novo é a que a régua visual já
  mediu — se um dia divergir, a diferença é de coleta, e o SHA acima é quem diz.
