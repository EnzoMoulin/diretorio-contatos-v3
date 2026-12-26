# Auditoria: v3 × protótipo (wireframe)

O protótipo em `IDEIAS PARA O V3/wireframe` é **régua, não código** — congelado em
24/11/2026 (`~/Emprego/Backups/MANIFESTO-congelamento-wireframe-v3-2026-11-23.md`). O v3
existe para consertar o que o protótipo não sustentava (dados, API, acessibilidade medida,
build). Esta auditoria responde a duas perguntas com prova, não com impressão:

1. **Paridade** — o que o protótipo tem e o v3 não tem.
2. **Qual está melhor** — e em que critério, porque "melhor" só vale com critério.

Data: 13/12/2026; comparação visual refeita em 23/12/2026. Régua usada: o v3 rodando em
`127.0.0.1:8000` e o protótipo em `127.0.0.1:8011` (`cd public && php -S 127.0.0.1:8011
../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` dentro do wireframe,
depois de `composer install` — ver §6).

## 1. Como medir (os números deste documento saem daqui)

```sh
# rotas de cada um
grep -c "Route::" "IDEIAS PARA O V3/wireframe/routes/web.php"   # 13
grep -c "Route::" apps/web/routes/web.php                        # 16

# telas de cada um
find "IDEIAS PARA O V3/wireframe/resources/views" -name '*.blade.php' | wc -l   # 18
find apps/web/resources/views -name '*.blade.php' | wc -l                       # 17

# contagem de dados (o protótipo não tem banco: lê `data/seed.json`)
psql -c "select (select count(*) from comarcas), (select count(*) from locais), (select count(*) from contatos)"
# 69 | 73 | 1802
```

Contagem de views engana: o protótipo tem `painel/inicio.blade.php` e o v3 tem
`inicio.blade.php`; o protótipo ainda carrega o `welcome.blade.php` do esqueleto do Laravel
(não é tela). A comparação que vale é **por rota e por marcador**, abaixo.

## 2. O que o protótipo tem e o v3 não tem

Cinco rotas. Quatro são a **Gestão** (`GET /entrar`, `POST /entrar`, `GET /reconfirmar`,
`POST /sair`) e uma é o **GeoJSON servido por rota** (`GET /geo/es-municipios.geojson`).

| Item | Balde | Situação |
| --- | --- | --- |
| Gestão: login, reconfirmar, sair | **Resolvido (25/12/2026)** | O item 6 do plano é Filament e entrou pelo `/admin` com login do `Usuario` e os Resources de Comarcas, Locais, Nós, Contatos, Úteis e Usuários e as páginas Conferência, Histórico e Pedidos (ADR-011); o v3 tirou o item "Gestão · em breve" do rail em 16/12/2026 e a Gestão real é o `/admin` do Filament. O protótipo tem um `POST /entrar` **sem validação** — não é referência de qualidade, é referência de fluxo |
| `GET /geo/es-municipios.geojson` | **Mecanismo trocado** | O demo servia a malha por rota porque não tinha pipeline de assets. O v3 publica pelo Vite (`resources/assets/uf32-municipios.geojson`, no build) — a rota não precisa existir |

Nada mais. As telas do protótipo — capa, busca, comarca, local, contato, favoritos,
município sem comarca, úteis e a gaveta — estão todas no v3, com o mesmo propósito.

## 3. O que o v3 tem e o protótipo não tem

Uma rota: `/favoritos/dados` (JSON dos favoritos para o JS, sem recarregar a página). O canal de um
local sai pelo botão **Imprimir/Salvar PDF** de `/local/{chave}` (`?imprimir=todos|telefones|`
`whatsapp|emails|ramais`), que recorta a mesma ficha A4 em blocos; a folha A4 da comarca
(2+ fóruns) ganhou o mesmo controle e menu em 22/12/2026. As telas `/ramais`, `/telefones`,
`/whatsapp` e `/emails` existiram até 18/12/2026 e as folhas globais `*/impressao` e `/listas` até
19/12/2026 (ver notas abaixo). Além disso, comportamento:

| Área | No v3 | No protótipo |
| --- | --- | --- |
| Fonte de dados | PostgreSQL com 69 comarcas, 73 locais, 1.802 contatos; seed mascarado versionado | `data/seed.json` lido em memória |
| API | `routes/api.php` com contagem por comarca | não existe |
| Busca | global com sinônimos e `unaccent`, servidor | substring em PHP sobre o array |
| Listagens por canal | recorte da ficha A4 de `/local/{chave}` e da folha de `/comarca/{chave}` via `?imprimir=<canal>` (as telas saíram do rail em 18/12/2026 e as folhas globais em 19/12/2026) | não existem |
| Ramais | na ficha do local e na folha da comarca, menu Imprimir/Salvar PDF → Ramais; a folha global `/ramais/impressao` saiu em 19/12/2026 | não existe |
| Favoritos | JSON + estado por `aria-pressed`, sobrevive a recarregar | estrela com `localStorage` |
| Acessibilidade | `tests/acessibilidade/acessibilidade.mjs`: as telas públicas (capa, comarca, local, busca, modo balcão, favoritos, úteis, município), axe A/AA, foco, alvo de 44 px; 13 telas × 2 temas, também no WebKit | sem régua |
| Testes | Pest 295 testes / 2.295 asserções (24/12/2026); PHPStan 0 | sem suíte |
| Ficha e impressão | `ficha-impressao` no local, com setores abertos; folha própria da comarca, ambas com controle dividido por canal | CSS de impressão sem ficha |

**Nota de 18/12/2026:** `/telefones`, `/whatsapp`, `/emails` e `/ramais` saíram do rail e do código — as
telas eram tabela densa fora do wireframe e, no seed de demonstração, só mostravam `XXXX`. Ficaram as
folhas A4 (`/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao`, `/ramais/impressao`),
alcançadas pelo bloco "Folhas para imprimir" em `/uteis`; o rail voltou a quatro destinos (Comarcas ·
Sede · Úteis · Favoritos). `GET /api/v1/contatos` continua no ar com o mesmo contrato.

**Nota de 19/12/2026:** o bloco "Folhas para imprimir" saiu de `/uteis` e as folhas A4 ganharam o
destino próprio Listas (`/listas`) no rail; **no mesmo dia** `/listas` e as quatro folhas globais
foram retiradas do rail, das rotas e do código, e o rail voltou a quatro destinos (Comarcas · Sede ·
Úteis · Favoritos). A escolha de canal passou para o menu do botão Imprimir/Salvar PDF de cada local
(`?imprimir=<canal>`), que recorta a ficha A4 em blocos; a pergunta inversa ("quem é o ramal 1234?")
é respondida pela busca global.

**Nota de 22/12/2026:** a folha A4 da comarca (2+ fóruns) ganhou o mesmo controle dividido e o mesmo
menu por canal (`?imprimir=todos|<canal>`); canais e validação moram em
`App\Support\CanaisImpressao`, compartilhados com o local, e o recorte da comarca omite fóruns sem o
canal, ajusta as contas do cabeçalho e do grupo e informa `Nenhum <singular> nesta comarca.` quando
o canal não existe.

## 4. Marcadores dos itens que ficaram abertos no protótipo

A auditoria de paridade guarda uma lista de estados do protótipo que o v3 não tinha. Estado
em **13/12/2026**, por marcador no código (não por memória):

| Marcador | Onde | Estado |
| --- | --- | --- |
| `ZOOM_PINOS` (fórum vira pino no zoom alto) | `mapa.js` | ✅ |
| `mapa-chip` (recorte "Grande Vitória" no mapa) | `mapa.blade.php` | ✅ |
| destaque da busca | `BuscaController` + `destaque` no payload | ✅ |
| espelho disco → linha do painel | `espelharDisco` em `mapa.js` | ✅ (13/12) |
| contagem no polígono do município | dica do polígono com `comarcaPorIbge` | ✅ (13/12) |
| `[data-theme=light]` | `app.css` | ✅ |
| folha de três alturas (`data-folha`, `--altura-folha`, puxador) | `app.css` + `gaveta.js` | ✅ |
| cue de 8 px no painel | `app.css` (`.painel-cue`) | ✅ |
| aba Sede (rail) | `layouts/consulta.blade.php` | ✅ aponta para `/local/MUN0000` (13/12, noite) — a página do local é a tela da Sede; `/comarca/MUN0000` responde 302 |
| `Ctrl K` visível no campo | `kbd.atalho-busca` | ✅ (13/12) |
| `aviso-sede` "sem posição no mapa" | substituído pelo pino aceso | **Mecanismo trocado**: a Sede tem ponto desde a #104 |
| `POST /entrar` | — | **Adiado** (item 6) |

## 5. Veredito

| Critério | Vence | Por quê |
| --- | --- | --- |
| Conteúdo | **v3** | 1.802 contatos com setores e canais vindos de um banco real, com seed reproduzível; o protótipo tem um JSON escrito à mão |
| Comportamento | **v3** | busca no servidor com sinônimos, espelho nos dois sentidos, favoritos persistentes, listagens por canal e impressão — nada disso existe no protótipo |
| Design | **v3** (empate no vocabulário) | a linguagem visual é a mesma — o v3 nasceu dela. O v3 ganha onde o protótipo não tinha estados: brasão da Sede legível sobre o disco, realce do painel, dica com contagem no município, `Ctrl K` |
| Acessibilidade | **v3** | medida: 0 violações A/AA em claro e escuro, foco visível, alvo de 44 px no celular. O protótipo não tem régua nenhuma |
| Engenharia | **v3** | 295 testes, PHPStan 0, CI, build do Vite. O protótipo é um esqueleto com `POST /entrar` sem validação |

**O v3 está melhor que o protótipo.** Isso **não** é o mesmo que "pronto para deploy": o
deploy (item 7) tem checklist próprio em `~/Documentos/Hermes/handoffs/CHECKLIST-deploy-v3.md`
e depende de Render + Neon, não de paridade.

### O que faria o veredito virar

Se o protótipo aparecesse com tela que o v3 não tem, comportamento que o v3 perdeu numa
refatoração, ou se uma régua do v3 falhasse (Pest vermelho, violação A/AA, mapa sem
enquadramento) — volta a ser "não pronto". A auditoria não é um atestado: é um retrato de
13/12/2026, e a régua para refazê-la está na seção 1.

## 6. Registro

- 23/12/2026 — **comparação visual com o protótipo rodando refeita.** O `php -S 127.0.0.1:8011
  public/index.php` da raiz do wireframe servia o CSS do Vite como HTML (o front controller
  respondia a tudo), por isso a captura em branco; com `composer install` e `cd public && php -S
  127.0.0.1:8011 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php` o CSS
  e as rotas respondem 200. Cinco telas — home, comarca `MUN0001`, local `FOR0001`, busca por
  `ramal` e úteis — fotografadas nos dois lados em 1440×900: mesma paleta, fontes, grade de duas
  colunas, rail e mapa. As diferenças são decisões do v3 (rail de quatro destinos, Sede em página
  própria, dados reais e acessibilidade medida) e nenhuma tela do protótipo falta no v3; o modo
  balcão (`/balcao`, ideia 07) é tela nova do v3, fora do protótipo.
- 22/12/2026 — impressão da comarca por canal: `CanaisImpressao`, menu e `?imprimir=` compartilhados
  com o local; registrado em `README.md`, `docs/v3-interface.md` (item 28) e `docs/plano-de-testes.md`.
- 13/12/2026 — criado, com a segunda passada da Sede (endereço oficial, brasão, disco → painel,
  contagem no município, resumo, rail, logo, `Ctrl K`), registrada em `docs/medicao-do-mapa.md`.
