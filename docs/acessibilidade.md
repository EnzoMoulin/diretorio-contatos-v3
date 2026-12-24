# Acessibilidade — gate WCAG 2.1 AA

Registro de 25/11/2026. Fecha a ideia **12** do `backlog-ideias.md` e a issue **#9**:
acessibilidade deixa de ser relatório e vira régua executável no CI. A régua nasceu no v2
(`tests/fumaca/acessibilidade.mjs`); aqui ela é menor, mas é **gate**: qualquer violação
sai com código 1 e o PR não mergeia.

*Atualizado em 22/12/2026: o axe mede o tema claro de verdade (grava `ramal:tema=light` e
recarrega) e os 13 pares de tokens de cor entram no gate para cobrir o que o `color-contrast`
do axe deixa em `incompletos` nas telas com mapa. Atualizado em 23/12/2026: entram `/balcao` e
`/balcao?q=atendimento` (13 telas × 2 temas) e `PW_BROWSER=webkit|firefox` roda a mesma régua no
motor do Safari/iOS ou do Firefox; o WebKit 27.2 passou em 23/12/2026.*

## O que o gate mede

| Verificação | Como | Onde |
| :--- | :--- | :--- |
| Regras A/AA do axe-core | `@axe-core/playwright` com as tags `wcag2a`, `wcag2aa`, `wcag21a`, `wcag21aa` | as 13 telas de `PAGINAS` — capa, comarca, Sede, local (Sede e fórum), ficha do contato, busca (vazia e com resultado), **modo balcão (vazio e com resultado)**, favoritos, úteis e município sem comarca |
| Contraste AA | regra `color-contrast` do axe nos dois temas + **13 pares de tokens** lidos do CSS computado (texto ≥ 4,5:1; bordas e malha ≥ 3:1) | idem |
| Nome acessível | regras do axe (`link-name`, `button-name`, `label`, `aria-*`) e `label-content-name-mismatch` | idem |
| Foco por teclado | Tab de verdade (até 80 paradas), comparando o estilo do elemento **e do pai** com o repouso — pega `:focus-within` | idem |
| Alvo de toque ≥ 44 px | viewport de 390 × 844; links no meio de texto (dentro de `p`, `li`, `td`) ficam de fora, porque são texto, não botão | idem |
| Mapa com alternativa textual | `role="img"` + nome acessível, ou `aria-describedby`/texto equivalente | capa, comarca e local |

O axe roda com **dois temas de verdade** — não duas preferências de cor. O harness grava
`ramal:tema=light` no `localStorage`, recarrega, confere `data-theme` no `<html>` e repete para o
escuro. `emulateMedia({ colorScheme })` sozinho não muda o tema: a v3 ignora a preferência do sistema
de propósito, o escuro é o padrão. O JSON traz `tema_aplicado` por página e tema. O loop termina no
escuro, que é o estado de foco e toque medido em seguida. As regras de *best practice* ficam fora de
propósito: o gate é AA, não um placar de estilo.

## O que ele já corrigiu

A primeira execução reprovou quatro coisas reais, todas corrigidas antes do gate fechar:

- **contraste do dourado**: `#b98a3c` sobre `#f6f3ec` dava **2,8:1** (mínimo 4,5:1 para
  texto normal). O texto pequeno passou a usar `--dourado-escuro: #7d5a22` (**5,64:1**); o
  dourado claro ficou só em filete decorativo;
- **nome acessível do link da marca**: `aria-label="Ramal — voltar à capa"` não continha o
  texto visível ("Ramal Diretório de contatos"). O `aria-label` saiu e a dica "voltar à
  capa" virou texto `sr-apenas` dentro do próprio link;
- **`aria-label` proibido no "—" de setor vazio**: virou `aria-hidden` + "sem setor" em
  `sr-apenas`, que é o que o leitor de tela precisa ouvir;
- **alvo de toque do botão Imprimir**: 40 px de altura → **44 px** (régua de 44 px da casa; a
  WCAG 2.1 AA não fixa 44 px).

## Como rodar

Com a v3 no ar (o servidor do README, porta 8000):

```bash
cd tests/acessibilidade
npm ci
node acessibilidade.mjs http://127.0.0.1:8000 relatorio
```

O segundo argumento é a pasta do relatório (padrão `relatorio/`). `PW_HEADED=1` mostra a
janela. `PW_BROWSER=webkit` (ou `firefox`) mede no mesmo motor do Safari/iOS (ou do Firefox);
o padrão do CI continua Chromium. O JSON traz, por página e por tema (`light`/`dark`),
`tema_aplicado`, as violações com seletor e resumo, as paradas de Tab e os alvos pequenos; no topo,
`motor` e `contraste_tokens` com os 13 pares medidos em cada tema.

`npm ci` e `npx playwright install chromium` são os únicos pré-requisitos; o resto é Node 22. Para
`PW_BROWSER=webkit`, instale também `npx playwright install webkit` e as bibliotecas de sistema que
o Playwright pedir (no Ubuntu 24.04: `libgstreamer-plugins-bad1.0-0`, `libavif16`, `libgav1-1` e
`libyuv0`).

## Medição de 22/12/2026 — tema claro e contraste

`node acessibilidade.mjs http://127.0.0.1:8000 relatorio` → **ACESSIBILIDADE OK** em **11 telas × 2
temas**: 0 violações A/AA no claro e no escuro, `tema_aplicado` `light` nas 11 leituras de tema claro
e `dark` nas 11 de tema escuro, e os 13 pares de tokens aprovados nos dois temas. No claro: texto sobre
fundo **15,48:1**, texto suave sobre fundo **6,20:1**, acento sobre fundo **5,62:1**, texto sobre o
acento **6,38:1**, borda de controle sobre superfície **4,70:1** e contorno da malha sobre fundo
**3,94:1**. Nenhuma correção de contraste foi necessária; a falha era de medição — o loop anterior
usava `emulateMedia` e media a paleta escura duas vezes. A suíte Pest não mudou: **216 testes / 1.865
asserções**.

## Medição de 23/12/2026 — modo balcão e WebKit

`node acessibilidade.mjs http://127.0.0.1:8000 relatorio` (Chromium) e `PW_BROWSER=webkit node
acessibilidade.mjs http://127.0.0.1:8000 relatorio` (WebKit 27.2) → **ACESSIBILIDADE OK** em **13
telas × 2 temas** nos dois motores: 0 violações A/AA, 13/13 pares de tokens nos dois temas e 0
alvos abaixo de 44 px. A entrada do modo balcão revelou e fechou duas falhas reais de contraste:
`.busca-pagina-morta` perdia contraste com `opacity: 0.55` (2,38:1 no claro e 2,98:1 no escuro) e
`.balcao-meta > mark` ficava em 4,02:1 no escuro; a primeira saiu da opacidade e a segunda usa o
tom cheio de texto (`--text`). A suíte Pest foi a **239 testes / 1.987 asserções** com o `BalcaoTest`
(hoje **248 / 2.017** com o painel `/admin`, 24/12/2026).

## No CI

Job `Acessibilidade (WCAG 2.1 AA)` no `laravel.yml`, em todo push para `main` e todo PR:

1. sobe Postgres 16, migrate + seed (o mesmo caminho do README);
2. sobe `php artisan serve` em `127.0.0.1:8000` e espera `/up`;
3. instala o harness e o Chromium;
4. roda `node acessibilidade.mjs`;
5. anexa `relatorio/` como artefato **mesmo em falha**, com retenção de 14 dias.

O job é **required status check** do ruleset `protege-default`: sem ele verde, o botão de
merge não aparece. A violação plantada de propósito (um `aria-label` que não contém o texto
visível) reprova com `label-content-name-mismatch` nos dois temas — foi assim que a régua
foi provada antes de entrar no ruleset.

## Limites

- O axe cobre parte dos critérios (a estimativa usual é 30–40%); o gate não substitui
  revisão manual nem teste com leitor de tela. Ele impede regressão barata, que é o que
  mais acontece.
- O `color-contrast` do axe fica em "incompletos" nas telas com mapa (elemento sobreposto ou com
  imagem); por isso o gate mede também os 13 pares de tokens nos dois temas. Os pares cobrem a paleta
  declarada, não cada pixel do Leaflet; texto novo sobre o mapa continua exigindo revisão manual.
- A regra de alternativa textual do mapa vale desde a fatia 2: capa, comarca e página do local
  têm mapa e precisam de `role="img"` + nome acessível ou de texto equivalente.
- O gate mede as telas públicas de `PAGINAS` — capa, comarca, Sede, local (Sede e fórum), ficha do
  contato, busca (vazia e com resultado), favoritos, úteis e município sem comarca. As telas de
  Telefones/WhatsApp/E-mails e de Ramais saíram do rail em 18/12/2026, e as folhas globais saíram em
  19/12/2026 (a ficha A4 é impressa pela própria página do local e não passa pelo axe). Tela nova
  entra em `PAGINAS`, no topo do `acessibilidade.mjs`, e no mesmo commit que a cria. A ficha do
  contato não tem chave fixa: o endereço sai do primeiro `a.linha-contato-alvo` de uma página do
  local (a Sede ou o fórum descoberto, o que tiver contato no seed), como a comarca e o local saem
  dos links da capa e da comarca.
