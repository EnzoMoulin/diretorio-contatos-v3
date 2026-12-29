# v3 — Identidade visual e arquitetura de interface (Fase 1)

> **Status: DIREÇÃO ESCOLHIDA (11/11/2026), confirmada em 14/11/2026 — implementação
> executada no item 5 do `v3.0` (issue #75), na `main` desde 26/11/2026.**
> O Enzo confirmou a **Direção A — Mapa protagonista** como direção do v3, a ser
> implementada em **Laravel (Blade + TALL)**, e não em Python/JS. A medida final (tokens,
> geometria, componentes e mapa) mora na §5 do `docs/plano-v3.md`; este arquivo registra a decisão.
>
> O que se preserva é a **direção** (paleta slate + turquesa, tipografia, mapa
> como porta de entrada, painel flutuante, contato como unidade de leitura),
> não o código de `direcoes-visuais.html`: aquele arquivo é instrumento de
> decisão e **não pode** virar markup do v3 — promovê-lo reproduziria o porte
> que o v3 existe para consertar (o v2 herdou 42% das linhas do
> `ForumNavigationJS` do v1) e queimaria o critério de ≤10% de similaridade.
> Um protótipo descartável em `http.server` é permitido para ver a direção com
> dado real, desde que marcado como descartável e nunca promovido.

> Documento de decisão. Nada aqui é código ainda: é o que o v3 precisa
> satisfazer para ser **evolução** (mesmo produto, mesma modelagem, mesmo arco)
> **e independente** (implementação e interface próprias, nada copiado do órgão).

## Por que esta fase existe

O v2 herdou a interface do MVP: `public.js` tem 42% de linhas idênticas ao
`ForumNavigationJS` do v1 — porte de estrutura, não cópia literal, mas porte.
Por isso o v2 **não** pode ser chamado de independente.

O v3 só pode usar a palavra se a diferença for medível:

- similaridade de linhas contra `public.js` (v2) e `ForumNavigationJS` (v1) **≤ 10%**;
- zero classes `fc-*` reaproveitadas;
- modelo de navegação diferente (não é só recolorir a cascata atual);
- fluxo de telas redesenhado, não herdado.

## Sugestões registradas (boas ideias para aplicar)

1. **Paleta própria** — sair do azul institucional (#2563eb / #1d4ed8) e do
   navy da sidebar. O azul é a cor do órgão; reaproveitá-la mantém a semelhança
   visual mesmo com código novo.
2. **Tipografia** — trocar a pilha atual por uma dupla com personalidade:
   uma grotesk para texto e uma mono para dados (telefone, ramal, e-mail,
   contadores). Números tabulares ajudam a ler tabela de contatos.
3. **Modelo de navegação diferente** — duas alternativas fortes:
   - **mapa em tela cheia com painel flutuante** sobreposto, em vez de duas
     colunas mapa + painel;
   - **lista com filtros no topo** (chips) em vez de cascata de selects
     Comarca → Fórum → Unidade → Setor.
4. **Contato como unidade de leitura**, não o nível hierárquico: a pessoa que
   usa o diretório quer o telefone, não a árvore. A hierarquia vira filtro,
   não caminho obrigatório.

## Direções visuais propostas

### Direção A — Mapa protagonista
- **Ideia:** o mapa é o app. Painel de vidro flutuante por cima, busca no topo.
- **Paleta:** slate profundo (`#0B1220`, `#111C2E`) + accent turquesa (`#2DD4BF`).
- **Tipografia:** grotesk geométrica + mono para valores.
- **Navegação:** clique no município → painel troca de conteúdo no lugar
  (sem trocar de tela); breadcrumb em pílula flutuante; busca global sempre visível.
- **Prós:** visualmente distante do v1/v2; mapa ganha o destaque que merece.
- **Contras:** no celular, painel flutuante exige cuidado (vira bottom sheet).

### Direção B — Command-first (busca e teclado)
- **Ideia:** quem usa quer achar rápido; a tela é uma lista filtrável.
- **Paleta:** branco quente (`#FAFAF8`) + tinta (`#18181B`) + accent violeta (`#7C3AED`).
- **Tipografia:** Inter/similar com tracking apertado + mono nos números.
- **Navegação:** chips de filtro no topo (Comarca, Fórum, Unidade, Tipo),
  lista vertical com contadores tabulares, atalho `⌘K` para busca global;
  mapa vira cartão secundário, menor, à direita.
- **Prós:** o mais distante do original em fluxo; escala bem para 1.800 contatos;
  ótimo para leitor de tela e teclado (público do Enzo).
- **Contras:** perde o impacto visual do mapa como porta de entrada.

### Direção C — Editorial / catálogo
- **Ideia:** o diretório lido como um índice impresso, com hierarquia tipográfica forte.
- **Paleta:** papel (`#F7F4EF`) + tinta (`#141210`) + accent terracota (`#B4532A`).
- **Tipografia:** display serifada nos títulos + sans neutra no corpo + mono nos dados.
- **Navegação:** lista de comarcas numerada (01, 02, 03…), réguas finas,
  detalhe em página própria; mapa como ilustração lateral.
- **Prós:** elegante e memorável; nada parecido com o v1/v2.
- **Contras:** menos "sistema", mais "publicação"; busca precisa de destaque extra.

## O que continua igual (de propósito)
- Modelagem: comarca > fórum > unidade > setor > contato.
- Regras: escopo por nível, pedido com aprovação, histórico, backup.
- Dados fictícios, sem nome, marca ou domínio do órgão.

## Revisão de 14/11/2026 — direção encerrada

O Enzo confirmou em 14/11/2026 que a v3 fica na direção A; B e C não voltam a ser comparadas.
O que segue são correções **dentro** de A: as duas primeiras são medidas, as duas seguintes são
propostas, e a última não é gratuita (depende de decisão em aberto no ADR-008).

### Paleta: um token reprova em AA

Contraste WCAG 2.1 recalculado em 14/11/2026 para texto pequeno (mínimo 4,5:1):

| cor | papel | sobre `#0B1220` | sobre `#111C2E` | AA |
| :-- | :-- | --: | --: | :-- |
| `#2DD4BF` | accent turquesa | 10,06 | 9,18 | passa |
| `#5EEAD4` | turquesa claro | 12,66 | 11,55 | passa |
| `#EAFBFF` | texto | 17,60 | 16,06 | passa |
| `#5D7A8F` | rótulo pequeno do mockup | 4,14 | 3,78 | **reprova** |
| `#8CA3B6` | rótulo proposto | 7,16 | 6,53 | passa |

O mais discreto que ainda passa nos dois fundos é `#748692` (4,96 / 4,53), mas fica no limite;
`#8CA3B6` é o candidato, com margem e sem competir com o texto principal. Accent e texto não
mudam: a paleta escura se sustenta, o defeito é só o token de rótulo.

**Ícone da aba (16/12/2026).** A marca da topbar (R + ponto) em `#0B1220` sobre bloco `#2DD4BF`
arredondado — o mesmo par accent/texto da tabela, 10,06:1 — em SVG, com ICO de 16/32/48 e PNG de
180 px para a tela inicial do iOS (`apps/web/public/`). O bloco não é decoração: o SVG é carregado
como imagem e não herda `currentColor`, e a tinta fixa do símbolo sumiria em aba escura ou clara
se dependesse do fundo que o browser escolhe.

### Dupla tipográfica

Space Grotesk (Florian Karsten, OFL 1.1) em títulos e UI grande + JetBrains Mono (JetBrains, OFL 1.1)
em números, ramais, contadores e rótulos pequenos, as duas auto-hospedadas por Fontsource — o
briefing da interface proíbe Google Fonts. Space Grotesk tem figuras tabulares; em 11–12 px caixa-alta
com tracking ela fica ruidosa, e é por isso que o rótulo pequeno fica na mono.

### Entrada do painel (`/admin/login`) — 26/12/2026

O login do Filament veste a mesma identidade em duas colunas: à esquerda a marca sobre `#0B1220`
(símbolo R com o ponto do ramal em `#2DD4BF`, chamada "O contato certo, na comarca certa.") e, no
pé, a malha municipal do ES em SVG (`apps/web/public/malha-es.svg`, gerado de
`resources/malha/uf32-municipios.geojson` só com anéis externos de área ≥ 20 — tira as ilhas
distantes de Vitória como o `semIlhasLonge()` do mapa); à direita o cartão de 424 px, a mesma
largura do painel da consulta, com os tokens do `app.css`: no escuro `#EAFBFF`/`#8CA3B6` sobre
`#111C2E` (16,06 / 6,53), acento `#2DD4BF` com texto `#0B1220` (10,06), erro `#FF8A80` (7,48) e
borda de controle `#55708A` (3,31 ≥ 3:1 de UI); no claro `#101A24`/`#455B70` sobre `#FFFFFF`
(17,57 / 7,04), acento `#0B6B62` com branco (6,38), erro `#B3261E` (6,54) e borda `#5E7690` (4,70).
O alternador grava o mesmo `ramal:tema` do site (o tema viaja entre a consulta e o painel) e a
página respeita `prefers-reduced-motion`. No celular a marca vira faixa no topo (símbolo, nome e
selo), o cartão ocupa a largura e o rodapé centraliza — zero overflow em 390×844. Acessibilidade:
`<h1>` "Entrar no painel", rótulos associados, `aria-invalid`/`aria-describedby` nos campos, erro de
credenciais em `role="alert"` no topo do formulário (sem pintar de vermelho um campo só),
mostrar/ocultar senha com `aria-pressed`, link "pular para o formulário", foco visível de 2 px e
alvos ≥ 44 px. No painel inteiro as fontes do site chegam pelo tema Vite do Filament (`theme.css`
aponta as variáveis do Filament para Space Grotesk e JetBrains Mono; `admin.js` carrega os cortes do
Fontsource) — por isso o login combina com a tela que abre depois dele.

### Miolo do painel (`/admin`) — 27/12/2026

O login já era a consulta; o miolo continuava na escala cinza neutra e no teal do Filament. O tema
Vite do painel (`apps/web/resources/css/filament/admin/theme.css`) passou a vestir a Direção A **por
tokens, sem tocar em PHP e sem mudar a estrutura do Filament** — tabelas, filtros, formulários,
relação e validação continuam como estão, porque o backoffice precisa deles; o que muda é a casca.
O escuro é o padrão do produto mesmo com `prefers-color-scheme: light`: o `AdminPanelProvider` fixa
`defaultThemeMode(ThemeMode::Dark)` (28/12/2026; antes o `html.fi` do tema forçava o mesmo valor no CSS)
e o seletor do painel tem só **dois estados** — uma view própria do `theme-switcher` (`resources/views/vendor/filament-panels/components/theme-switcher/index.blade.php`)
tira o botão "sistema", que num SO em modo claro repetia o claro. O claro só entra pela escolha gravada
em `ramal:tema` — a mesma chave da consulta. O `admin.js` copia `ramal:tema` para
`filament:theme:mode` antes de o Alpine iniciar e grava de volta em `ramal:tema` quando o seletor do
painel muda; a preferência viaja nos dois sentidos.

Os nomes `--ramal-*` espelham o `app.css` (escuro `#0B1220`/`#111C2E`/`#1E2D44`/`#EAFBFF`/`#8CA3B6`/
`#2DD4BF`; claro `#EDF1F5`/`#FFFFFF`/`#101A24`/`#455B70`/`#0B6B62`/`#C9D5E1`, campo
`#0B1220`/`#F7F9FB`, controle `#55708A`/`#5E7690`) e são ligados às escalas `--gray-*` e
`--primary-*` do Filament, o que cobre cards, tabelas, campos, badges, anéis de foco e botões de uma
vez. Padrões da consulta que viraram classe do tema: topbar de 56 px com fio de borda, sidebar com fio
à direita, item ativo em chip, marca R em CSS (`mask` com `currentColor`), cartões e
tabelas de 16 px com anel de borda, título com tracking negativo, badges em pílula, campos de
10 px com fundo do tema e borda de controle, botões neutros com a mesma borda e foco em acento, e o
primário com o par de acento da consulta (texto escuro sobre teal no escuro; branco sobre teal fundo
no claro). No claro, os cinzas do Filament foram escurecidos (`--gray-400 #5C7287`, `--gray-500
#4C6378`) para auxiliar e placeholder ficarem acima de 4,5:1 sobre o cartão e sobre o campo.

Contraste WCAG 2.1 medido: escuro texto/fundo 17,6 · texto/superfície 16,06 · muted/superfície 6,53 ·
acento/superfície 9,18 · texto de botão `#0B1220` sobre `#2DD4BF` 10,06 · borda de controle sobre
superfície 3,31; claro texto/superfície 17,57 · muted/superfície 7,04 · acento com branco 6,38 ·
borda de controle sobre branco 4,70 · `--gray-400` sobre branco 4,99 e sobre o campo 4,72.
Conferido no Chromium local em 1360×850 nos dois temas (login, `/admin`, `/admin/usuarios` e
formulário de Úteis), com sincronia de tema medida nos dois sentidos (sistema claro sem storage abre
o painel no escuro; seletor do painel → consulta; botão da consulta → painel) e zero overflow em
390×844 nas três telas do painel.

### Proposta 1 — disco de densidade por comarca

O polígono chapado não informa nada. As quatro comarcas de maior volume (Vitória 166, Cariacica 137,
Vila Velha 92, Serra 59 — 454 dos 1.807 contatos, 25%) ficam todas na Grande Vitória, num canto do
mapa em que os polígonos são pequenos e vizinhos: é onde o clique erra e onde o alvo de toque de
44 px não cabe. Manter o polígono como silhueta e enquadramento, e desenhar no centroide um disco de
área proporcional à contagem, que passa a ser o alvo de clique e de toque. Custo: alguns círculos no
Leaflet, sem dependência nova — e o mapa passa a dizer densidade, que é o que só ele tem para dizer.

### Proposta 2 — celular antes do desktop

O uso real é balcão e telefone. A folha inferior de três alturas já está especificada em
`v3-interface.md`; desenhá-la primeiro e o mapa grande depois inverte a ordem do mockup e protege o
que de fato vai ser usado. No desktop o mapa é vitrine; no celular ele precisa ser faixa de visão
geral, e é o disco da proposta 1 que segura o alvo de toque.

### Proposta 3 — selo de vigência (decidido em 15/11/2026)

A identidade de A hoje é "mapa escuro + turquesa", que é um gênero visual de dashboard. O dado que
este projeto tem e os outros não é `fonte` + `vigente_desde`: 43 contatos do ofício de março/2024 ·
286 do volume da Sede (08/2026) · 1.478 da base, sem data declarada. Um selo em mono
(`provisório · ofício de março/2024 · desde 01/03/2024`; `base · sem data declarada`) tornaria memorável o
que já está modelado e transformaria "não inventar data" em estrutura de tela, não em nota de rodapé.

**Decidido em 15/11/2026** (§11 do plano): procedência entra no `v3.0` — selo no contato e fila de
conferência. O que falta não é decisão, é o export do seed (D-3): o `seed_mascarado.json` não tem
`fonte`/`vigente_desde`. O selo entra no item 5 (issue #75) quando o dado existir; o DDL já tem as
colunas.

## Aceite da Fase 1 — fechado em 10/12/2026

- [x] Direção escolhida: **A — Mapa protagonista** (11/11/2026), implementação em Laravel.
- [x] Direção confirmada: **A**, sem reabrir B e C (14/11/2026).
- [x] Paleta final com contrastes AA medidos. — medidos em 14/11/2026 e fechados na §5.2 do plano:
      o token de rótulo é `#8CA3B6` (7,16 no fundo · 6,53 no painel); `#5D7A8F` ficou fora (3,78).
- [x] Dupla tipográfica definida. — Space Grotesk + JetBrains Mono, OFL 1.1, auto-hospedadas por
      Fontsource; nenhuma fonte de CDN (Anexo C do plano).
- [x] Wireframe das 4 telas. — o protótipo cobre as quatro e mais 11 estados, congelado em
      23/11/2026 (`IDEIAS PARA O V3/wireframe`, 15 telas, PDF de 16 páginas).
- [x] Checklist de "o que não pode ser copiado". — Anexo C (revisão de 27/11/2026): referência de
      medida/estrutura × descartado; nenhum arquivo do protótipo é promovido ao `apps/web`.

A implementação da direção é o item 5 do `v3.0` (issue #75); este aceite fecha a fase de decisão,
não a de código.
