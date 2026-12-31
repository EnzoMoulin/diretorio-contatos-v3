# Plano do v3 — arquitetura e direção visual

**Data:** 14/11/2026 · **Status:** planejamento encerrado em 20/11/2026 — base para o início da implementação do v3
**Substitui, onde houver conflito:** `docs/fase-3-arquitetura-e-adrs.md`, `docs/arquitetura-v3.md`,
`docs/v3-interface.md` e `docs/v3-arquitetura-preparacao.md`.
**Documento irmão:** `db/schema.sql` continua sendo a fonte do DDL; o ADR-010 (Anexo A) entra em
`docs/adr/`.

> **Status em 25/11/2026 — item 1 do `v3.0` entregue.** Laravel 13 + PHP 8.4 em `apps/web/` (PR #35,
> squash `a221400`; issue #4 fechada), com a primeira leitura (`GET /` e `GET /api/v1/hierarquia`) lendo o
> Postgres e os quatro jobs do `laravel.yml` verdes e **required** no ruleset `protege-default`: `Pint (PSR-12)`,
> `Larastan (análise estática)`, `Pest (Feature)` e `Blade e rotas (sem servidor)`, somados aos dois que já
> eram exigidos. As migrations do item 2 também estão versionadas (PR #34). **Risco registrado:** o build da
> imagem Docker **não** foi exercitado — esta máquina não tem Docker; é risco do primeiro deploy do v3, não do v2.

> Nota de escopo: este documento é de trabalho, com números medidos e comparações francas. A parte
> publicável daqui é o ADR-010 e o quadro técnico da seção 3. Nada aqui cita instituição, marca real,
> pessoa ou domínio institucional — e o produto também não pode citar.

---

## 1. Veredito executivo

| Pergunta | Resposta |
|---|---|
| Laravel sozinho ou Laravel + FastAPI? | **Laravel sozinho.** Confirmado com evidência (seção 3.1 e Anexo A). |
| A direção visual A continua? | **Sim.** Paleta e geometria fechadas; falta só acertar tokens de apoio e contraste. |
| Qual material visual é melhor? | **O wireframe navegável** é o melhor *sistema*; **as imagens do Claude** são o melhor *acabamento*. O v3 usa os dois, corrigidos (seção 6). |
| O nome "Ramal" serve? | **Confirmado em 14/11.** Com uma ressalva registrada: a palavra nomeia apps de softphone (SINCorp Ramal, Conectel Ramal), categoria vizinha mas não a mesma. Alternativas que sobreviveram à checagem: Prumo, Fio. |
| Os PDFs servem de base? | **Não literalmente.** A tese (Laravel/TALL, um serviço) está certa; a lista de pacotes e versões está defasada e propõe três coisas que o projeto não deve ter (seção 4). |
| O que começa o v3? | O marco `v3.0` da seção 9, na ordem ali, começando por esqueleto + migrações. |

---

## 2. O que existe hoje (ponto de partida real)

| Peça | Estado | Onde |
|---|---|---|
| Contrato de rotas, modelo e testes do v2 | Pronto, congelado | `~/Emprego/Projetos/diretorio-contatos-v2` (HEAD `bb9b62b`; `a93aeb1` e `fcdb719` morreram nas limpezas de 20/11 e 26/11) |
| Seed mascarado | 1.802 contatos, 70 comarcas (69 com IBGE + Sede), 72 fóruns, 856 nós, 11 úteis | `seed_mascarado.json` |
| DDL PostgreSQL | 7 tabelas, extensões, funções e invariantes já escritas | `db/schema.sql` |
| Wireframe navegável | 7 estados, desktop e celular, dado real | `IDEIAS PARA O V3/wireframe/` (Laravel/TALL, descartável) |
| Mockups de referência | 1 direção visual + 3 telas | `IDEIAS PARA O V3/*.jpg, *.png` |
| Proposta escrita | arquitetura + direção visual do Claude | `IDEIAS PARA O V3/v3-proposta-para-hermes.md` |

Consequência prática: **a arquitetura não parte de zero**. O DDL já resolve boa parte do que os PDFs
chamam de "a definir", e o wireframe já provou os estados que as imagens estáticas não mostram.

---

## 3. Arquitetura decidida

### 3.1 Um aplicativo, dois módulos

Monólito modular em Laravel, com dois namespaces que não se importam mutuamente:

- `Directory` — comarcas, locais (fórum e Sede), nós (unidade/setor), contatos, telefones úteis, histórico.
- `Access` — usuários, escopo por nó, pedidos de acesso, notificações.

Regras:
1. `Directory` não depende de `Access`; `Access` referencia o nó pela `chave` lógica, nunca pelo `id`.
2. Interface (Livewire), admin (Filament) e API de leitura chamam **as mesmas classes de serviço**.
   Regra de negócio em componente de interface é dívida, não atalho.
3. `chave` (`MUN0001`, `FOR0001`, `UNI0001`, `C000001`) é a chave lógica imutável do demo; `bigint` é
   detalhe interno. Ids de execução do v2 (`M1`, `F3`, `U12`) não entram.
4. Sem serviço Python. A API `/api/v1` é só de leitura e vive no mesmo processo.

**Por que sem FastAPI** (evidência, não preferência): não existe candidato de extração medido — as três
funções previstas (limpeza de texto, deduplicação, busca fonética) rodam em PostgreSQL (`unaccent`,
`pg_trgm`, `similarity`) sobre 1.802 linhas; duplicar regra de escopo e serialização em duas linguagens
criaria dois conjuntos de teste; e cada serviço extra no plano free do Render é outra partida a frio.

### 3.2 Versões (verificadas no Packagist em 14/11/2026)

| Pacote | Última estável | Exige PHP | Observação |
|---|---|---|---|
| `laravel/framework` | **13.42.0** (10/11) | `^8.3` | Laravel 12 já saiu da janela de correções |
| `livewire/livewire` | **4.4.8** (21/10) | `^8.1` | — |
| `filament/filament` | **5.11.3** (13/11) | `^8.2` | v5 é a linha corrente, não experimental |
| `pestphp/pest` | **5.3.6** (14/11) | `^8.4` | — |
| `spatie/laravel-activitylog` | 5.1.5 | `^8.4` | ver 3.4 (recomendo não usar) |
| `spatie/laravel-permission` | 8.5.0 | `^8.3` | ver 3.4 |

**PHP 8.4** é o piso real (Pest e activitylog exigem `^8.4`), não 8.3. Fixar `8.4` na imagem Docker e
declarar no `composer.json`. Tailwind 4 e Vite 7 vêm do scaffold do Filament 5 — confirmar no momento
de criar o esqueleto, não antes.

Os PDFs citam **Filament v3** e a proposta cita "v4 ou v5": a linha corrente é a **v5**, e não há plugin
listado neste plano que a bloqueie (porque os plugins que a bloqueariam saíram do escopo).

### 3.3 Pacotes: o que entra e o que sai

| Pacote | Decisão | Motivo (curto) |
|---|---|---|
| Laravel, Livewire, Alpine, Tailwind, Filament, Pest | **entra** | núcleo |
| Leaflet 1.9.4 (npm) | **entra** | mapa sem tiles |
| `spatie/laravel-permission` | **adia** | o v2 tem escopo **por nó com herança**, não papel global; isso é Policy própria (ver 3.4) |
| `bezhansalleh/filament-shield` | **sai** | gera permissão por recurso; a regra é por linha |
| `spatie/laravel-activitylog` | **sai** | haveria **dois** históricos (o do `schema.sql` e o do pacote); fica um só |
| Laravel Scout | **sai** | o driver `database` não dá tolerância a erro de digitação; `pg_trgm` resolve |
| `matanyadaev/laravel-eloquent-spatial` / PostGIS | **sai** | mapa é GeoJSON estático casado por IBGE; não há consulta espacial |
| `staudenmeir/laravel-adjacency-list` | **sai** | profundidade fixa (local → nó → contato); CTE recursiva não compensa |
| TallStackUI / MaryUI / WireUI | **sai** | a UI pública é própria; o admin é Filament |
| `spatie/laravel-backup`, `maatwebsite/excel` | **adia** | disco efêmero e scheduler no free; fora do `v3.0` |

### 3.4 Regras e dados que vêm do v2

- **Escopo por nó com herança** (`_escopo`, `_cadeia`, `_pais`, `_cobre` no `app.py`): vira
  `EscopoResolvido` (uma leitura de `acessos` por requisição, chaves → ids) + `DiretorioPolicy`. O papel
  decide *se entra no painel*; o escopo decide *o que pode editar*. Leitura pública não é escopada.
  `ADMIN` edita tudo; `EDITOR` edita dentro do escopo; `DEMO` lê tudo e não escreve (decisão de 26/11
  — papel único `EDITOR` desde 29/12/2026, ADR-012: o recorte vem de `acessos`, não do papel). Pedido de acesso é anônimo (nome/e-mail) e pode ser ligado a `usuarios.id` quando
  houver sessão; a aprovação do admin é a prova de identidade — não há OAuth no `v3.0`.
- **Procedência entra no `v3.0`.** `fonte` e `vigente_desde` já existem na tabela `contatos` do v2 e
  **não existem no `seed_mascarado.json`** (o v2 as extrai da observação livre e grava no SQLite). O
  seed do v3 é exportado do banco do v2 (somente leitura) **trazendo os valores** — no wireframe deu
  329 contatos com documento: 43 do ofício de março/2024 e 286 do catálogo da Sede. O selo `fonte · desde`
  aparece na tela do contato — a parte que interessa ao visitante. A fila "Reconferir" (do documento mais
  antigo para o mais novo) é **tela de gestão interna**, não da consulta pública.
  Contato sem documento não ganha selo: a ausência de data nunca vira "atual".
- **572 contatos não têm `uo`**: o modelo e a tela aceitam contato pendurado direto no local.
- **`desc` não é rótulo de canal.** Medido: 843 vazios, "Geral" 93, "Institucional" 87, "Secretaria de
  Gestão do Foro" 47, "Contadoria" 34, "Oficiais de Justiça" 31, "Cartório" 30. São setores/descrições,
  não "Balcão"/"Chefia". **A interface mostra o tipo (Telefone, Ramal, WhatsApp, E-mail) e a `desc`
  quando existir; nunca inventa rótulo.**
- **Endereço**: 72/72 fóruns têm; 1/70 comarcas (a Sede); 18/856 nós. Logo "Copiar endereço" é um
  recurso **do local**, não de cada setor, com fallback para a comarca quando o local não tiver.
- **Contagens de canal**: 1.019 telefones, 444 ramais, 292 e-mails, 47 WhatsApp.
- **O que não portar**: FK declarada e não aplicada, `PUT` que não atualiza `atualizado_em`, estado de
  sessão em memória, HTML embutido no resultado de busca (devolver trechos/offsets).

### 3.5 Busca

`pg_trgm` + `unaccent` direto na consulta, sem Scout. O `db/schema.sql` já resolve o problema que
costuma travar isso: `unaccent()` é `STABLE`, então não serve em coluna gerada nem em índice; o arquivo
já define `norm_texto()` como invólucro `IMMUTABLE`. Regra: **a mesma função** no índice e na consulta,
senão o planejador ignora o índice. Ordenar por `similarity()` com piso, e devolver trecho + offsets
(nunca HTML).

### 3.6 Histórico e auditoria

Um único histórico (`historico` no `schema.sql`), escrito por observers/ações, com autor, data e o
retrato **antes/depois em JSONB** (`antes`, `depois`), ancorado pela chave lógica `entidade_chave`.
Filament não ganha pacote de auditoria paralelo. O que o visitante vê é a trilha desse histórico;
o que o admin vê é a mesma trilha com diff. O histórico é do **dado** (`contato`, `no`, `local`,
`comarca`, `util`); `usuario`, `acesso` e `pedido` são tabelas do app, com auditoria própria na tabela
`auditoria` (ator, ação, entidade, antes/depois em JSONB), e não entram nessa tabela nem no expurgo de
180 dias. Revogar acesso apaga a linha de `acessos`, mas deixa o retrato em `auditoria`.

### 3.7 Deploy

Um serviço Docker no Render (free) + Postgres no Neon. Fila `sync` no demo. `/up` — a rota de health do
Laravel, que é o `healthCheckPath` do `render.yaml` — **sem tocar no banco** (se o banco cair, o serviço
não pode ser reiniciado em cascata). Seed idempotente na subida.
Leitura pública; escrita só autenticada.

**Coordenadas no deploy (ideia 01):** o passo manual já está no runbook, em `README.md` § Deploy —
`python3 db/carregar-geo.py --csv <caminho-do-csv> | psql "$DB_URL"` depois do seed, com a conferência
de `locais_geo` (73 linhas). O CSV é dado derivado e não entra na imagem nem no git; sem o passo, o
mapa sobe na ordem do catálogo, sem distância e sem ponto de partida — degrada calado, não quebra.
Continua em aberto para o item 7 só a automação: se o passo vira `entrypoint.sh`/tarefa do Render ou se
um CSV mínimo (`chave` + coordenada, como a malha do IBGE) é versionado para a subida ser
autossuficiente. Hoje o runbook é a garantia.

---

## 4. Revisão do material recebido (o que fica, o que corrige, o que sai)

### 4.1 Os dois PDFs

| Afirmação | Veredito | Evidência |
|---|---|---|
| "Monólito Laravel + TALL, sem FastAPI" | ✅ | seção 3 e Anexo A |
| "Filament v3" | ❌ | a linha corrente é v5.11.3 |
| "Laravel Scout (driver database) para Ctrl+K tolerante a erro" | ❌ | o driver `database` não faz tolerância; `pg_trgm` faz |
| "CartoDB Dark Matter / Positron para o mapa" | ❌ | são tiles externos: dependência de terceiros, requisição externa e contraste fora do controle |
| "Eloquent Spatial + PostGIS" | ❌ | não há consulta espacial; o mapa é figura, não cálculo |
| "`staudenmeir/adjacency-list`" | ❌ | profundidade fixa e rasa |
| "Filament Shield" | ❌ | permissão por recurso ≠ escopo por linha |
| "TallStackUI" | ❌ | não é usado pela UI pública nem pelo admin |
| "Spatie permission + Shield para Admin/Gestor/Editor" | ⚠ | os papéis existem, mas a regra que importa é o escopo por nó; pacote só entra se sobrar necessidade |
| "Diretório Institucional", sigla do tribunal e domínio institucional | ❌ **bloqueante** | viola a regra de nenhuma marca institucional; precisa ser caçado em mockups, seed, capturas e código |
| "Backup automático no Render free" | ❌ | disco efêmero; backup não sobrevive ao restart |
| "Lista densa de contatos em linhas" | ✅ | é o que o wireframe já faz; adotado |
| "Painel expande a 60–70%" | ❌ | painel largo cobre o mapa e piora a leitura; largura fixa de 424 px (F-5, 20/11/2026) |

### 4.2 A proposta escrita (`.md`)

Boa no geral: separa decisão de opinião, mede contraste, lista pacotes com veredito e pede verificação.
Onde ela erra ou exagera:

| Ponto | Veredito | Ajuste |
|---|---|---|
| "Filament v5 existe só para suportar Livewire 4, sem mudança funcional" | ⚠ | irrelevante para a decisão; v5 é a linha corrente e é ela que se usa |
| "Contraste do texto secundário `#8BA3B5` = 6,51/7,14" | ✅ | reconferi: 6,51 / 7,14. Meu token atual `#8CA3B6` dá 6,53 / 7,16 — equivalentes; **fica um só** (`#8CA3B6`, já documentado) |
| "Borda `#55708A` 3,31 · contorno `#5E7794` 3,13" | ✅ | reconferi os dois |
| "Favoritos só localStorage no demo" | ✅ | entrou na fatia 3, passo 4 (11/12/2026): `localStorage` com estado vazio, remoção e ordem do navegador; a tabela `favoritos` continua para depois da sincronização |
| "Recorte ampliado Grande Vitória é opcional" | ✅ | entra, mas como **atalho de seleção** (clique abre a comarca), não como segundo mapa |
| "Chip de contagem 69 comarcas e estrutura central" | ✅ | evita a soma enganosa de 70 comarcas |
| "Mockup estático HTML" como entrega | ⚠ | já existe wireframe **navegável** em Laravel; o mockup estático seria regressão. O que falta é refinar o wireframe, não refazê-lo |
| "Certificar 7 estados" | ✅ | o wireframe já tem os 7; falta o estado "carregando" e a hachura de "sem comarca" |
| "Não afirmar acessível/WCAG" | ✅ | só contrastes medidos, e é assim que fica |

---

## 5. Sistema visual unificado

### 5.1 Princípios

1. O mapa é a entrada; o painel é onde se trabalha. Nenhum dos dois cobre o outro.
2. Estado nunca só por cor: selecionado = preenchimento + contorno claro; sem comarca = hachura + texto.
3. Número em mono tabular; rótulo em grotesca. Nada de número em fonte de texto.
4. Brilho só no polígono selecionado, discreto. Painel e cartões sem neon.
5. Movimento ≤ 150 ms e respeito a `prefers-reduced-motion`.
6. Toda tela declara o que é: selo "Demonstração · dados fictícios" sempre visível.
7. O que o dado não diz, a tela não diz.

### 5.2 Tokens

```css
:root, [data-theme="dark"] {
  --bg: #0B1220;            --surface: #111C2E;      --text: #EAFBFF;
  --accent: #2DD4BF;        --accent-hover: #5EEAD4; --on-accent: #0B1220;
  --text-muted: #8CA3B6;    --control-border: #55708A; --rule: #1E2D44;
  --map-fill: #1B2A3F;      --map-stroke: #5E7794;  --chip-bg: #16314A;
  --whatsapp: #34D399;      --danger: #FF8A80;
}
```

Contrastes medidos nesta data (fórmula WCAG, fundo `#0B1220`, painel `#111C2E`):

| Par | Razão | Veredito |
|---|---|---|
| Texto / fundo · / painel | 17,60 · 16,06 | passa |
| Accent `#2DD4BF` / fundo · / painel | 10,06 · 9,18 | passa |
| `#5EEAD4` / painel | 11,55 | passa |
| Tinta `#0B1220` sobre accent | 10,06 | passa |
| Texto secundário `#8CA3B6` / painel · / fundo | 6,53 · 7,16 | passa |
| Borda `#55708A` / painel | 3,31 | passa (componente ≥ 3) |
| Contorno mapa `#5E7794` / `#1B2A3F` | 3,13 | passa |
| Accent / `#1B2A3F` (selecionado) | 7,78 | passa |
| Texto / chip `#16314A` | 12,56 | passa |
| WhatsApp `#34D399` / painel | 8,89 | passa |
| Erro `#FF8A80` / painel | 7,48 | passa |
| Área do mapa / fundo | 1,29 | decorativo (a forma é do contorno) |
| Chip / painel | 1,28 | decorativo (a forma é da borda) |

Foco: contorno de 2 px em `--accent` com 2 px de afastamento. Alvo de toque: ≥ 44 px.

### 5.3 Geometria de desktop (1408×768 e 1280×800)

```
┌──────────────────────────────────────────────────────────────────────┐
│ topbar 56px: marca · busca central · selo · tema                     │
├────┬─────────────────────────────────────────────────────────────────┤
│rail│                                                                 │
│64  │                    MAPA (tela cheia, sem tiles)                │
│px  │   ES centralizado no espaço livre; selecionado em teal          │
│    │                                                                 │
│    │                             ┌─────────────────────────────────┐ │
│    │                             │ painel 424px ≥94% opaco         │ │
│    │  ┌──────────────┐           │ chips de migalha removíveis     │ │
│    │  │ Grande Vitória│          │ título + N setores              │ │
│    │  │ (inset 224px) │          │ endereço + copiar               │ │
│    │  └──────────────┘           │ cartões de setor e canais       │ │
│    │                             └─────────────────────────────────┘ │
└────┴─────────────────────────────────────────────────────────────────┘
```

- **Topbar** sempre visível: marca "Ramal" (wordmark + o símbolo R com o ponto do ramal), busca
  centralizada (atalho `Ctrl+K`, nunca o único caminho), alternador de tema e selo de demonstração à
  direita. O link "Gestão", só para conta ativa com acesso ao painel, fica no pé do rail (e no pé da
  lista da gaveta, no celular) — desde 28/12/2026, ver `docs/v3-interface.md` item 30. Regra:
  **controle sem efeito não entra** — o alternador de tema entrou em 12/12/2026, junto com o tema
  claro medido (ver 5.8).
- **Ícone da aba** (16/12/2026): a mesma marca da topbar (R + ponto) em tinta escura `#0B1220` sobre
  bloco arredondado teal `#2DD4BF` — o par `--on-accent`/`--accent`, 10,06:1 — em
  `apps/web/public/favicon.svg`, com `favicon.ico` de 16/32/48 e `apple-touch-icon.png` de 180 px
  para a tela inicial do iOS. O bloco mantém o R legível em aba clara e escura; o SVG não usa
  `currentColor` porque é carregado como imagem e não herda a cor do texto.
- **Rail único**, 64 px recolhido / 240 px expandido *por cima* do mapa (não empurra): Comarcas, Sede,
  Telefones úteis, Configurações. "Favoritos" só se entrar no `v3.0` — e uma vez.
- **Painel** com largura fixa de **424 px** (F-5, 20/11/2026; a proposta inicial era
  clamp 460–540), opacidade ≥ 94%, borda de 1 px em
  `rgba(94,234,212,.14)`, cantos 12 px. Sem desfoque forte.
- **Inset "Grande Vitória"** (144 × 208 px, alto e estreito porque a região é alongada no sentido norte-sul) com os **sete** municípios da região metropolitana; o enquadramento reserva a faixa do título (`paddingTopLeft`) e usa zoom fracionário, senão o ajuste cai um nível inteiro — Vitória, Vila Velha, Cariacica, Serra, Viana, Guarapari e Fundão —, no canto inferior esquerdo, 224 px, só quando o zoom é baixo e a viewport é
  ≥ 1280. Clicar nele **reencuadra o mapa principal** — não é um segundo estado de seleção.

### 5.4 Celular (390×844)

**Plataforma.** O produto é pensado e desenvolvido **primeiro para computador** — a consulta no balcão
e na secretaria é feita em tela grande, com mapa e lista lado a lado. O celular é **adaptação
responsiva**, para ampliar os modos de acesso: no telefone o ganho é o toque — ligar com um clique no
canal de telefone e abrir o WhatsApp do número — e não um layout próprio. Consequência prática: o
celular não define decisões de produto (densidade do mapa, quantidade de rótulos, prioridade das
colunas); ele herda a mesma informação em uma coluna. Quando as duas exigências brigarem, vence o
desktop.

- Mapa no topo, folha inferior de três alturas (recolhida / meia / cheia), alças de 44 px.
- Recolhida mostra busca + chip de contagem; meia mostra lista/painel; cheia mostra canais completos.
- Sem rolagem horizontal em nenhum estado; zoom do Leaflet fora da folha.
- Inset desligado; sem rótulos fixos — o nome vem da dica do disco (1º toque nomeia, 2º abre); discos com 74% do raio.

### 5.5 Componentes

| Componente | Regra |
|---|---|
| Linha de canal | ícone · tipo · valor em mono · botão copiar. No desktop em colunas alinhadas; no celular quebra em pílulas com `flex-wrap`. Nunca truncar valor. |
| Migalha | chip removível (Comarca › Local); remover volta um nível sem recarregar a tela. Setor não é nível |
| Selo de procedência | `fonte · desde mês/ano`, só quando declarado; ausência de data não vira "atual" |
| Seção de setor | cabeçalho clicável (nome, tipo e contagem) que recolhe e reabre as linhas de canal na própria página da unidade; âncora `#UNI0027`. Sem tela própria (5.9) |
| Contatos do local | o bloco que abre o painel de fórum, sede e unidade tem o mesmo cabeçalho recolhível dos setores — contagem e seta à vista, `aria-expanded` + `aria-controls`, recolher esconde só as linhas (17/12/2026); o mesmo cabeçalho vale para os "outros contatos" da ficha do contato e para os setores da unidade, cujo corpo agora recolhe de fato (`x-show` no `.setor-corpo`) |
| Voltar do contato | a tela de contato é a última: chip "voltar" no topo, com o destino no `title` e no `aria-label`. O destino segue **quem é o dono do contato**: unidade (`/local/{unidade}#{setor}`, quando é setor), fórum (`/local/{fórum}`) ou comarca (`/comarca/{chave}`; a Sede vira "estrutura central"). Link, não `history.back()`: precisa funcionar em link direto, favorito e histórico vazio. No celular, 44 px. O **título e a estrela** são do nó mais específico — o setor, quando há — e a unidade dele sobe para o fio da trilha (17/12/2026) |
| Toast | "Copiado" após cópia, 2 s, `aria-live="polite"` |
| Navegação no celular | o rail (64 px de ícones) não cabe em 390 px e desaparece; no lugar entra um botão de menu de 44 px no topo que abre uma gaveta com os mesmos destinos do rail, **com rótulo escrito** e 44 px por item. Fixa no desktop, sob demanda no celular |
| Ação de canal | **copiar sempre**. Telefone/ramal: `tel:` no **celular apenas** — no desktop não há aparelho que disque, e um botão que não faz nada é ruído. WhatsApp: `wa.me`, que abre o app no celular e o WhatsApp Web no desktop, **só com número completo** (no demo o número vem mascarado e o botão aparece desabilitado). E-mail: `mailto:` |
| Compartilhar | botão em toda ficha de contato: usa `navigator.share` onde existe e, sem ele, copia o link canônico do contato com aviso "Link do contato copiado". O que se compartilha é a **URL do contato**, não o texto da tela: quem recebe cai na ficha certa |
| Endereço | o endereço do local (18 dos 856 nós) é link para o Google Maps: `https://www.google.com/maps/search/?api=1&query=` + endereço e CEP urlencoded, em nova aba, com sublinhado sólido discreto e ícone de saída. Vale na ficha do contato e no cartão da unidade |
| Sidebar | ordem fixa: **Comarcas · Sede · Úteis · Favoritos** — quatro destinos. Histórico: Ramais entrou em 10/12/2026, Úteis em 15/12/2026, Telefones e Ramais saíram em 18/12/2026, **Listas** (/listas) entrou e saiu em 19/12/2026 junto com as quatro folhas globais; o canal virou opção do botão Imprimir/Salvar PDF de cada local e da folha da comarca, e a busca inversa é atendida pela busca global (revisão em `docs/v3-interface.md`, "Decisões de navegação"). Sede é `MUN0000`, não é comarca e por isso tem item próprio. **Reconferir não entra na consulta pública**: é gestão interna, atrás do item `Gestão` (no v3, o painel Filament) |
| Gestão | **fora do menu público desde 16/12/2026**: o item "Gestão · em breve" do pé do rail saiu (era o único destino que não levava a lugar nenhum e quebrava a regra 4 de `docs/v3-interface.md` — "nada de item em breve em menu de protótipo"). O rail tem **quatro destinos** (Comarcas · Sede · Úteis · Favoritos) e rola em silêncio em janela baixa. A Gestão real é o `/admin` do Filament (item 6, em andamento desde 24/12/2026: login e Resource de Comarcas), com casca própria; quando entrar por completo, volta como destino, não como placeholder *(superado em 28/12/2026: a volta é o link **Gestão** no pé do rail e no pé da lista da gaveta, visível só para conta ativa com acesso ao painel — ver `docs/v3-interface.md` itens 29–30; o rail segue com os quatro destinos)* |
| Impressão | toda unidade tem **ficha imprimível** (`window.print()` no cabeçalho) e a folha é uma **peça própria**, não o painel: `.ficha-impressao` fica oculta na tela e, no print, `.painel-corpo > *:not(.ficha-impressao)` sai de cena. A4 retrato, duas colunas de setores, número em mono à esquerda e tipo à direita; quando o setor é homogêneo o tipo acompanha a contagem à direita do bloco (`CARTÓRIO › … · TELEFONE · 7`, desde 20/12/2026) e não se repete em cada linha, e o `›` do título fica preso ao termo seguinte (NBSP). E-mail e endereço ganham a linha inteira, a folha curta (até 4 blocos, ou até 8 blocos e 14 linhas) imprime em uma coluna com corpo maior — em `/uteis` (8 grupos/11 números) valor 11,5 pt, título 10 pt e linha 1,4 mm —, e desde 20/12/2026 **cabeçalho e rodapé se repetem a cada folha pelos margin boxes do `@page`** (`@top-left` `Ramal · local [· canal]`, `@top-right` `folha N de M`, `@bottom-left` a nota de dados fictícios, `@bottom-right` `impresso em d/m/Y H:i`; `@page :first` cala só o topo; o nome dinâmico vai num `<style>` do partial `folha-margens`, porque `string()` não funciona no Chromium). O `fixed` segue fora: medido em 11/12/2026, no Chrome ele só pinta dentro da caixa de conteúdo (`bottom` negativo sai do papel; `bottom: 0` faz a última linha passar por baixo dele). Setor recolhido na tela sai impresso: a ficha lê o dado, não o `x-show`. É o modo balcão: o papel não rola nem clica. Desde 19/12/2026 o botão do local é um **controle dividido**: o alvo principal chama `window.print()` e imprime a ficha inteira em um clique; a seta abre um menu `<details>` com "Todos os canais" e os canais existentes no local (Telefones, WhatsApp, E-mails, Ramais) e o link leva `?imprimir=<canal>`/`todos` — a mesma ficha sai recortada, com o canal no olho e no cabeçalho de página e sem blocos vazios, abre a impressão ao carregar e `afterprint` limpa a URL; no celular o painel é `position: fixed` preso à seta, acima ou abaixo conforme o espaço. Desde 22/12/2026 a folha da comarca (2+ fóruns) usa o mesmo controle dividido e o mesmo menu: `?imprimir=<canal>` recorta a folha (fóruns e blocos sem o canal somem, o bloco direto vira `<Canal> do fórum`, o grupo do fórum fica com `N unidades · N <canal>` e o cabeçalho conta `fóruns com <canal>`, `unidades com <canal>` e `<canal>`; canal ausente na comarca mostra zeros e `Nenhum <singular> nesta comarca.`), com canais, validação e autoimpressão em `App\Support\CanaisImpressao`/`partials/pedido-impressao.blade.php`. A ficha do local, a folha da comarca e a folha própria de `/uteis` usam a **moldura de papel** (cabeçalho `Ramal · Contatos do Judiciário do Espírito Santo` com a data local, olho em mono, título e contagem em Georgia 18/20 pt, fios pretos e rodapé de página com a nota — papel branco, zero cor): `@media print` força `background: #fff` e `color-scheme: light` em `:root, html, body, body.app`; `/uteis` tem peça `.ficha-impressao.ficha-uteis` (um bloco por serviço) e a Sede é rotulada `sede` na tela (na ficha o `.ficha-meta` `sede` sai desde 20/12/2026, porque o título já diz "Sede Administrativa"). As quatro folhas globais por canal (`*/impressao`) e `/listas` saíram em 19/12/2026 |
| Zoom do mapa | à direita, alinhado com a borda esquerda do painel (`right: calc(1.25rem + 26.5rem + 1rem)`), porque a coluna esquerda é do recorte. `left: auto !important` vence o `left: 0` do Leaflet. No celular fica no canto superior direito |
| Telefones úteis | **agrupada por serviço, uma linha por número** (15/12/2026, nona rodada): cada serviço é um grupo com cabeçalho próprio (`.util-grupo-cabeca`) — nome em `.util-nome` (13 px, peso 500, `--text`; `h3`), contagem (`.util-grupo-conta`, 10 px mono) só quando o serviço tem 2+ números e **uma** estrela de favorito à direita — e, embaixo, as linhas de número (quadrado de ícone de telefone, número em mono como título, pílula "copiar" à direita — sem a seta `›`, que na Sede abre a ficha do contato e aqui não teria destino; a âncora de cada chave fica na linha, `/uteis#UTL...`). Grupos separados por fio `var(--rule)`; linhas internas por fio de 70%. Na décima rodada a linha centralizou ícone, número e pílula no mesmo eixo (`align-items: center`, `.linha-util .contato-icone { margin-top: 0 }`) e as duas notas de rodapé (documento de origem / números mascarados) saíram do painel. Cada número real é **link `tel:` no próprio valor** (`.util-valor-link`, na régua do `link-canal`), com a pílula de copiar fora do link, e o número **mascarado é botão de copiar** no próprio valor (`.util-valor-copia`, aviso "Número copiado" no toast), com a pílula repetindo a ação; o "discar" só do celular saiu porque o link já disca. A lista não entra no mapa; a **página** é favoritável (chave `UTEIS`, tipo `lista`, sem contagem) e **cada serviço** (`nome`) é um local favoritável (`UTEIS-<slug do nome>`, tipo `setor`, contagem de números e âncora do primeiro número), com **uma estrela por grupo** no cabeçalho (8 estrelas de serviço + a da página; antes eram 11, repetidas em cada linha); cada número individual não é favoritável. O painel tem o cabeçalho das outras consultas (título, rótulo, ações: copiar link, imprimir, favoritar), 12 px entre rótulo e ações, e **não tem "voltar"**: com Úteis no rail, a página é destino, não filha de Comarcas. No fim do painel de Comarcas a lista seguia **atalho** para a tela, não acordeão: a miniatura repetia nome e número sem os canais de ação; o contador ficava porque informa quanto há do outro lado (24/11; **o atalho saiu em 19/12/2026 — ver `docs/v3-interface.md` item 19**) |
| Lista de comarcas | ordem do catálogo com grupos declarados ("Grande Vitória · 7 comarcas", "Interior · 62 comarcas") e a Sede numa seção própria acima ("Estrutura central · 1 local"); **cabeçalho de coluna "contatos"** desde 13/12/2026 (noite), `aria-hidden` porque cada linha já anuncia a contagem ao leitor de tela. O rótulo tinha saído em 24/11; voltou porque o número sozinho não dizia do que era. A palavra "comarcas" nos grupos deixou de ser redundante quando a seção da Sede entrou na mesma coluna: "· 7" ao lado de "· 1 local" lê como duas unidades diferentes |
| Cartão de fórum | nome, endereço, **linha de métricas** ("15 unidades · 81 contatos"), e-mail e ações. A contagem não flutua no canto: na linha, ela compara entre cards e não disputa com o nome (24/11) |
| Favorito de setor | mesmo mecanismo do nó (código, índice do servidor, `localStorage`), com a estrela **ao lado** do cabeçalho recolhível, nunca dentro dele — o toque na estrela não recolhe a seção; o destino é a unidade, na âncora do setor (24/11) |
| Fórum no mapa | losango de 13 px num **alvo de 44 px**, a partir do zoom de comarca, vazado quando a posição é aproximada. **Fórum e losango são o mesmo objeto visto duas vezes**: hover (ou foco de teclado) no cartão acende o losango e abre a dica dele; hover no losango acende o cartão — sem rolar o painel desde 17/12/2026 — estado de interface derivado da mesma `chave`, sem dado nem rota novos (24/11) |
| Sede no mapa | a Sede não é comarca nem tem polígono, então não cabe no losango: **brasão de 18 px** (canto de 5 px, fundo cheio, glifo de colunas) no mesmo alvo de 44 px, com `tipo` viajando no pino para o navegador escolher o desenho. Com coordenada em `locais_geo`, o mapa abre no **ponto** dela (`ZOOM_SEDE = 11.25`, zoom de bairro) em vez do estado; sem coordenada, nada de ponto e a busca cai na faixa `.aviso-sede` (13/12/2026, #104) |
| Espelho do painel | toda linha de comarca carrega `data-ibge`; hover **ou foco** acende de uma vez o polígono no mapa, o município no recorte e a linha (`.espelho`), e o caminho de volta vale igual, sem rolar o painel desde 17/12/2026. A linha da Sede fica fora: sem polígono, não há o que acender (13/12/2026, #104) |
| Alternador de tema | escuro é o padrão; o controle está na topbar desde a fatia 4 (12/12/2026, ver 5.8) |
| Favorito | `localStorage` no demo; a tabela `favoritos` entra com a sincronização, depois do `v3.0` |
| Estado vazio | diz o que falta e por quê, com o código IBGE à vista quando for o caso |

**Ordem das listas.** Comarca aparece na ordem original do catálogo (a ordem em que foi levantado,
Sede primeiro), não por contagem de contatos nem em ordem alfabética: a posição estável é o que deixa
o corredor achar "Vitória" onde ele sempre esteve. Contagem ordena disco no mapa, não lista.

### 5.6 Mapa

- Leaflet sem tiles; fundo `#081120` com grade discreta (já no wireframe).
- 78 polígonos da malha municipal do IBGE (UF 32), 69 casados por `ibge`, 9 sem comarca.
- **Discos de densidade** por comarca (área ∝ contatos) por cima do polígono: resolvem o alvo de toque em
  Vitória, Vila Velha, Cariacica e Serra, que são polígonos minúsculos. A lista continua sendo o caminho
  por teclado e a alternativa sem mouse.
- **Hachura** para município sem comarca (padrão SVG injetado no `defs` do próprio SVG do Leaflet — sem
  plugin novo), mais rótulo em texto. Cor sozinha não comunica. A hachura é estado permanente: sobrevive
  ao hover, ao foco e à troca de tema — só o contorno muda.
- **Tema claro revisado (15/11)**: o claro anterior era o escuro com as cores trocadas — mapa lavado,
  malha e discos da cor do fundo, hachura quase invisível, rail e painel sem camada. O claro agora tem
  branco puro nas superfícies flutuantes, base mais fria, malha municipal mais escura que o oceano,
  disco com halo branco, hachura mais fechada e texto secundário escurecido. O mapa continua sob os
  painéis; o que muda é a separação entre figura e fundo.
- **Amostra da legenda é a mesma linguagem do mapa**: "sem comarca" aparece como quadradinho listrado,
  nunca como disco teal; os discos 5/60/166 continuam sendo a escala de densidade. Legenda e mapa
  dizendo coisas diferentes é pior do que legenda nenhuma.
- **Recorte e legenda ocupam lados opostos da base do mapa**: o recorte à esquerda, a escala à direita,
  alinhados pelo mesmo pé. Separados, cada um guarda o seu tamanho — o recorte é alto e estreito, a
  legenda é baixa e larga; juntos num cartão só, um dos dois sobrava. O crédito da malha desce para
  debaixo do recorte e os controles de zoom vão para o alto da direita, deixando a coluna esquerda só
  com o recorte.
- **O recorte fala a mesma língua do mapa grande**: tooltip com nome e quantidade de contatos, e o
  destaque é um só — passar o mouse num município do recorte acende o polígono no mapa principal, o disco,
  a linha do painel e vice-versa, nos quatro sentidos.
- **O tooltip do recorte mora fora da caixa**: a caixa de 144 px é menor que o balão e cortava o texto.
  O balão é um elemento do mapa (não do recorte), posicionado ao lado da caixa na altura do município,
  com limites na área do mapa — nunca é cortado e nunca cobre o desenho do recorte.
- **Sem rótulos fixos (17/11):** o nome da comarca vem da dica do disco no hover, do recorte e do rail; no celular, do 1º toque no disco (o 2º abre a comarca). `ETIQUETAS`, `ajustarRotulos` e `colisoes` saíram de `mapa.js`.
- Hover na lista acende o polígono; clique e lista levam ao mesmo estado. No município sem comarca o
  hover realça só o contorno: a hachura nunca sai.
- **Inset é atalho, não lupa:** clicar num município faz o mesmo que clicar no mapa ou na linha do
  painel — abre a comarca. O recorte existe porque, no mapa grande, a região metropolitana é um
  aglomerado de polígonos pequenos demais para acertar; se o clique só aproximasse, o usuário ainda
  teria de clicar de novo no polígono, e o recorte resolveria metade do problema. O gesto é único em
  todo o produto: achar e clicar é abrir. O zoom acontece como consequência, na página da comarca.
- **Cada município do recorte é botão:** recebe foco por teclado, `role="button"`, rótulo com nome e
  contagem ("Viana, 37 contatos — abrir a comarca") e responde a Enter e Espaço. O contêiner é
  `role="group"`; a dica de hover saiu, porque o ponteiro e o próprio tooltip já dizem o que o alvo é.

### 5.7 Admin (Filament)

Adota a tela de gestão das referências, com quatro correções:

1. Listagem com filtros por comarca/local/tipo **antes** do formulário; a tela de edição é a segunda.
2. Excluir com confirmação (nome do que se apaga), nunca só ícone.
3. Salvar fixo no rodapé em formulários longos, além do topo.
4. Nada de nome real, badge inventado ou histórico fictício: autor é "demonstração", e a trilha sai do
   histórico real do seed.

Grupos de navegação, na ordem em que a sidebar os mostra: **Visão geral** (o dashboard, primeira
tela), **Voltar para a consulta**, **Estrutura** (comarcas, locais, unidades), **Contatos** (contatos,
telefones úteis) e **Controle** (conferência, histórico, pedidos de acesso, usuários — papel é campo
do usuário, não aba à parte). O ADMIN e o DEMO veem todos os itens; o gestor e o editor não veem
**Telefones úteis** — catálogo global, só do escopo total, como o cartão da Visão geral —, e o rótulo é
**Telefones úteis** (caixa de frase, como no app público). `PainelAdminTest` trava nomes e ordem da
navegação para ADMIN, gestor e editor.

Em 29/12/2026 os três rótulos visíveis do painel ficaram mais legíveis (decisão do dono): a aba do
dashboard deixou de se chamar **Painel de Controle** (nome do backoffice inteiro) e passou a **Visão
geral** (`App\Filament\Pages\Dashboard`, `$navigationLabel = 'Visão geral'` e `$title = 'Visão geral'`,
registrado no `AdminPanelProvider`); o Resource `No` passou a se chamar **Unidades** no menu, nos
títulos e nas colunas/entradas (`$modelLabel = 'unidade'`, `$pluralModelLabel = 'unidades'`; "Unidade
pai", "Nenhuma unidade no seu escopo", `Historico::ENTIDADES`, `Pedido::NIVEIS`,
`Usuario::PAPEIS_DESCRICAO` e a mensagem de domínio de `CriarContato` acompanham); e a fila de pedidos
passou a **Pedidos de acesso** também na sidebar (o `$title` já era esse). A rota `/admin/nos`, o
model `No` e a tabela `nos` não mudaram. **Unidades** ganhou ícone próprio no lugar do
`Heroicon::OutlinedRectangleStack`: um organograma 24×24 (um bloco sobre dois), traço 1,5, cantos
arredondados e `currentColor`, devolvido por `NoResource::getNavigationIcon()` como `HtmlString` — o
Filament só embute SVG inline com a cor do tema quando recebe `Htmlable`; um caminho de arquivo viraria
`<img>`. O cartão do **Resumo da base** lê o mesmo `getNavigationIcon()`, então aba e cartão usam o
mesmo desenho. Na mesma data, **Telefones úteis** trocou o `Heroicon::OutlinedPhoneArrowUpRight` pelo fone com
ondas do rail público (`@case('uteis')` do `x-icone`), com traço 1,5 e `scale(0.975)` para a tinta
bater com o fone de **Contatos** (19,5 × 19,5 em caixa de 24; no rail a escala é 0,81), acabando
com a silhueta repetida no menu e no cartão do **Resumo da base**.

Na mesma data, todas as abas passaram a ter subtítulo: as cinco listas da base (Comarcas, Locais,
Unidades, Contatos, Telefones úteis) e a Visão geral ganharam o subtítulo que já existia em
Conferência, Histórico, Pedidos de acesso e Usuários — contagem do `getEloquentQuery()` do Resource
(o número da própria lista, no escopo de quem olhou) + o que a tela mostra: "divisão territorial do
estado", "Sede e fóruns, por comarca", "divisão de cada local", "telefone, WhatsApp, ramal e
e-mail" e "N números em N serviços"; a Visão geral descreve os três blocos. O grupo da sidebar
**Contatos** passou a **Canais** (o item **Contatos** continua), acabando com a repetição
"Contatos > Contatos"; a ordem Estrutura · Canais · Controle está em
`AdminPanelProvider::navigationGroups()` — grupo fora dessa lista cai depois de Controle.

No mesmo dia o topo do painel enxugou: as seis listas de recursos (Comarcas, Locais, Unidades,
Contatos, Telefones úteis, Usuários) perderam a trilha `Recurso › Listar` e o subtítulo de página —
a contagem com descrição virou legenda na faixa da busca (`legendaDaTabela()` +
`TablesRenderHook::TOOLBAR_START`; 16 px a partir de 1200 px e 14 px abaixo disso desde a revisão do
mesmo dia) —, a Visão geral perdeu o subtítulo que repetia os títulos dos
três blocos, e, para a tabela caber a 1366 px sem cortar a ação, Chave/CEP (Unidades, Locais),
Chave (Contatos) e Documento (Conferência) nascem ocultas em "Alternar colunas", a coluna de
ações fica presa à direita (`position: sticky`) e com os botões centralizados na célula
(`text-align: center`, `padding-inline: 12px`, `justify-content: center`), e as três colunas de
nome de Unidades (Unidade, Local e Unidade pai) quebram linha (`wrap()`) para o maior nome da
página não virar o min-content da tabela — os nomes de unidade passam de 80 caracteres e chegam a
160; Conferência, Histórico e
Pedidos de acesso também mostram o progresso da base como legenda na toolbar, sem subtítulo sob o
título. As colunas de dados seguem alinhadas à esquerda. Ver itens 36 a 39 de
`docs/v3-interface.md`.

No mesmo dia o arquivamento saiu das listas e, em seguida, do projeto inteiro: como não será usado,
a coluna **Arquivada em**/**Arquivado em** e o filtro **Arquivamento** saíram das tabelas de
**Comarcas**, **Locais** e **Unidades** (`ComarcasTable`, `LocaisTable`, `NosTable`) e depois as
colunas `arquivado_em`/`arquivado_por`/`arquivado_motivo` saíram de `comarcas`, `locais` e `nos`
pela migration `0001_01_01_000008_remover_arquivamento.php`; as regras públicas, os selects do
painel, a busca, os favoritos, o seeder e os testes perderam o filtro e os 404 por arquivamento, e
os cinco índices que eram parciais em `arquivado_em IS NULL` voltaram a ser totais. Ver itens 40 e
41 de `docs/v3-interface.md`.

**Papel único de escrita (29/12/2026):** `GESTOR_COMARCA` saiu (ADR-012): tinha a mesma autorização
de `EDITOR` desde 26/11 e o escopo sempre veio de `acessos`, então o segundo papel só duplicava
rótulo, badge e descrição. A migration `0001_01_01_000009_papel_unico_editor.php` converte contas
`GESTOR_COMARCA` em `EDITOR` mantendo os acessos e aperta o CHECK de `usuarios.papel` para
`ADMIN`/`EDITOR`/`DEMO`; `Usuario::PAPEIS`/`PAPEIS_ROTULOS`/`PAPEIS_DESCRICAO`, `UsuariosTable`,
`Historico::autorDe`, `UsuarioFactory` (sem `gestor()`) e os testes acompanham, e `PapelUnicoTest`
cobre a conversão e a recusa do papel extinto. Ver item 45 de `docs/v3-interface.md`.

**Estado em 24/12/2026:** o `/admin` entrou com Filament 5 no mesmo Laravel (ADR-011): login pelo
model `Usuario` (e-mail/senha, só `ativo`; `DEMO` lê, `ADMIN` escreve, `GESTOR_COMARCA`/`EDITOR`
pelo escopo; hoje papel único `EDITOR` — ADR-012) e cinco Resources (seis depois de Pedidos de acesso): **Comarcas** — listagem com
busca, edição sem criar nem apagar, consulta filtrada pelo escopo —, **Locais** (fórum ou Sede),
com listagem, busca, filtros de comarca e tipo e edição de nome, endereço, CEP, e-mail, observação
e ordem; nome único por comarca, chave/tipo/comarca só leitura —,
**Unidades** (o Resource `No`; unidades e setores do local), com listagem, busca, filtros de local
e tipo e edição de nome, tipo, endereço, CEP, observação e ordem; nome único entre irmãos do mesmo
local, chave/origem/local/pai só leitura —,
**Contatos**, com listagem, busca, filtros de local e tipo e edição de tipo, descrição, valor e
ordem; chave/local/unidade/procedência só leitura; o `valor` segue o CHECK da tabela (8 a 13 dígitos ou
máscara com X; e-mail com @ e domínio) e mudar valor ou tipo regrava `fonte` como `edição manual`
com a data de hoje, como no v2 — e
**Úteis** (catálogo global), com listagem, busca, filtro de tipo e edição de nome do serviço, tipo,
valor e ordem; chave e procedência só leitura; o formulário só oferece `Telefone` e `WhatsApp`
(os tipos do admin do v2) e valida o valor pela mesma regra numérica; mudar valor ou tipo regrava
a procedência como na edição do v2; como o catálogo não pertence a comarca, local ou unidade, só o
escopo total (ADMIN/DEMO) vê a lista — gestor e editor abrem vazia e recebem 404 na edição.
As regras 1–4 acima valem para os
próximos Resources. O grupo **Controle** já tem a **Conferência** (`/admin/conferencia`, fila de
reconferência na ordem do v2 — `conferido_em` nulo primeiro, `vigente_desde` mais antigo depois —,
com a ação `✓ Conferir` que grava `conferido_em`/`conferido_por` e `acao = conferir` no
`historico`) e o **Histórico** (`/admin/historico`, trilha do dado com autor, ação e o recorte
antes/depois, 180 dias); toda edição dos cinco Resources grava `acao = atualizar` pelo trait
`RegistraAlteracaoNoHistorico`. A página **Pedidos de acesso** (`/admin/pedidos`) é a fila de pedidos de acesso:
abre nos pendentes (filtros de situação e nível), lista solicitante com e-mail, nível, alvo, motivo,
decisão (autor e data) e motivo da recusa, e traz **Aprovar** — vincula o pedido ao usuário do
e-mail (pelo `usuario_id` quando o e-mail confere; sem conta, cria um `EDITOR` ativo com senha
aleatória) e concede o escopo pedido por `ConcederAcesso`; pedido sem `alvo_chave` (acesso amplo) só
liga a conta — e **Recusar** — motivo obrigatório, até 500 caracteres, gravado no pedido; só o ADMIN
ativo decide (`DiretorioPolicy::decidir`: o demo lê e as ações ficam desabilitadas), pedido já
decidido não se decide de novo e cada decisão deixa `auditoria` (`pedido.aprovado`/`pedido.recusado`)
além do rastro de `usuario.criado`/`acesso.concedido`. Os dois pedidos sintéticos da demo sobem pelo
`PedidoSeeder` (só com `pedidos` vazia; também no entrypoint), decisão de 11/12/2026. Em 25/12/2026 os formulários longos ganharam o **Salvar** fixo no rodapé e repetido no topo, e os
casos de escrita do v2 entraram em **Contatos** e **Úteis** (criar com chave sequencial, procedência
`criação manual` e `acao = criar`; remover com confirmação nomeando o que se apaga, `acao = remover`
e retrato em `antes`; escopo na Policy por `criarContato`/`criarUtil` e `delete`; Comarcas, Locais e
Nós seguem sem criar nem apagar). O **Controle** ganhou também a tela de **Usuários**
(`/admin/usuarios`): lista com busca por nome — por e-mail também para o ADMIN, enquanto o DEMO não
vê nem pesquisa e-mails —, filtros de papel e situação e contador de
contas no subtítulo; **Novo usuário** (`CriarUsuario`, com `ativo` opcional) e, na edição, nome,
e-mail (minúsculas, único sem caixa), papel, situação e **Nova senha** opcional (`DefinirSenha`),
sem apagar — a conta sai de circulação por **Ativo**; papel e situação da própria conta ficam
travados no formulário e no handler, `AlterarPapel`/`DefinirAtivo` recusam rebaixar ou desativar o
último ADMIN ativo, erro de domínio vira erro de campo na edição e cada passo grava `auditoria`
(`usuario.criado`/`usuario.atualizado`/`usuario.papel_alterado`/`usuario.ativo_alterado`/
`usuario.senha_definida`, nunca a senha ou o hash); `UsuarioPolicy` própria: qualquer usuário ativo
lê, só ADMIN ativo cria e edita. Com isso o checklist do item 6 fica completo. A
exceção de advisory do `openspout` (`PKSA-fzw3-cjhk-3239`, DoS de memória em ODS/XLSX atrás do
login, sem import/export de planilha exposto) foi removida em 26/12/2026 (#184): o openspout 4.33.1
corrigiu o advisory no 4.x, o lock subiu e o `composer audit` está limpo sem `ignore-id` (ADR-011,
revisado).

Em 28/12/2026 o **Painel de Controle** (`/admin`, hoje **Visão geral**) deixou de ser só o
cartão de boas-vindas (`AccountWidget`, removido) e virou **dashboard** em três blocos:
**Resumo da base** (`ResumoDaBase`, `StatsOverviewWidget`) — um cartão por lista do menu, com a
contagem do `getEloquentQuery` do próprio Resource (o número é o que a lista mostra ao abrir, no
escopo de quem olhou), rótulo/ícone/link do Resource e os Telefones úteis só para ADMIN/DEMO, que
são quem os lê; **Fila de trabalho** (`FilaDeTrabalho`) — a Conferência em percentual e os Pedidos
pendentes, com os textos de `Conferencia::numeros()`/`subtitulo()` e `Pedidos::numeros()`/
`subtitulo()`, extraídos das Pages para serem a fonte única do subtítulo e do cartão; **Últimas
mudanças** (`UltimasMudancas`, `TableWidget`) — as seis últimas linhas do `historico` (quando,
entidade, chave, ação, mudança inteira e autor legível) com o botão para a trilha. Os rótulos da
trilha (`ENTIDADES`, `ACOES`, `mudancaComoTexto()`, `autorLegivel()`) moraram da Page `Historico`
para o model `Historico`, consumidos pela aba e pelo widget; os três widgets nascem completos
(`$isLazyLoaded = false`).

A **Conferência** mostra a fila inteira ao admin; a ação `conferir` só habilita dentro do escopo
(decisão de 26/11). O `v3.0` não tem `POST /entrar`: o login é `/admin` do Filament; o teste do demo é
"sem `APP_DEMO` o usuário demo não existe ou não entra".

### 5.8 Tema e favoritos

**Tema.** Escuro é o padrão e não muda (decisão de 11/11). O claro é derivado dos mesmos tokens com as
mesmas medições — não é "inverter as cores". Regras:

1. O par `prefers-color-scheme` **não** decide sozinho: o padrão do produto é escuro mesmo em sistema claro.
   No painel `/admin` o seletor também tem só dois estados (claro e escuro), sem "sistema": em SO claro
   o "sistema" repetia o claro e reabria a porta para `prefers-color-scheme`; o escuro é o padrão
   (`defaultThemeMode(ThemeMode::Dark)`), e o claro segue dependendo de `ramal:tema` (28/12/2026).
2. A escolha do usuário ganha do padrão e persiste em `localStorage` (`ramal:tema`).
3. O controle só existe se o tema claro existir. Botão que não faz nada é pior que botão ausente.
4. O claro entra no `v3.0` (item 5) porque a topbar já nasce com o controle; medir os pares claros é
   parte do trabalho do componente, não um projeto à parte.
5. **Estado em 17/12/2026:** cumprido no `apps/web`, com o bloco `[data-theme="light"]` refeito depois
   de medir a tela (a paleta de 12/12 lavava a malha e o branco do painel sumia no fundo). Tokens:
   `--bg #edf1f5`, `--surface #fff`, `--text #101a24`, `--text-muted #455b70`, `--accent #0b6b62`,
   `--border #5e7690`, contorno da malha `#5f7a94` e preenchimento `#7d97b1` a 30% (→ `#cbd6e1`);
   `--hover-bg: color-mix(in srgb, var(--text) 8%, transparent)` é o véu único de hover (clareia no
   escuro, escurece no claro). O acento escurece no claro porque o turquesa do escuro (`#2dd4bf`) não
   passa em AA como texto sobre branco; o disco do mapa escapa por usar `--mapa-disco`. O script do
   `<head>` aplica `ramal:tema` antes do primeiro quadro e o alternador `.botao-tema` (com hover no
   véu neutro e tinta no acento, e dica que diz o estado em uso e a ação do
   clique) fica na topbar. Pares WCAG 2.1 AA medidos: texto sobre fundo 15,5:1; suave sobre fundo
   6,2:1; suave sobre branco 7,0:1; acento sobre fundo 5,6:1; branco sobre acento 6,4:1; borda de
   controle 4,7:1; contorno da malha 3,9:1 no fundo e 4,5:1 no branco; preenchimento da malha 1,30:1
   no claro (1,41:1 no escuro).
   **Dívida declarada:** o axe continua medindo só a tela escura — a coluna `light` do relatório aponta
   para o mesmo DOM. A prova de AA no claro é a conta dos pares, não o harness; rodar o axe com o tema
   trocado fica como pendência datada.

**Favoritos.** Híbrido, nesta ordem:

1. Visitante e demo: `localStorage` (`ramal:favoritos`), sem conta, sem escrita no banco. É o que faz o
   recurso existir no demo somente leitura. A lista guarda só o **código**; o nome, o tipo, a contagem e
   o destino vêm de um **índice do servidor** que cobre comarca, fórum e nó (979 entradas hoje, 155 KB
   crus / 21 KB gzip). O índice manda no nome: nome guardado no navegador fica velho depois de uma
   edição. No v3 isso vira um endpoint por código, não o índice inteiro.
2. Pessoal autenticado: sincroniza com a tabela `favoritos` (`usuario_id`, `chave` do nó, criado_em).
   A tabela e a sincronização entram depois do `v3.0`, junto com o favorito de conta; o demo não
   escreve no banco.
3. Ao entrar, o que estava no `localStorage` é oferecido para importar — nunca mesclado em silêncio.
4. Favorito é sempre de **nó** (local, unidade ou setor), nunca de contato: contato muda, nó permanece.

### 5.9 A unidade é o último nível (15/11, já no protótipo)

A unidade também é a **unidade de impressão**: a ficha sai inteira, com todos os setores abertos, mesmo
os que estavam recolhidos na tela. Setor recolhido é economia de rolagem; no papel, esconder dado é
defeito — quem imprime quer a lista completa para pendurar no balcão.

O setor **não tem tela**. A navegação termina na unidade, que mostra todos os seus setores e os
contatos de cada um na mesma página. Motivo medido no seed: 202 unidades têm filhos, com **mediana de
1,5 setor** por unidade e **mediana de 1 contato** por nó — clicar num setor quase sempre abre uma
tela com uma linha.

1. A página do local lista, nesta ordem: contatos pendurados direto no local (572 no seed) e depois os
   setores na ordem `ordem`, cada um como **seção com âncora** (`#UNI0027`).
2. Setor sem contato continua visível, com "sem canal cadastrado": ausência é informação e mostra onde
   falta levantar dado.
3. Unidade com mais de 8 seções abre com os **três primeiros** grupos e **uma** linha ao fim deles —
   "ver os outros N setores", no formato das linhas de unidades, com seta que gira e "mostrar os 3
   primeiros" quando aberta — nunca um clique por setor. Sem JS a linha não aparece (`x-cloak`) e os
   setores saem todos. O caso extremo é "Desembargadores", com 30 gabinetes (23 unidades passam de 6
   seções).
4. Busca, favorito e link direto apontam para `/local/{unidade}#{setor}`; a seção chega destacada e a
   página rola até ela. O payload da busca leva o `pai` do nó (já no protótipo, para o subtítulo).
5. A rota `/local/{setor}` não serve tela: responde **302** para `/local/{unidade}#{setor}`, então link antigo, favorito e resultado de busca antigo continuam caindo no lugar certo. Na migalha, o setor é texto, não nível.
6. **Todo cabeçalho de setor recolhe e reabre o próprio conteúdo** (15/11). O padrão é aberto: quem só
   quer ler não clica; o clique serve para compactar uma unidade grande, não como porta de entrada.
   O cabeçalho é alvo de toque inteiro (44 px, medido no celular), com `aria-expanded` e seta que gira.
   Recolher não esconde o setor nem a contagem — esconde só as linhas de contato.
   Desde 17/12/2026 os contatos do próprio local (fórum, sede, unidade) seguem a mesma regra no bloco
   que abre o painel: o cabeçalho recolhe as linhas, nunca a seção nem a contagem.
   Os "outros contatos" da ficha seguem a mesma regra, e o `.setor-corpo` da unidade lê o mesmo estado
   do botão para recolher de fato (17/12/2026).
7. Endereço e "copiar" são do local: só 18 dos 856 nós têm endereço próprio.

**No `apps/web` (fatia 3, passo 1, 10/12/2026):** `ObterLocal` + `LocalController` + `local.blade.php`
implementam os sete pontos — o 302 do 5 é o que fecha a navegação sem tela de setor. Medidas e
correções em `docs/medicao-do-mapa.md`, seção "Fatia 3, passo 1". Desde 18/12/2026 o seed grava
a ordem do catálogo em todos os contatos e a consulta não força mais o "Geral" ao topo.

---

## 6. Comparação: wireframe × imagens de referência

### 6.1 O que cada família faz melhor

| Critério | Wireframe navegável | Imagens de referência |
|---|---|---|
| Modelo de navegação | mapa + lista + drill-down no mesmo painel | mesma ideia, mas com 3 blocos competindo (rail, sidebar, painel) |
| Mapa como sistema | legenda, disco de densidade, dica com nome e contagem, estado de falha | mapa como fundo decorativo; sem chave, sem dica e sem zoom |
| Densidade real do dado | 1.802 contatos, Vitória 166, Cariacica 135 | contagens inventadas e exemplos plausíveis |
| Celular | folha de três alturas, alvos de 44 px | previsto no texto, não desenhado |
| Estados | 7, incluindo mapa fora do ar e município sem comarca | só o estado "selecionado" |
| Acabamento de produto | cru: sem topbar, sem marca | topbar, marca, busca, tema, "Gestão", toast |
| Painel | coluna simples, legível | cartões ricos, endereço, `+N canais`, favoritar/histórico |
| Administração | não existia | tela Filament completa |

### 6.2 O que entra no v3, de cada um

| Elemento | Origem | Decisão |
|---|---|---|
| Mapa protagonista, sem tiles, malha IBGE | wireframe | **entra** |
| Discos de densidade + legenda | wireframe | **entra** (com toggle) |
| Rótulos de comarca | wireframe | **sai** (17/11: 5 dos 6 rótulos tocavam disco alheio; o nome vem da dica do disco) |
| Folha inferior de três alturas | wireframe | **entra** |
| Estado "município sem comarca" + nota de ausência | wireframe | **entra**, com hachura |
| Estado de falha do mapa com lista utilizável | wireframe | **entra** |
| Tokens medidos, fontes OFL locais | wireframe | **entra** |
| Topbar com marca, busca central, tema, Gestão, selo | referências | **entra** |
| Rail único com rótulos | referências | **entra** (descartada a variante de rail duplo) |
| Migalhas em chips removíveis | referências | **entra** |
| Endereço do local + copiar | referências | **entra** (só onde há dado: 72/72 fóruns) |
| Linhas de canal com tipo + valor + copiar | as duas | **entra**, unificando: colunas no desktop, pílulas no celular |
| Toast "Copiado" | referências | **entra** |
| Inset "Grande Vitória" | referências | **entra** como navegação |
| Painel ≥94% opaco, largura fixa | referências + proposta | **entra** |
| Tela de gestão Filament | referências | **entra**, com as correções da 5.7 |
| Sidebar contextual ao lado do rail | referências | **sai** (duplica atalhos e espreme o mapa) |
| Glassmorphism/desfoque forte | referências | **sai** (legibilidade) |
| Rótulos "Balcão"/"Chefia" | referências | **sai** (não existem no dado) |
| Domínio/marca institucional, nome de pessoa, badge "3" | referências | **sai** (regra de identidade e de dado) |
| Favoritar/Histórico por setor | referências | **adia** (escopo, não visual) |

### 6.3 Veredito

O wireframe é o melhor **produto**; as imagens são o melhor **acabamento**. Nenhum dos dois serve
inteiro: o wireframe sem topbar e sem painel rico parece protótipo; as imagens sem estados, sem rótulos
e com dados inventados parecem apresentação. O que vale é a fusão da tabela 6.2 — e é ela que o `v3.0`
implementa.

---

## 7. Conteúdo e semântica de dado

| Situação | Regra de tela |
|---|---|
| Comarca com polígono | seleção por preenchimento + contorno |
| Município sem comarca | hachura + "sem comarca declarada" + código IBGE; nunca dizer qual comarca atende |
| Sede | entrada fixa na lista, sem polígono, marcada como estrutura central |
| Contato sem nó | aparece no local, não some |
| Contato sem data de vigência | sem selo; nunca "atualizado hoje" |
| Endereço ausente | linha não aparece (não vira "—") |
| `desc` preenchida | mostrada como descrição do canal; sem inventar "Balcão" |
| Contagem total | "69 comarcas e a estrutura central · 1.802 contatos" (nunca somar 70) |

---

## 8. Acessibilidade, desempenho e limites

- Só contrastes medidos (seção 5.2). Não afirmar "acessível" nem "WCAG AA" como selo.
- Navegação por teclado: lista e busca são caminho completo, sem depender do mapa.
- `prefers-reduced-motion` respeitado; transições ≤ 150 ms; sem parallax.
- Orçamento: primeira carga do mapa ≤ 250 KB (GeoJSON atual 154 KB), sem requisição externa nenhuma.
- Limite conhecido: sem tiles não há busca por endereço geográfico nem zoom de rua — o mapa é de
  comarcas, não de logradouros. Está dito na interface? Não; fica no README e no ADR.

---

## 9. Roteiro

### `v3.0` — o marco que fecha

| # | Entrega | Critério de pronto |
|---|---|---|
| 1 | ~~Esqueleto Laravel 13 + PHP 8.4, Docker, Pint, Pest, CI (lint + testes)~~ — **entregue em 25/11/2026** (PR #35, `a221400`) | `pest` verde no CI — **cumprido**: quatro jobs verdes e required no ruleset (Docker versionado, build não exercitado) |
| 2 | Migrações do `db/schema.sql` (FKs e CHECK reais) + carga do seed do v2 (sem `fonte`/`vigente_desde` até o D-3 — ver §13 F-2) | seed idempotente, contagens conferidas |
| 3 | Policies de escopo por nó + testes de Policy sem HTTP | paridade dos 36 casos do v2 em `docs/paridade-testes-v2.md`; `ADMIN` ∨ escopo (`EDITOR`; `GESTOR_COMARCA` extinto pelo ADR-012 em 29/12/2026), `DEMO` só lê; nenhum teste depende de rota do Filament |
| 4 | API `/api/v1` só leitura + testes de contrato | rotas do contrato respondendo |
| 5 | **Issue #75** — consulta pública: topbar, rail, mapa, painel, 7 estados, celular, tema escuro e claro (stack da consulta: **Blade + Alpine**, decidido em 10/12/2026; o protótipo é Blade + Alpine) | estados 1–7 navegáveis com dado real; os dois temas medidos |
| 6 | Admin Filament: CRUD, pedidos, aprovação, histórico — **entregue em 25/12/2026** (`/admin` + login + Comarcas + Locais + Unidades + Contatos + Úteis + Usuários + Conferência + Histórico + Pedidos de acesso; formulários longos e escrita de Contatos/Úteis desde 25/12/2026; sem criar/apagar em Comarcas, Locais, Unidades e Usuários; a **Visão geral** virou dashboard em 28/12/2026) | editar contato muda o histórico — **cumprido** (`RegistraAlteracaoNoHistorico` + `PainelHistoricoTest`) |
| 7 | Deploy Render + Neon, README com quadro de estado, ADR-010 | URL viva e `/up` sem banco |

O item 3 não porta o `test_regras` inteiro: dos 20 casos, 3 são de escopo, 7 são do fluxo de pedidos
por HTTP (item 6) e 3 exigem `motivo_recusa`; a tabela de paridade dos 36 casos está em
`docs/paridade-testes-v2.md`.

Fora dos sete itens, a **ideia 01 do backlog** (mapa por CEP, #5, PR #90) entrou em 11/12/2026: `/?cep=`
ordena as comarcas pela distância em linha reta até o fórum, desenha o ponto de partida no mapa e
declara a precisão (`endereco`/`cep`/`municipio`/`manual`). `locais_geo` virou a 9ª tabela do baseline,
com 6 invariantes novas (76 PASS no host). Em 17/12/2026 a cascata do `db/geocodificar.py --melhorar`
(Photon pelo nome, Photon/Nominatim pelo endereço, BrasilAPI pelo CEP, só dentro do município) deixou
**73 de 73 locais com coordenada**, todos em nível de endereço (72 fóruns e a Sede; desde a
rodada 2 de 17/12/2026, o fórum de Águia Branca saiu de `manual` para `photon/rua`, e o de Vitória
foi reancorado na Avenida Fernando Ferrari, 1000, com o CEP corrigido para 29066-380); a tela
continua sem prometer distância de rua.

Depois do `v3.0`: exportação CSV (fila `sync`), favoritos com conta (sincronização do `localStorage`),
notificações.

### Ordem de trabalho nas primeiras sessões

1. Esqueleto + migrações + seed (itens 1–2): é onde o plano pode falhar rápido.
2. Policies e API (itens 3–4): fecha o contrato antes de desenhar tela.
3. UI pública (item 5): só então a direção do wireframe é implementada no `apps/web` — o protótipo é
   régua, não código, e o markup dele não é promovido.
4. Deploy (item 7) antes do admin (item 6): o deploy é o único passo que depende de conta externa
   (Neon e Render) e a URL pública nasce com a Direção A já montada, em vez de subir um esqueleto
   provisório. O admin entra depois, sobre uma aplicação que já está no ar.

### Decisões de 10/12/2026 (ordem e stack da consulta)

- **Item 5 antes do item 7.** A UI não depende de conta, de Filament nem do D-3; o deploy depende do
  login do responsável no Neon e no Render. Inverter a fila troca "primeiro deploy cedo" por
  "primeiro deploy já com a identidade definitiva" — a crítica registrada na #75 ("cumprido só no
  papel") só se resolve se a URL pública nascer com a Direção A.
- **Consulta pública em Blade + Alpine**, com o Livewire restrito ao admin do item 6: o
  comportamento dos sete estados já foi provado no protótipo, e o painel de 424 px precisa de
  interação local (abas, filtros, folha) sem ida ao servidor.
- **Rail definitivo com seis destinos** — Comarcas · Sede · Telefones · Úteis · Ramais · Favoritos —, com
  Gestão no pé e as três listagens por canal em abas dentro de Telefones, mantendo o rótulo do F-11.
  A decisão de 10/12/2026 tinha cinco destinos; **Úteis ganhou item próprio em 15/12/2026**, logo
  abaixo de Telefones: o rótulo "Telefones" não anunciava a aba Úteis, e a lista de números de apoio
  só aparecia no atalho do fim do painel de Comarcas, depois das 69 comarcas. `/uteis` passa a acender
  "Úteis" (Telefones acende só em `canal.*`).
- (**Revisão de 18/12/2026:** as telas de Telefones/WhatsApp/E-mails e de Ramais saíram do rail e do
  código; ficaram **quatro destinos** — Comarcas · Sede · Úteis · Favoritos — e as **folhas A4** das
  listagens, alcançadas pelo bloco "Folhas para imprimir" em `/uteis`. `GET /api/v1/contatos` fica.)
- (**Revisão de 19/12/2026:** o bloco "Folhas para imprimir" saiu de `/uteis` e as folhas A4 ganharam
  o destino **Listas** (`/listas`) no rail; **no mesmo dia** `/listas`, as quatro folhas globais e as
  rotas `*/impressao` foram retiradas, o rail voltou a **quatro destinos** — Comarcas · Sede · Úteis ·
  Favoritos — e a escolha de canal passou para o menu do botão "Imprimir/Salvar PDF" de cada local,
  com `?imprimir=<canal>` recortando a mesma ficha A4 e `afterprint` limpando a URL. A busca inversa
  ("quem é o ramal 1234?") é respondida por `/busca`.)

### Decisão de 11/12/2026 (admin na demo, depois do deploy)

- **A ordem fica: deploy (item 7) → admin (item 6).** Não é impedimento técnico — nada no admin
  depende do deploy, nem o contrário; é prioridade. A candidatura só existe com a v3 no ar (limite
  31/01/2027), o admin não é vitrine para quem tem 30 s, e o primeiro deploy fica mais barato com a
  superfície atual do que com Filament, `/admin` autenticado e mais rotas dentro da imagem.
- **O admin entra na demo em três peças**, em ordem de custo: (1) `/admin` real, com conta `demo` no
  papel `DEMO` — a Policy do item 3 já diz que `DEMO` só lê, então o visitante vê telas, histórico e
  fluxo sem poder alterar; (2) as Solicitações sobem com pedidos sintéticos, para a tela não nascer
  vazia; (3) a escrita demonstrada por **screencast de 60–90 s, legendado e sem voz** — criar
  contato, editar e ver o histórico mudar.
- **Nunca credencial de escrita publicada**, e o README não promete "CRUD completo" antes de
  `/admin` e `/admin/login` entrarem em `PAGINAS` (axe + alvo de toque de 44 px), como as 16 rotas
  públicas.
- **D-1 resolvida em 24/12/2026:** login e-mail/senha do Filament no model `Usuario` (só `ativo`
  entra; `DEMO` lê, `ADMIN` escreve; `GESTOR_COMARCA`/`EDITOR` pelo escopo — hoje só `EDITOR`,
  ADR-012); o item 6 fechou em
  25/12/2026 e, desde 27/12/2026, a credencial do perfil `DEMO` é publicada no README para o
  recrutador explorar o painel — a conta `ADMIN` segue fora do repositório.

---

## 10. Riscos

| Risco | Efeito | Mitigação |
|---|---|---|
| Versões novas (Laravel 13, Filament 5) com plugin incompatível | retrabalho no item 1 | nenhum plugin fora do núcleo; travar versões no `composer.lock` |
| Seed sem `fonte`/`vigente_desde` | procedência some do demo | exportar do banco do v2, não do JSON |
| Mapa sem tiles não é mapa de rua | expectativa errada do visitante | texto curto na interface e no README |
| Partida a frio (Render + Neon) | 30–60 s no primeiro acesso | estado "carregando" desenhado; nada de keep-alive |
| Nome "Ramal" é palavra usada por softphones | confusão de categoria | nome e wordmark são nossos; INPI antes do item 5; alternativas registradas (Prumo, Fio) |
| Material de referência com marca institucional | problema de identidade e de imagem | varredura no seed, nas capturas e no código antes do deploy |
| Escopo crescente (favoritos, exportação, notificações) | `v3.0` não fecha | eles estão fora do marco, de propósito |

---

## 11. Decisões confirmadas em 14 e 15/11

| # | Pergunta | Decisão | Efeito no plano |
|---|---|---|---|
| 1 | Nome | **Ramal**, com a ressalva de colisão em softphones e as alternativas registradas | topbar e wordmark seguem "Ramal"; checagem de INPI antes do item 5 |
| 2 | Procedência no `v3.0` | **entra** (confirmado em 15/11): selo no contato e fila "Reconferir" | item 2 exporta `fonte`/`vigente_desde`; item 5 desenha o selo e a fila |
| 3 | Favoritos | **híbrido**: `localStorage` no demo; a tabela `favoritos` entra com a sincronização, depois do `v3.0` | seção 5.8 |
| 4 | Tema | **escuro é o padrão**, claro com alternador de verdade | item 5 mede os dois temas |

Ainda em aberto (nada disso bloqueia o começo):

1. **INPI e domínio do nome** — checar antes do item 5. Só DNS e presença de categoria foram verificados.
2. **Nome do repositório público** — `diretorio-contatos-v3` (série) ou `ramal` (produto). Recomendação
   na resposta de 15/11: manter a série no repositório e usar "Ramal" como nome do produto.

## 12. Decisões adiadas para o início do v3 (15/11)

O plano fecha o que basta para começar — itens 1, 2 e 5 têm decisão e critério de pronto. O que segue
fica **deliberadamente aberto** e só se decide quando o v3 começar de fato: a prioridade agora é o
deploy do v2.

| # | Pendência | Por que não agora | Encaminhamento já pensado |
|---|---|---|---|
| D-1 | **Login do admin (Filament)**: e-mail/senha, OAuth ou usuário semeado; e o que o visitante vê ao clicar em "Gestão" | **Resolvida em 24/12/2026** — o item 6 entrou pelo `/admin` (login + Comarcas) | e-mail/senha do Filament no model `Usuario`: `demo` vê tudo e não escreve, `admin` escreve, `gestor`/`editor` pelo escopo; credencial do `DEMO` publicada no README em 27/12/2026 e a do `ADMIN` fora do repositório |
| D-2 | **Gate de marca institucional**: teste que falhe ao achar domínio, sigla do tribunal ou nome de pessoa | é execução, não decisão de arquitetura | Pest (ou `ramal:auditar`) varrendo seed, `resources/views`, `README` e `docs/` |
| D-3 | **Contrato do seed**: script versionado que exporta do `contatos.db` do v2 e confere números | depende do v2 estar congelado depois do deploy | 1.802 contatos · 69 comarcas + estrutura central · 444 ramais · 329 com procedência (43 + 286) · 78 municípios · 9 sem comarca |
| D-4 | **Neon free**: conexão *pooled* e suspensão por inatividade | só morde no item 7 | usar a pooled no `DB_URL`; o estado "carregando" cobre o cold start duplo |
| D-5 | **Seed × edição**: no Neon o banco persiste, ao contrário do Render free do v2 | só morde depois do primeiro deploy | seed roda só com base vazia; o que for editado no admin sobrevive ao deploy |

Decisões de **interface** herdadas da revisão externa do wireframe (16/11) não entram nesta tabela: elas
dependem de ter a tela na frente, então estão na §13 como **F-5 a F-12**. Nenhuma delas muda arquitetura.

## 13. Fila de retomada do v3 (anotada em 15/11)

Ideias aprovadas para depois do deploy do v2 e do gate do v2. Nenhuma entra agora; a ordem abaixo é a
de execução sugerida, não a de valor.

| # | Ideia | Por que | Custo |
|---|---|---|---|
| F-1 | **Índice reverso de ramais** (`/ramais`) | o produto é organizado por lugar, mas a pergunta do balcão é "quem é o ramal 1234?". Lista dos 444 ramais, imprimível; desde 19/12/2026 a folha sai em ordem do catálogo, em duas colunas (lugar à esquerda, ramal à direita). **Tela nova**: entra na §5.5 e no escopo do v3, não é acabamento | baixo: uma rota, uma view, item no índice — **aplicado em 25/11/2026** (issue #7): `ListarRamais`, view própria, 6 testes de feature, 17 páginas A4; **tela e busca por prefixo saíram em 18/12/2026** — ficou a folha A4 em `/ramais/impressao` (21 páginas); **folha global removida em 19/12/2026** com `/listas` — a pergunta inversa é respondida por `/busca` e os ramais de um local saem na ficha filtrada do botão Imprimir/Salvar PDF |
| F-2 | **Selo de procedência no contato** | "ofício de março/2024 · desde 03/2024" ao lado do canal: o diferencial do v2 que o wireframe perdeu, porque o `seed_mascarado.json` não tem `fonte`/`vigente_desde`. Depende do **export do seed** (D-3) | baixo depois do seed |
| F-3 | **`Ctrl K` como paleta de verdade** | hoje o atalho só foca o campo. Paleta com resultados agrupados (comarcas, unidades, setores, contatos), ↑↓ e Enter, destino já com âncora | médio (~150 linhas de JS) |
| F-4 | **Página "v1 → v2 → v3"** | uma captura por versão, os números de cada uma e a decisão que a definiu. Serve à candidatura: mostra arco, não três repositórios soltos | baixo, e vive nos docs |
| F-5 | **Largura do painel com a lista aberta** (424 × 520 px) | a revisão externa de 16/11 propôs 520 px a partir da comarca. A medição diz que o mapa é limitado pela altura, então 520 **não** encolhe o mapa — mas estica as linhas de leitura. Com o valor de contato quebrando em duas linhas (feito no bloco A), o corte que motivava a proposta sumiu | baixo — **decidido em 20/11/2026: mantém 424 px** (520 não encolhe o mapa, que é limitado pela altura, e só alonga a linha de leitura) |
| F-6 | **Busca multitermo** | hoje `Diretorio::busca()` compara o termo inteiro (`str_contains`): “1 vara civel vitoria” e “cartorio vitoria” não acham nada, porque a frase não existe. Tokens com AND, um `ILIKE` por palavra sobre `busca_texto`. É a única pendência que muda **comportamento**, não aparência — entra junto com a busca da v3, não como polimento | baixo no protótipo, médio no SQL/índice |
| F-7 | **Cabeçalhos “Grande Vitória” e “Interior”** | a ordem da lista não é acidente: são as 7 da RMGV e depois o interior alfabético, herdadas do catálogo. O problema é não estar declarado. Dois cabeçalhos fixos + cabeçalho de colunas fixo; a ordem não muda (decisão de 15/11) | baixo — **aplicado em 19/11/2026** (rodada 6) |
| F-8 | **Formato único de telefone na exibição** | o seed tem três grafias (`(27) 3145 XXXX`, `(27) 3232. XXXX`, `(27) 3145-XXXX`). Normalizar separador **não** completa dígito (o mascaramento fica), mas toca a regra “mostra o valor como está” — decidir junto da normalização do seed | baixo |
| F-9 | **Anatomia da linha de contato: rótulo antes do valor** | a pessoa procura “Recepção”, não “(27) 3145-XXXX”, e hoje o rótulo está embaixo, em 11 px. Inverte a linha de `valor / tipo · desc` para `rótulo / valor`, e tira o tile de ícone (o tipo já está no formato). Mesma anatomia da lista de Úteis | baixo — **descartado em 20/11/2026** por medição: 843 de 1.807 contatos não têm `desc`, então valor-primeiro fica |
| F-10 | **Reconferência por local, com progresso** | agrupar por local, contador “12 de 329 conferidos”, aba “sem documento · 1.478” e “✓ Conferi” por local. No v3 isso é **Filament**, não Blade — não investir no protótipo | médio (2–3 dias com escrita) |
| F-11 | **“Úteis” → “Telefones” no rail** | “Úteis” é adjetivo sem substantivo; “Telefones” nomeia. Um minuto de mudança, mas mexe em nome de destino decidido em 15/11 — por isso é decisão, não acabamento | mínimo — **aplicado em 19/11/2026** (“Telefones”, 43,61 px em 51) |
| F-12 | **Conferir no seed um e-mail em dois níveis** | a revisão de 16/11 apontou o mesmo endereço como contato direto da comarca (pág. 3) e dentro do 3º Juizado (pág. 5): “uma das duas mente”. Se for o mesmo registro contado em dois níveis, é erro de dado — e a consulta pública herda | baixo, e é conferência de dado |

**Status em 20/11/2026:** F-7 e F-11 foram aplicados na rodada 6 (19/11), F-9 foi descartado por
medição (valor-primeiro vence: 838 de 1.802 contatos não têm `desc`) e **F-5 foi decidido: o painel
fica em 424 px**. **Em 25/11/2026 a F-1 foi aplicada** (issue #7: `/ramais`, 444 ramais, busca por
prefixo e folha A4); **em 18/12/2026 a tela e a busca saíram do rail** — ficou a folha A4 em
`/ramais/impressao`. Nenhuma decisão de interface da §13 segue aberta; F-6, F-8 e F-12 entram com a v3
e F-10 pertence ao Filament. F-2…F-4 continuam na fila de retomada, depois do deploy do v2.

**Nota de 09/12/2026 — o card do v2 fica como está, fora desta anatomia.** O card de contato do v2
mostra `tipo` (e `desc`, quando existe) à esquerda e o valor com as quatro ações à direita
(`frontend/public.js`, `.fc-contato-main` / `.fc-contato-side`) — o inverso da anatomia que o
wireframe fixou: **valor primeiro**, com `tipo · desc` abaixo e copiar/chevron à direita. Decisão de
09/12/2026: **não se alinha o v2**. Ele está congelado (`README.md`, *Relação com as versões
anteriores*) e o v3 não herda esse cartão; o "tipo à direita" do §5.5 é a **ficha A4 impressa**, não o
card de tela. Fica registrado como diferença de geração, não como pendência.

### Testes a escrever quando a primeira rota Laravel existir (anotado em 17/11)

Nada disso se escreve antes da primeira rota: quando a nota foi feita (17/11), o v3 tinha 45
invariantes de schema, 20 de carga, 5 de plano e 33 casos de autoteste do scanner, e nenhuma linha de
aplicação além das migrations de banco. Hoje a primeira rota e a suíte Pest já existem (19 casos em
25/11), então estes testes passam a entrar por issue, não por bloco. A ordem abaixo é de custo, não
de valor.

| # | Teste | Por que | Custo |
|---|---|---|---|
| F-13 | **Payload por rota** (`/`, `/comarca/{chave}`, `/local/{chave}`, busca) | afirmar o shape contra `docs/paridade/esperado.json` — o fixture é o contrato congelado e é o que impede mudar a leitura que o usuário conhece. Assertar JSON, nunca HTML | baixo: um por rota |
| F-14 | **Escrita contra Postgres no CI** | constraint e `norm_texto` só valem se o app passar por elas: Eloquent grava `fonte` livre e o teste de DDL não vê. Feature test de escrita no *service container* `postgres:16` do job `ddl`, **nunca SQLite** | baixo–médio: mexer no job |
| F-15 | **Portar os 9 testes de procedência do v2** | `fonte`/`vigente_desde`, edição manual e herança — o v2 já pagou o custo de descobrir os casos | baixo: porta direta |
| F-16 | **Smoke de console (Playwright)** | `pageerror === 0` nas rotas principais em 1440×900 e 390×844: é a sonda que expôs o `@js` em atributo e o único teste de UI que paga antes de a UI estabilizar | baixo |
| F-17 | **RBAC e escopo** | Reconfirmar por papel, export autorizado, escopo por local — quando o Filament entrar | médio |

Não valem: unitário de helper sem regra, snapshot de HTML (quebra a cada classe) e qualquer teste do
protótipo em `IDEIAS PARA O V3/` (não versionado, camada de dados descartada).

O estado de cada um — e a matriz requisito → teste → invariante que faltava — está em
`docs/plano-de-testes.md`, fechado com a issue #10 em 11/12/2026: F-13 e F-15 cobertos em parte,
F-17 coberto na Policy (falta a camada de rota), F-14 e F-16 abertos por falta de escrita e de alvo
versionado, respectivamente.

---

## 14. Critérios para encerrar o planejamento

O planejamento se encerra quando os quatro artefatos existirem e não se contradisserem. Estado em
20/11/2026:

| Artefato | Onde | Estado |
|---|---|---|
| Arquitetura: stack, serviço único, Neon, ADRs 008/009/010, DDL | `arquitetura-v3.md`, `adr-*.md`, §3 deste plano | **fechado** (10–14/11) |
| Sistema visual: tokens, geometria de desktop e celular, componentes, mapa, admin | §5, `identidade-visual.md` | **fechado** (14–15/11) |
| Direção visual escolhida | Direção A — mapa protagonista | **fechado** (16/11) |
| Protótipo: 15 telas em Laravel + Blade/Alpine/Leaflet (desktop, celular e a ficha A4) | `"IDEIAS PARA O V3"/wireframe`, PDF `wireframe-v3-telas.pdf` | **fechado em conteúdo** (20/11: a rodada 6 aplicou a revisão da 5 e os três pedidos do dono — F-7 e F-11 junto; a rodada 7 varreu os sete estados sem mudar uma linha de código; PDF de 16 páginas) |

O único item do protótipo sem prova é Safari/iOS: o WebKit não abre neste host (faltam
`libgstreamer-plugins-bad1.0-0` e `libavif16`), então é pendência de ambiente, não de produto.

**Planejamento declarado encerrado em 20/11/2026, por decisão do Enzo.** A ordem a partir daqui é
terminar e publicar o v2, e só então começar o `v3.0` pelo item 1 (esqueleto) — a UI é o item 5 e não
bloqueia os quatro primeiros.

O que **não** é pendência de planejamento, e sim trabalho do `v3.0` item 5:

- legenda no celular (adiada por decisão; quando entrar, as amostras usam `raioDe`);
- toque com folha `cheia` (hoje seleciona sem dica) e o caso do pino colado na borda com `meia`;
- ~~medir os pares do tema claro~~ — feito em 12/12/2026 (fatia 4, §5.8 item 5); o axe com o tema
  trocado foi medido em 22/12/2026 (11 telas × 2 temas, 0 violações; os 13 pares de tokens também
  ficaram no gate).

Regra de saída: **o planejamento pode ser declarado encerrado quando a rodada 4 de revisão voltar sem
achado estrutural** (arquitetura, vocabulário, hierarquia de tela). Achado de detalhe — espaçamento,
texto, estado — se resolve dentro do item 5, com o protótipo como referência, e não reabre o
planejamento. **A condição foi cumprida em 18/11**: a rodada 4 voltou sem achado estrutural — o que
sobrava era a dica do 1º toque saindo da tela pela esquerda, resolvida no mesmo dia — e as rodadas 5–7
só produziram detalhe e evidência (realce de hover preso no toque, alvo do toque entre discos, os sete
estados). Os itens 1–4 do `v3.0` (esqueleto, migrações, policies, API) podem começar: nenhum deles
depende de UI.

## Anexo A — ADR-010 (registrado em `docs/adr-010-backend-unico-em-laravel.md`; o texto abaixo é cópia)

```markdown
# ADR-010: Backend único em Laravel, sem serviço FastAPI

- Status: Aceito
- Data: 2026-11-14
- Substitui: ADR-008 (na parte do serviço FastAPI) e o marco "v4"

## Contexto
A versão anterior (Python, biblioteca padrão e SQLite) validou o contrato de rotas, o modelo de dados e
a suíte de testes. Havia um plano de extrair, depois do Laravel, um segundo serviço em FastAPI para
importação com limpeza de texto, deduplicação e busca fonética. O diretório tem cerca de 1,8 mil
contatos, poucas escritas, um único mantenedor e hospedagem gratuita com partida a frio.

## Decisão
Um único aplicativo Laravel (monólito modular, módulos `Directory` e `Access`). Não há serviço Python
nesta versão. Uma API JSON de leitura (`/api/v1`) é exposta pelo próprio Laravel sobre as mesmas classes
de serviço usadas pela interface.

## Motivos
- Sem candidato de extração medido: as três funções previstas rodam em PostgreSQL e PHP nesta escala.
- Regras de escopo, validação e serialização não ficam duplicadas em duas linguagens.
- Cada serviço adicional em hospedagem gratuita soma outra partida a frio.
- Um repositório, um pipeline de testes, uma camada de autenticação e de auditoria.

## Consequências
- Positivas: menos peças móveis, deploy simples, regras num lugar só.
- Negativas: sem o ecossistema Python para limpeza de texto e similaridade; se importação em lote com
  correção de codificação virar requisito, avaliar equivalentes em PHP ou uma ferramenta de linha de
  comando separada.

## Quando revisitar
Só diante de um requisito medido que PHP e PostgreSQL não atendam, capaz de rodar fora do ciclo de
requisição. As fronteiras entre `Directory` e `Access` e o uso de `chave` como chave lógica mantêm uma
extração possível.
```

## Anexo B — documentos que precisam de ajuste quando o v3 começar

| Arquivo | Ajuste |
|---|---|
| `docs/adr-008-v3-um-servico-e-fastapi-na-v4.md` | marcar como substituído pelo ADR-010 na parte do FastAPI — **feito em 25/11/2026** |
| `docs/adr-009-um-repo-para-v3-e-v4.md` | registrar que a v4 fica adiada/indefinida, sem segundo deployável — **feito em 25/11/2026** |
| `db/schema.sql` (cabeçalho) | remover a menção à v4/FastAPI como motivo do DDL — **feito em 25/11/2026** |
| `README.md`, `docs/arquitetura-v3.md`, `db/README.md` | notas de status: um deployável, v4 adiada — **feito em 25/11/2026** |
| `docs/identidade-visual.md` | acrescentar topbar, rail e painel fixo; manter paleta — **item 5** |
| `docs/v3-interface.md` | nota de status no topo apontando a §5; corpo fica como registro de 11–12/11 — **feito em 25/11/2026** |
| `docs/backlog-ideias.md` | mover para "adiado" o que a seção 9 deixa fora do `v3.0` — **nota de status em 25/11; itens v4 ficam congelados** |
| `IDEIAS PARA O V3/` | ficar **fora** do repositório público: contém PDFs e imagens com marca institucional — **feito** (`.gitignore`) |

## Anexo C — o wireframe como especificação viva (revisão 27/11)

O protótipo em `IDEIAS PARA O V3/wireframe/` **não é descartável como referência**: ele já está na
stack do v3 (Laravel + Blade + Alpine + Vite + Leaflet), então o que foi validado ali vira **regra de
implementação**, não código. A **direção** é implementada no `apps/web`; o markup não é promovido
(decisão de 26/11, no marco `31c39c1e`) — o que se copia é a medida, não o arquivo. A partilha é:

| Peça | Destino | Regra |
|---|---|---|
| `resources/css/app.css` | **referência** | tokens `--color-*` e `--mapa-*`, `.topbar`, `.rail`, `.painel`, `.folha`, `.selo`, estados de foco: a régua do tema. O CSS do v3 é escrito no `apps/web` contra esses valores, sem copiar a folha |
| Fontsource (`Space Grotesk`, `JetBrains Mono`, OFL 1.1) | **referência** | mesmas famílias e versões no build do `apps/web`; nenhuma fonte de CDN |
| `resources/js/mapa.js` | **referência de comportamento** | Leaflet sem tiles, cores por CSS var, hachura de sem-comarca, discos de densidade, inset da Grande Vitória e `enquadrar()` são regras a reproduzir e medir; o arquivo não é promovido |
| `layouts/app.blade.php` | **referência de estrutura** | a moldura (topbar, rail, inset, `data-theme`) orienta o layout do v3; a marcação é reescrita no `apps/web` |
| `x-icone`, `x-selo`, `x-busca` | **referência de estrutura** | os componentes do v3 têm o mesmo papel; `x-selo` recebe `fonte`/`vigente_desde` do banco. Marcação reescrita, não copiada |
| telas `painel/*.blade.php` | **referência de estrutura** | a marcação orienta a implementação; não é copiada porque os dados vêm de Eloquent com paginação |
| `app/Support/Diretorio.php` | **descartado** | lê `seed.json` em memória; vira repositório Eloquent sobre `comarcas`/`locais`/`nos`/`contatos` |
| `app/Http/Controllers/PainelController.php` | **descartado** | arrays estáticos; vira controller com queries e paginação |
| `data/seed.json` | **descartado como fonte** | o seed do v3 é exportado do SQLite do v2 com `fonte` + `vigente_desde` |
| botão "Gestão", atalho `Ctrl K`, avisos de "fora do protótipo" | **descartado** | placeholders de demonstração |

**Revisão de 27/11/2026:** a coluna dizia "aproveitado" para CSS, fontes, `mapa.js`, layout e
componentes, o que lia como autorização para copiar arquivo — o oposto da decisão de 26/11. A
partilha agora é de **medida e comportamento**; nenhum arquivo do protótipo é promovido ao `apps/web`.

Régua de enquadramento medida (para o v3 não regredir): o mapa enquadra no **retângulo livre** — rail
(64 px) + 28 px à esquerda, painel + 28 px à direita, 28 px em cima e embaixo —, nunca no container
inteiro; zoom é o maior múltiplo de 0,25 que cabe, aplicado **sem animação** no primeiro quadro
(animar o `setView` inicial fazia o mapa ficar no zoom 7 e saltar depois); legenda (base direita) e
inset (base esquerda) entram como **obstáculo**: o recorte desliza para o lado oposto ao obstáculo,
com 12 px de folga, e nunca fica sob eles. Resultado medido: home **8,25** (estado com 479 × 783 px,
margens 198/152 px), comarca **12,5**, celular **6,75**; município com extensão < 0,6° ganha
`pad(0.14)` para não perder o contexto dos vizinhos.

Duas regras de tela que o protótipo fixou: `/municipio/{ibge}` **redireciona** para a comarca quando
ela existe — "sem comarca" é só para os 9 municípios que realmente não têm registro (Brejetuba,
Divino de São Lourenço, Governador Lindenberg, Irupi, Ponto Belo, São Roque do Canaã, Sooretama,
Vila Pavão, Vila Valério); e o município focado mantém a **hachura** mesmo quando selecionado, com
contorno tracejado em accent — cor sólida de seleção apagava justamente o estado que a tela explica.

Hierarquia de conteúdo: na tela de **contato** o título é a **unidade** (com link), o rótulo é
`tipo · descrição` e o setor, quando há, vem numa linha própria com a âncora dele (14/12/2026) —
e só então o valor em destaque — o valor é o que se copia, não quem é; e-mail usa
1,0625 rem (cabe em uma linha nos 390 px) enquanto telefone fica em 1,25 rem. Na **busca**, o
subtítulo do resultado é `unidade de origem · comarca` — repetir "Cartório" em 84 linhas não
distingue nada, e o contexto é o que a pessoa usa para escolher.

**Implementado em 11/12/2026 (fatia 3, passo 2):** `/contato/{chave}` está na `main` com essa
hierarquia — a unidade é o título e o link do "voltar" segue o **dono** do contato (unidade com a
âncora do setor, fórum ou estrutura central), nunca o histórico do navegador. As medidas estão em
`docs/medicao-do-mapa.md`, seção "Fatia 3, passo 2".

**Implementado em 11/12/2026 (fatia 3, passo 3):** `/busca` está na `main` com essa hierarquia — o
`contexto` é a origem (unidade pai no setor, unidade do contato, sempre com a comarca) e o número vira
título só na linha de contato e de telefone útil. O painel tem campo com rótulo visível e botão,
`Ctrl/⌘ K` como atalho, grupos na ordem fixa com contagem rotulada, `total` como número de destaque,
corte de 20 anunciado (substituído pela paginação em 16/12/2026, ver abaixo) e a expansão ("Também buscando: …") visível. Cada linha abre a tela que já
existe — e o telefone útil disca quando o valor não está mascarado. Sem medida nova de mapa: a
geometria é a mesma das fatias anteriores; a página entra no harness de acessibilidade
(`/busca` e `/busca?q=atendimento`).

**Implementado em 13/12/2026 (#97, itens 2 e 3):** o mapa da busca passou a **responder ao resultado** — as
comarcas que têm resultado acendem (polígono e disco com anel), o resto do estado recua, o recorte da
Grande Vitória repete a leitura e a legenda ganha a amostra "com resultado". O mapa só acende município,
então `App\Actions\ComarcasDoResultado` resolve comarca, local, nó e contato até a comarca que os contém,
**no recorte exibido** (não no total): acender comarca fora da página seria o mapa mentindo. Resultado só
na Sede — que é local, `MUN0000`, sem polígono — mostra a faixa "resultado na Sede", com link. O **chip
"Grande Vitória"** devolve o enquadramento da região onde o recorte não está (celular e zoom ≥ 9,5), com o
mesmo botão desfazendo ("Todo o estado"). Medidas e o que custou: `docs/medicao-do-mapa.md`, seção
"Destaque da busca e o chip Grande Vitória"; a régua é `tests/medicoes/destaque.mjs`.

Capturas: `IDEIAS PARA O V3/wireframe-hermes-inicio.png` (versão anterior) e as atuais em `/tmp/v3n-*.png`.

**Implementado em 11/12/2026 (fatia 3, passo 4):** `/favoritos` e a ficha A4 estão na `main`. O
favorito é sempre de um **nó** — fórum, unidade ou setor, nunca de contato; na ficha do contato a
estrela é do dono, que é também o caminho de volta. A chave guardada é a lógica (`FOR0700`, `UNI0701`),
em `localStorage` (`ramal:favoritos`, `{v:1, chaves:[…]}`, com leitura retrocompatível da lista crua do
protótipo) e o servidor resolve nome, tipo, contexto, contagem e destino em `GET /favoritos/dados`;
chave inexistente **desaparece sem erro** — a lista é histórica. A ordem é a do
navegador, não a do catálogo, e remover é um clique, sem confirmação. A ficha é uma
`<section class="ficha-impressao">` oculta na tela: A4 retrato, duas colunas de 78 mm, tipo no título
quando o setor é homogêneo, e-mail em linha inteira e unidade de até quatro blocos em uma coluna com
corpo maior. Medidas em `docs/medicao-do-mapa.md`, seção "Fatia 3, passo 4".

**Implementado em 11/12/2026 (fatia 3, passo 5 — #75 fechada):** `/uteis` e `/municipio/{ibge}`
completam a consulta pública. `/uteis` é a lista plana dos 11 números de apoio, na ordem do seed, com
valor, cópia e `tel:` só quando o número é real — no seed mascarado a página tem 0 `tel:` e diz por
quê. `/municipio/{ibge}` resolve o código de 7 dígitos contra os 78 nomes do IBGE versionados em
`resources/malha/municipios.json`: comarca ativa responde **302** para `/comarca/{chave}` (o vínculo
pode mudar sem o IBGE mudar, os 9 sem comarca ganham o estado vazio com
o mapa no zoom da home e o polígono em destaque, e código fora da lista responde **404** — o estado
vazio só afirma ausência onde o município existe. A busca mantém o discador para o número real e manda
o mascarado para `/uteis#chave`. O selo de procedência virou `App\Support\Procedencia`, compartilhado
com a ficha do contato. Medidas em `docs/medicao-do-mapa.md`, seção "Fatia 3, passo 5".

**Ajustado em 15/12/2026, depois do rail de seis destinos:** o painel de `/uteis` deixou de ter
"voltar" — com "Úteis" no rail a tela é destino, não filha de Comarcas — e ganhou o cabeçalho das
outras consultas (`.cabeca-uteis` com `.cabeca-titulo` + `.cabeca-acoes`: copiar link,
Imprimir/Salvar PDF e favoritar a página). O número real virou **link `tel:` no próprio valor**
(`.util-valor-link`, na régua do `link-canal`), com o botão de copiar fora do link; o "discar"
só do celular saiu, e `.util-fim` no celular passou de 46% para 52% porque o número quebrava em
duas linhas. "Telefones úteis" entrou no índice de favoritos como **favorito de lugar** (chave
`UTEIS`, tipo `lista`, contexto "Espírito Santo", sem contagem — o número individual não é
favoritável). O ícone do rail virou bocal com interrogação (o fone de atendimento lia como fone de
ouvido). A gaveta do celular passou a ficar acima do painel do mapa (`z-index: 600`; `.painel-mapa`
é 500) e o `.toast` em 560 — o pé "Gestão em breve" ficava coberto. Medido em
`docs/medicao-do-mapa.md`, seção "Ajuste do painel de Úteis". **176 testes / 1.190 asserções**
verdes, Pint `passed`, PHPStan 0 erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Terceira rodada do painel de Úteis (15/12/2026):** o ícone do rail virou **círculo com "i"**
(o bocal + "?" lia como fone com interrogação solta; o "i" é a única forma que sobrevive aos 22 px
do rail sem detalhe interno); `ListarUteis` passou a devolver `grupos` (além de `itens`), e o
painel mostra **uma linha por nome** — Escola de formação com 2 números, Previdência (perícia)
com 3 —, cada número com a sua chave como âncora (`/uteis#UTL...`); o **número mascarado**, que
não disca, virou botão que copia (`.util-valor-copia`, com o mesmo desenho de link e o aviso
"Número copiado" no toast compartilhado em `resources/js/aviso.js`), enquanto o número real
segue `tel:` com a pílula "copiar" ao lado; `.cabeca-uteis` ganhou `row-gap: 12px` porque o
respiro de 4 px do cabeçalho comum deixava os botões colados no rótulo de duas linhas. O título
fica **"Telefones úteis"** (caixa de frase). Medido em `docs/medicao-do-mapa.md`, seção "Terceira
rodada do painel de Úteis". **177 testes / 1.201 asserções** verdes, Pint `passed`, PHPStan 0
erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Quarta rodada do painel de Úteis (15/12/2026):** a lista passou a ser a **linha de contato do
local da Sede**: quadrado de ícone de telefone, número em mono como título, `tipo · nome` embaixo
e a pílula "copiar" à direita (sem a seta `›`, que na Sede abre a ficha e aqui não teria
destino). `ListarUteis` voltou a devolver só `itens` — um número por linha, 11 linhas; "Escola de
formação" e "Previdência (perícia)" se repetem apenas no subtítulo, nunca como título — e cada
`<li>` leva o `id` da chave; o valor mascarado continua botão que copia (`.util-valor-copia`,
herdando `.contato-valor`) e a pílula repete a ação. O ícone do rail passou a **círculo com fone**
(`circle r="9.1"` + handset do Lucide em `translate(6.46 6.5) scale(.46)` com
`vector-effect="non-scaling-stroke"`), quarta tentativa: o círculo com "i" não dizia telefone, e
o mesa (barra + trapézio) lia como impressora. A impressão esconde as pílulas e imprime o valor
em tinta de papel. Medido em `docs/medicao-do-mapa.md`, seção "Quarta rodada do painel de Úteis".
**177 testes / 1.203 asserções** verdes, Pint `passed`, PHPStan 0 erros, `varrer_privacidade.py`
0, `npm run build` OK.

**Quinta rodada do painel de Úteis (15/12/2026):** só o ícone do rail mudou. O `@case('uteis')`
do `x-icone` deixou o círculo com fone e virou **telefone de disco** — monofone com as duas
conchas (`y 4,1–9,5`), base arredondada (`x 3,3–20,7`, `y 12,4–19,9`, `rx="2"`) e disco central
vazado (`r="2,55"`). Testado no rail com Playwright (3×, escuro e claro): o casco em arco lia como
maleta e o disco com ponto central como câmera; a base retangular com disco vazado leu como
aparelho de mesa clássico e se separa do bocal solto de "Telefones". O glifo aparece 2× no HTML
servido de `/uteis` (rail e gaveta) e 0× o anel antigo `r="9.1"`; mede 22×22 px, traço 1,7, e a
gaveta do celular (390×844) segue sem overflow. Medido em `docs/medicao-do-mapa.md`, seção
"Quinta rodada do painel de Úteis". **177 testes / 1.203 asserções** verdes, Pint `passed`,
PHPStan 0 erros, `varrer_privacidade.py` 0; só Blade, sem `npm run build`.

**Sexta rodada do painel de Úteis (15/12/2026):** o nome do serviço ganhou presença na própria
linha, sem criar seção: saiu o prefixo "Telefone ·" — os 11 números úteis são telefone e o painel
já é de telefones —, e o nome sozinho no subtítulo subiu para `.util-nome` (12 px, peso 500, cor
do texto; o número segue mono 13 px/500 e a fonte 9,5 px). A linha passou de 47–48 px para
49,3–50,3 px no desktop e de 74 px para 75,8–76,8 px no celular (390, sem overflow); no papel o
nome sai em `#111` e a pílula de copiar continua oculta. **177 testes / 1.204 asserções** verdes,
Pint `passed`, PHPStan 0 erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Sétima rodada do painel de Úteis e títulos do painel (15/12/2026):** o número e o subtítulo da
linha de Úteis deixaram de ter a mesma cor: o valor segue em `--text` (mono 13 px/500) e o nome do
serviço passou para `--text-muted` (12 px/500; contraste 6,53:1 no escuro e 6,41:1 no claro). No
papel o nome sai em `#475569` e o valor em `#111`. Os títulos que abrem o painel — Comarcas, Sede,
Telefones úteis e Busca — receberam `.cabeca-topo` no `<header>` e `margin-top: -4px`: em 1440×950
a caixa do `h1` fica em y 19 e a tinta a 24 px do topo, igual aos 24 px da esquerda. No celular a
classe funciona apesar de o `.puxador` ser o primeiro filho; `.cabeca-municipio h1` ficou com
`margin: 0` como comarca e local. Medido em `docs/medicao-do-mapa.md`, seção "Sétima rodada do
painel de Úteis e títulos do painel". **177 testes / 1.204 asserções** verdes, Pint `passed`,
PHPStan 0 erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Nona rodada do painel de Úteis (15/12/2026):** cada serviço virou um grupo com cabeçalho
próprio e **uma** estrela de favorito, e os números ficaram embaixo. `ListarUteis` desdobrou a
lista plana em `grupos` (chave, nome e itens na ordem do seed), `uteis.blade.php` passou a
renderizar `<li class="grupo-util">` com `.util-grupo-cabeca` (`h3.util-nome` 13 px/500 em
`--text`, `.util-grupo-conta` só quando há 2+ números e `<x-favorito>` do serviço) seguido de
`ul.lista-uteis-itens` com uma `.linha-util` por número; o `.util-sub` e a estrela repetida por
linha saíram (8 estrelas de serviço + `UTEIS` da página = 9 no painel, antes 12). O CSS trocou
`.util-sub` por `.grupo-util`/`.util-grupo-cabeca`/`.util-grupo-conta`/`.lista-uteis-itens`;
cabeçalho 44 px no desktop e 56 px no celular (estrela real de 44 px), linhas 44–45 px e 58–59 px,
sem overflow. O ícone do rail (mesmo telefone de disco, `@case('uteis')` do `x-icone`) foi
ampliado: monofone em arco com `scale(1.22)` e `vector-effect="non-scaling-stroke"` e base
retangular `x 3,8–20,2 × y 12,7–20,6` (`rx="2,5"`) com disco `r="2,4"`; a tinta mede 19 × 18,1
unidades (17,4 × 16,6 px na caixa de 22 px), no tamanho dos vizinhos do rail. Medido em
`docs/medicao-do-mapa.md`, seção "Nona rodada". **179 testes / 1.225 asserções** verdes, Pint
`passed`, PHPStan 0 erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Décima rodada do painel de Úteis (15/12/2026):** o ícone do rail trocou de telefone de disco
para **fone com duas ondas de chamada** (`@case('uteis')` do `x-icone`: bocal + ondas
`M14.05 2a9 9…` e `M14.05 6A5 5…`; tinta 20 × 20 unidades, 2× no HTML servido), porque o dono
não gostou do desenho anterior. Na linha de contato, `align-items: center` e
`.linha-util .contato-icone { margin-top: 0 }` fizeram ícone, número e pílula dividirem o mesmo
centro vertical (antes o número ficava 6,5 px acima do ícone no desktop e o ícone 7 px acima do
número no celular). Saíram do painel as duas notas de rodapé (documento de origem e números
mascarados), junto com `.uteis-nota` do CSS, `$mascarados`/`$semFonte` do controller e as chaves
`mascarados`/`sem_fonte` de `ListarUteis`; o teste passou a afirmar a ausência das notas. Medido
em `docs/medicao-do-mapa.md`, seção "Décima rodada". **179 testes / 1.226 asserções** verdes,
Pint `passed`, PHPStan 0 erros, `varrer_privacidade.py` 0, `npm run build` OK.

**Refinamento de 16/12/2026 (busca, métrica do celular, rail e Favoritos):** a tela de busca deixou de cortar em 20 sem saída. `BuscaController` consulta o conjunto inteiro (`Buscar::executar($termo, 0)`) e a tela conta por tipo (`array_count_values`), filtra por `?tipo=` (lista fechada `TIPOS`, valor inválido vale como "todos" — a busca não vira mais lista vazia) e pagina de 20 em 20 (`?pagina=`), com "Mostrando 1–20 de 154 resultados", "Página 1 de 8" e Anterior/Próxima. Com "cartorio" (154 = 86 unidades/setores + 68 contatos) os chips mostram todos + cada grupo com a contagem do conjunto, não do recorte; antes os 20 primeiros eram todos unidades e os 68 contatos eram inalcançáveis. O destaque do mapa continua no recorte exibido. `docs/v3-interface.md` §Navegação, item 14, traz as regras; a tela de busca levou `busca-tipos` (pílulas de 36 px, 44 px no celular), `busca-conta`, `busca-limpar`, `busca-paginas`; `--accent-soft` (usado em 4 pontos mas nunca definido) virou `--accent`/`--accent-hover`. A comarca no celular ganhou `.numeros-mapa.numeros-tres` (três colunas de 117,3 px em 390 px; dd 19 px, dt 9 px) — a grade 2×2 com três filhos deixava uma célula vazia. O botão "Ver telefones úteis" entrou em `/favoritos` ao lado de "Ver sede", tanto no estado vazio (`.favoritos-acoes`) quanto no rodapé da lista (`.favoritos-atalhos`). O ícone de Úteis no rail encolheu para `scale(0.81)` em torno do centro com `vector-effect="non-scaling-stroke"` — tinta 16,2 × 16,2, igual à de Telefones. **181 testes / 1.254 asserções** verdes, Pint `passed`, PHPStan 0 erros, `npm run build` OK. O item 4 da revisão (duas línguas visuais: app slate/turquesa/Space Grotesk vs. "folha" creme/Georgia em `/telefones` e `/ramais`) **deixou de existir em 18–19/12/2026**, quando as telas `/telefones`, `/whatsapp`, `/emails` e `/ramais` saíram do rail e do código (PRs #146–#156, commit `fbf71b6`): o conteúdo passou às folhas A4 alcançadas por `/uteis` e ao menu Imprimir/Salvar PDF do local; creme/Georgia ficou só no bloco `@media print` (folhas A4) e o app seguiu na Direção A.

**Rodada de 17/12/2026 (tema claro, hover, pinos e ficha do contato):** o tema claro foi refeito com
paleta medida em WCAG 2.1 AA (fundo `#edf1f5`, tinta `#101a24`, suave `#455b70`, acento `#0b6b62`,
borda `#5e7690`, malha `#5f7a94` com preenchimento `#7d97b1` a 30%, véu `--hover-bg` de 8% da tinta) e
o hover ganhou estados em todos os alvos (`.botao-tema`/`.botao-menu` no acento; os neutros no véu).
O hover do mapa e do pino deixou de rolar o painel: saíram `scrollIntoView` e `espelharDisco` do
`mapa.js`, ficando o realce de `.espelho`; o `fillOpacity` do hover subiu para 0,40. A geocodificação em
cascata (Photon pelo nome, Photon/Nominatim pelo endereço, BrasilAPI pelo CEP, validando dentro do
polígono do município) levou `locais_geo` a **73 de 73** — 72 em nível de endereço (71 fóruns e a
Sede) e 1 na praça (`FOR0068`, `manual`, vazado). Na ficha do contato, título e estrela são do nó mais
específico — o setor — e a unidade do setor sobe para o fio da trilha, com o "voltar" em
`/local/{unidade}#{setor}`; a linha `.contato-setor` saiu. Medido em `docs/medicao-do-mapa.md`, seção
"17/12/2026". **190 testes / 1.322 asserções** verdes, Pint `passed`, PHPStan 0, privacidade 0, `npm
run build` OK.

**Rodada de 19/12/2026 (moldura de papel única na ficha e em Úteis):** aprovada a pergunta das duas
linguagens, a ficha de `/local/{chave}` e a impressão de `/uteis` passaram a usar a moldura das
folhas de `/listas` — cabeçalho de marca com a data local à direita, olho em mono (`Ficha A4 ·
Unidade/Fórum/Sede`, `Folha A4 · Telefones úteis`), título e contagem em Georgia (18/20 pt), fios
pretos (1,4 pt no topo, 0,8 pt nos blocos, 0,4 pt no rodapé), valor em mono 9 pt/600 e rodapé único à
direita com a nota de demonstração e o `impresso em` (o rodapé único em fluxo virou rodapé de página
pelos margin boxes do `@page` em 20/12/2026). Papel branco e zero cor; a ficha continua em
blocos (não vira tabela) e `/uteis` ganhou peça própria `.ficha-impressao.ficha-uteis` — um bloco
por serviço, uma linha por número, a fonte à direita quando existe — com o painel da tela fora do
print (`.painel-uteis > .cabeca-uteis, .painel-uteis > section:not(.ficha-impressao)`). A ficha do
local passou a esconder `.mapa-chip` (o chip "Grande Vitória" vazava no papel) e o rótulo da Sede
virou `sede` na tela (e na ficha naquele momento; o `<p class="ficha-meta">sede</p>` saiu em
20/12/2026, porque o título já diz "Sede Administrativa"). O título de bloco em caixa alta foi testado e descartado: levava a Sede
de 9 para 10 páginas. Medido em `docs/medicao-do-mapa.md`, seção "19/12/2026 — moldura de papel".

**Rodada de 20/12/2026 (cabeçalho e rodapé por página, folha curta por volume e tipo na contagem):**
o partial `folha-margens.blade.php` (incluído em `local.blade.php` e `uteis.blade.php`, `<style>` via
`@push('estilos')`) passou a emitir os margin boxes do `@page` no `@media print`: `@top-left`
`Ramal · <local> [· canal]`, `@top-right` `folha N de M` (`counter(page)`/`counter(pages)`),
`@bottom-left` a nota de dados fictícios e `@bottom-right` `impresso em d/m/Y H:i`; `@page :first`
cala só os boxes do topo. O antigo `<footer class="ficha-pe">` em fluxo e a sua regra saíram (a nota
não duplica). `string-set`/`string()` não funciona no Chromium (o box sai vazio), daí o `content:`
literal num `<style>` da view com escape de `\` e `"`. `ficha-corpo--curta` passou a valer por
volume (até 4 blocos, ou até 8 blocos e 14 linhas) e `/uteis` (8 grupos/11 números) entrou na
variante com corpo de parede (título 10 pt, linha 1,4 mm, valor 11,5 pt); a Sede não imprime
`.ficha-meta` `sede`; o tipo homogêneo saiu do `.ficha-bloco-nome` e foi para `.ficha-bloco-conta`
(`<em>RAMAL</em> · 7`), sumindo as linhas-só-rótulo (63 na Sede, 11 no Fórum → 0); o `›` do título
fica preso ao termo seguinte por NBSP (0 linhas terminadas em `›`). Medido em PDF A4: contagens
iguais (Sede 9, Fórum 3, Unidade 2, Úteis 1, ramais da Sede 7, fones do Fórum 2), tinta de `/uteis`
de 2,2% para 3,0%. `FichaImpressaoTest` ganhou 2 casos e `UteisTest` passou a provar a folha curta.
Detalhe em `docs/medicao-do-mapa.md`, seção "20/12/2026 — cabeçalho e rodapé por página".

**Limpeza de 19/12/2026 (a Sede fala "sede", nunca "estrutura central"):** fechada a pendência
anotada na rodada anterior. `ObterLocal::ROTULOS['SEDE']` virou `sede`; o `rotuloVoltar` de
`ObterContato` (voltar do contato ao dono Sede) virou `sede`; o `tipo` do favorito em
`ResolverFavoritos` virou `sede`; a dica do pino da Sede em `mapa.js` diz `sede`; o
`aria-label`/`descricao` do mapa em `local.blade.php` e `contato.blade.php` dizem "a sede"; o
"voltar" da unidade da Sede fica `Voltar para sede · Sede Administrativa`. Nenhuma ocorrência
visível de "estrutura central" na tela (o `assertDontSee` cobre local e contato). `LocalTest` e
`ContatoTest` atualizados, `FavoritosTest` ganhou o caso `tipo: sede`, e `tests/medicoes/sede.mjs`
confere a dica `Sede Administrativa · sede`. **197 testes / 1.399 asserções** verdes, Pint
`passed`, PHPStan 0, `npm run build` OK.

**Folhas de listagem com o lugar primeiro; tudo na ordem do catálogo (19/12/2026, #151 e #152):**
as três folhas de contato (`/telefones/impressao`, `/whatsapp/impressao`, `/emails/impressao`)
passaram de quatro colunas (`valor · unidade · setor · comarca · local`) para duas: o lugar à
esquerda (`unidade · setor`, com a origem em 7,5 pt embaixo só quando difere — "Vitória", "Sede
Administrativa", nunca "Fórum Cível · Fórum Cível") e o contato à direita (mono 9 pt/600). Linha
sem lugar ocupa a linha inteira e o contato fica à esquerda (`.so-contato`, `colspan="2"`); a
folha de e-mails dá 46% à coluna do contato para o endereço (até 53 caracteres) caber em uma
linha. O papel do contato ("Geral", "Institucional", "Provisório") saiu de baixo do número e
entrou na linha do lugar depois do setor (`.lugar-descricao`; quando repete o setor — 59 linhas do
catálogo — sai uma vez só), de modo que a coluna da direita tem só números. O **Índice de ramais**
(`/ramais/impressao`) passou para a ordem do catálogo — `l.ordem_num NULLS LAST, l.ordem_idx,
ct.ordem_idx, ct.chave`, o mesmo `ORDER BY` de `ListarContatos`, no lugar de `so_digitos(valor)`
com os mascarados no fim — e ganhou as mesmas duas colunas: lugar à esquerda (unidade · setor;
origem `comarca · local`, na Sede "Sede Administrativa") e ramal à direita. A ficha do local e
`/uteis` ficam como estão: o lugar já é o título do bloco. `ListagemContatosTest` ganhou o caso
"abre cada linha pelo lugar e fecha o contato à direita" (8 casos) e `RamaisTest` reescreveu os
casos de ordem (4 casos). **198 testes / 1.422 asserções** verdes, Pint `passed`, PHPStan 0;
medido em `Page.printToPDF`: telefones 55 → 47 páginas, e-mails 14, WhatsApp 3, ramais 21.

**Acabamento das folhas (19/12/2026, #153):** as três folhas de contato passam a dizer "ordem do
catálogo" também no cabeçalho corrente (como o Índice de ramais); na tela estreita (≤ 720 px) o
`.valor` sobe para 13 pt e o e-mail fica em 9,5 pt (até 53 caracteres quebrariam em três linhas),
sem tocar na regra de papel; os cartões de `/listas` passaram a descrever a leitura nova ("com o
lugar à esquerda e o número à direita"). **198 testes / 1.423 asserções** verdes, Pint `passed`,
PHPStan 0; telefones segue com 47 páginas A4.

**O recorte das folhas foi retirado (19/12/2026, #155):** o PR #154 (atalhos "folhas A4" na
comarca, no fórum/Sede e na unidade, recorte em `ListarRamais`, `LerRecorte`/`FiltroTexto` e
`← Voltar` à origem) foi revertido inteiro; as folhas voltam a `/listas` e os ramais voltam a sair
só inteiros. Motivo: o corte por canal de um local duplicava a ficha A4 do botão "Imprimir/Salvar
PDF", que é o estilo de papel que o Enzo prefere; o corte por canal e por comarca que a ficha não
entrega era nicho. Fica registrado: papel de um lugar = a ficha em blocos do botão; folhas de
catálogo por canal ficam só em `/listas`. *(Superado no mesmo dia pela rodada seguinte.)*
**198 testes / 1.423 asserções** verdes, Pint `passed`, PHPStan 0.

**Imprimir/Salvar PDF por canal no local; `/listas` e as folhas globais saem (19/12/2026):** o botão
do local virou um controle dividido — o botão principal segue chamando `window.print()` (ficha
inteira em um clique) e a seta abre um menu `<details>` com "Todos os canais" e um item por canal
existente no local (Telefones, WhatsApp, E-mails, Ramais, com contagem). O link leva
`?imprimir=<canal>`/`todos`; `LocalController` valida o canal contra os totais do local e a
`section.ficha-impressao` recorta a mesma ficha (canal no olho e no rodapé, sem blocos vazios,
`XXXX` preservado), abrindo a impressão ao carregar e limpando o parâmetro em `afterprint`. O menu
fecha com clique fora/Esc com foco de volta à seta, e no celular o painel é `position: fixed` preso
à seta, acima ou abaixo conforme o espaço. Saíram do rail, das rotas e do código `/listas`, as
quatro folhas globais `*/impressao`, `ListasController`, `ListagemContatosController`,
`RamaisController`, `ListarRamais`, as views `listas`, `lista-contatos-impressao` e
`ramais-impressao` e os testes `ListasTest`, `ListagemContatosTest` e `RamaisTest`; o rail voltou a
quatro destinos. Motivo: um catálogo do estado inteiro por canal (1.019 telefones em 47 páginas,
292 e-mails em 14, 47 WhatsApp em 3, 444 ramais em 21) é fraco de consulta e envelhece; a pergunta
inversa é da busca global. `@media print` força `background: #fff` e `color-scheme: light` em
`:root, html, body, body.app`. Medido em `Page.printToPDF`: `?imprimir=ramais` em `FOR0001` → 1
página A4, fundo branco; **190 testes / 1.397 asserções** verdes, Pint `passed`, PHPStan 0,
`npm run build` OK.
