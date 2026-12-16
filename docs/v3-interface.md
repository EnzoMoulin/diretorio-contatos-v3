# V3: interface na direção A (mapa protagonista). Decisão e briefing para o Hermes

> **Status (25/11/2026, complementado em 27/11): registro de 11–12/11, superado onde conflitar.** A
> fonte vigente do sistema visual é a §5 do `plano-v3.md`, e a partilha com o protótipo é o Anexo C
> (revisão de 27/11): a **direção** e as medidas são implementadas no `apps/web`; o markup não é
> promovido (decisão de 26/11). O descartado inclui a camada de dados (`Diretorio.php`,
> `PainelController`, `seed.json`). Onde este documento disser "escrito do zero" ou "aproveitado",
> vale o Anexo C. As decisões de navegação de 24/11 estão na última seção.

Decisão do usuário em 11/11/2026, depois de comparar as três direções do arquivo `direcoes-visuais.html` (A mapa protagonista, B command-first, C editorial): **A**, com mapa em Leaflet **sem camada de tiles** e geometria municipal do ES **versionada** no repositório. Este documento é autossuficiente: quem executa não precisa do histórico da conversa. Revisado em 12/11/2026: os números do seed foram reconferidos no HEAD a93aeb1 do v2 (SHA apagado na limpeza de histórico de 20/11; os números continuam valendo).

## O que se quer
Refazer o mockup da direção A como arquivos estáticos, com o mapa real do Espírito Santo, o layout de celular e os estados que o mockup atual não tem. O mockup é especificação de design para a v3 (Laravel + Blade + Livewire + Alpine + Tailwind). **Não é código a ser aproveitado**: a implementação em Laravel será escrita do zero. (Superado em 15/11/2026: o protótipo já está na stack do v3; desde 26/11/2026 a direção é implementada no `apps/web` e o markup não é promovido — Anexo C do `plano-v3.md`.)

Ponto de partida do design: `direcoes-visuais.html` (direção A). Se o arquivo não estiver acessível, parar e pedir ao usuário; não reconstruir de memória.

## Entrega
Arquivos soltos, fora do repositório do v2 (público; não colocar nada da v3 lá):
- `mapa-a.html` (um arquivo, CSS e JS inline, exceto o Leaflet);
- `es-municipios.geojson` (geometria simplificada);
- `NOTAS.md` com o que a seção "O que reportar" pede;
- capturas em 1280×800 e 390×844.

## Restrições do projeto (valem sobre tudo)
- Nenhuma marca ou nome institucional na interface, no seed, nas capturas nem no `NOTAS.md` (nenhuma sigla do tribunal, da fundação de previdência ou do laboratório de inovação). Dados fictícios: e-mails `@exemplo.jus.br`, nomes inventados.
- Não copiar código de `public.js`, `admin.js` nem `mapa.js` do v1 ou do v2. O `mapa.js` do v2 se declara espelho do mapa original. Escrever o componente do mapa a partir da documentação do Leaflet.
- Não usar: classes `fc-*`, azul institucional (#2563eb, #1d4ed8), sidebar navy com marca fixa, cascata obrigatória de selects Comarca → Fórum → Unidade → Setor.
- Sem tiles (nem OpenStreetMap nem outro). Sem requisição a terceiros em tempo de execução, exceto o Leaflet com versão fixa (1.9.4) no mockup; na v3 ele entra por npm. Nada de GeoJSON baixado de repositório alheio na branch `master`.
  - O que o v2 faz, e a v3 não repete (conferido em `frontend/mapa.js` e `public.html`, 12/11): busca `geojs-32-mun.json` de `tbrugz/geodata-br` (branch `master`, via `raw.githubusercontent.com`), usa tiles de `tile.openstreetmap.org`, carrega o Leaflet de `unpkg.com` e casa polígono e comarca pelo **nome** (`properties.name`). Na v3: arquivo versionado, sem tiles, casamento por código IBGE.
- Não afirmar "acessível" nem "WCAG conforme": reportar só os contrastes medidos.
- Não alterar histórico do git de nenhum repositório.

## Dados
- Fonte: `seed_mascarado.json` do v2. Reconferido em 12/11/2026 (HEAD a93aeb1): 1.807 contatos; 70 entradas em `comarcas`, das quais 69 são comarcas e 1 é a **Sede Administrativa** (`tipo` ORGAO, `ibge` vazio, 286 contatos). As 69 comarcas somam 1.521 contatos. Exemplos conferidos: Vitória 166, Vila Velha 92, Cariacica 137, Serra 59, Guarapari 84.
- Casar polígono e comarca pelo **código IBGE**: campo `ibge` no seed (`codigoIbge` na API do v2). São 69 códigos de 7 dígitos, únicos, todos começando em 32 (UF do ES). Não casar por nome.
- Reportar toda comarca sem polígono e todo polígono sem comarca. O ES tem 78 municípios (conhecimento geral, conferir contra a malha): o esperado é 78 polígonos, 69 casados e 9 sem comarca própria. Número diferente disso entra na lista.
- Dados fictícios no seed: todo e-mail é `@exemplo.jus.br`; telefones (1.019) e WhatsApp (47) terminam em `XXXX`; os 444 ramais vêm como `XXXX` inteiro. A interface mostra o valor como está, sem completar nada.
- Texto do chip: não somar a Sede às comarcas sem dizer. Sugestão: "69 comarcas e a estrutura central · 1.807 contatos".

## Geometria
- Fonte candidata: malha municipal do IBGE para o ES (UF 32). Confirmar formato disponível, licença e a atribuição exigida; registrar a fonte, a data e a URL no `NOTAS.md`. Se não for possível baixar do IBGE, dizer isso; não trocar por outra fonte sem avisar.
- Simplificar (ex.: mapshaper) mantendo o contorno reconhecível e as ilhas da Grande Vitória. Registrar a ferramenta e a tolerância. Meta sugerida: abaixo de ~150 KB (palpite, não medido); reportar o tamanho real.
- Incluir a legenda de atribuição no rodapé do mapa.

## Comportamento do mapa
- Leaflet sem tiles, fundo escuro da direção A, polígonos em teal. Zoom e arraste por toque e mouse.
- Vitória, Vila Velha, Cariacica e Serra são as maiores em contatos e as menores no mapa. Escolher uma comarca (pelo polígono ou pela lista) enquadra o polígono com folga para o painel: padding à direita no desktop, abaixo no celular.
- Clique no polígono e clique na lista produzem o mesmo estado. Passar o mouse na lista destaca o polígono, e o inverso.
- Polígonos não são acessíveis por teclado por padrão: a lista de comarcas é o caminho por teclado. Foco visível nos itens da lista.

## Painel e navegação
- Busca no topo do painel, sempre visível; é o caminho principal. O mapa é o modo de navegar.
- Entrada fixa "Estrutura central" no topo da lista (a Sede não tem polígono), com a contagem dela.
- Drill-down no mesmo painel, sem trocar de tela, com breadcrumb: comarca → fórum → unidade → setor → contato. Nem todo contato passa por unidade e setor: 572 dos 1.807 não têm unidade no seed (ficam direto no fórum ou na comarca), então o breadcrumb precisa aceitar um contato logo abaixo do fórum ou da comarca.
- Telefones e WhatsApp com os 4 últimos dígitos ocultos (`XXXX`), como no seed; ramais aparecem como `XXXX`.

## Estados a desenhar
1. Inicial (mapa inteiro, lista de comarcas).
2. Comarca selecionada (fóruns e unidades).
3. Contato aberto (nível mais fundo).
4. Município sem comarca própria: mensagem "Sem contatos cadastrados". O seed não diz qual comarca o atende; não inventar.
5. Busca sem resultado.
6. Carregando.
7. Falha ao carregar o mapa: a lista continua utilizável, com aviso.

## Celular (390×844)
- Painel vira folha inferior com três alturas (recolhida com busca e chip, meia, cheia). Alvos de toque de pelo menos 44 px. Sem rolagem horizontal. Os controles de zoom do Leaflet não podem ficar sob a folha.

## Visual
- Paleta da direção A: #0B1220, #111C2E, #2DD4BF, #5EEAD4, #EAFBFF.
- O mockup original cita "Grotesk" sem carregar fonte nenhuma. Escolher uma grotesca de licença aberta (ex.: Space Grotesk, Schibsted Grotesk; conferir a licença) hospedada localmente (Fontsource), sem Google Fonts. `mono` para números.
- Contraste: o rótulo "COMARCAS" do original (10 px, #5d7a8f) mede 3,78:1 sobre #111C2E e 4,14:1 sobre #0B1220 (cálculo WCAG feito em 12/11; o fundo exato do painel no mockup precisa ser medido). Abaixo de 4,5:1 nos dois, que é o mínimo para texto pequeno. Clarear. Medir todos os pares texto/fundo e reportar. **Recalculado em 14/11/2026: `#8CA3B6` mede 7,16:1 sobre `#0B1220` e 6,53:1 sobre `#111C2E` e é o candidato para este token** (o mais discreto que ainda passa seria `#748692`, 4,96 / 4,53, sem margem). Accent `#2DD4BF` (10,06 / 9,18) e texto `#EAFBFF` (17,60 / 16,06) não mudam.

## Critérios de aceite
1. As 69 comarcas têm polígono e a Sede tem entrada própria, ou a divergência está listada (com a contagem esperada de 78 polígonos e 9 sem comarca, ou a diferença explicada).
2. Os sete estados existem e dá para chegar a cada um.
3. Capturas em 1280×800 e 390×844 de pelo menos os estados 1, 2 e 3.
4. Nenhuma classe `fc-*`, nenhuma cor proibida, nenhuma requisição externa além do Leaflet 1.9.4.
5. Tamanho do GeoJSON e do HTML reportados.

## O que reportar (no `NOTAS.md`)
Fonte, licença e atribuição da geometria; ferramenta e tolerância da simplificação; tamanhos; comarcas sem polígono e polígonos sem comarca; tabela de contrastes medidos; qualquer ponto em que não deu para cumprir este briefing, dito sem suavizar.

## Decisões de navegação e da lista de comarcas (24/11/2026, no wireframe)

Valem para o v3.0; o protótipo já está assim.

1. **Gestão sem sessão é porta, não menu.** Sem sessão, o item do rail é link direto para `/entrar`; um popover de um item só custa um clique e não oferece escolha. Com sessão, o popover mostra Conferência e Sair. Em v3.0 o item aponta para o `/admin` do Filament (que já tem a própria casca), então esse popover não deve ser portado.
2. **O pós-login pousa na Conferência**, porque a fila é o trabalho (ordenada do mais antigo para o mais novo) e é a única função da área. Só muda quando a área tiver uma segunda função, ou quando a fila puder vir vazia para um escopo — nesse caso o estado vazio da própria Conferência oferece o próximo passo, não uma home genérica.
3. **No popover, a identidade fica no cabeçalho** (nome do usuário abaixo do rótulo "gestão interna") e **Sair é ação de conta, não destino**: linha única, menor, em `muted`, separada por fio alinhado à margem do texto. Nunca como subtítulo do Sair.
4. **Nada de item "em breve" em menu de protótipo.** "Ajustes" foi removido por isso: era o único item que não fazia nada, e prometia produto onde havia roadmap. Em v3.0 os ajustes reais vivem no Filament, em `/admin`.
5. **Na lista de comarcas não há cabeçalho de coluna (24/11).** O rótulo "comarcas" saiu por ser redundante com o título do painel e com a linha "69 comarcas · 1.807 contatos"; o rótulo "contatos" também saiu — a linha de totais já nomeia os contatos, e repetir em letra miúda criava uma faixa vazia sobre a lista. A lista começa direto no primeiro item. Isso diverge do mockup original, que tinha os dois rótulos.
6. **Nos cards de fórum, a contagem não flutua no canto**: ela entra na linha de métricas ("15 unidades · 81 contatos"), com o número nomeado. Número solto no topo à direita exigiria centralização vertical ou rótulo para não virar métrica sem dono; na linha, ele compara entre cards e não disputa com o nome.
7. **Favorito de setor** usa o mesmo mecanismo (código do nó, índice do servidor, `localStorage`), com a estrela ao lado do cabeçalho recolhível — irmã do botão, nunca dentro dele, para o toque na estrela não recolher a seção. O destino do favorito é a unidade, na âncora do setor.
8. **Fórum e losango são o mesmo objeto visto duas vezes**: hover (ou foco de teclado) no cartão acende o losango e abre a dica dele no mapa; hover no losango acende o cartão. A dica é a mesma do hover real, então o deslocamento lateral (`virarDica`) vale igual. No v3 isso é estado de interface, derivado do mesmo `chave` — não é dado novo nem rota nova.
9. **"Telefones úteis" no fim do painel é atalho, não acordeão**: a lista completa é uma tela (`/uteis`) e a versão em miniatura repetia nome e número sem os canais de ação. O contador fica, porque informa quanto há do outro lado.
10. **"Úteis" é item próprio do rail, logo abaixo de "Telefones" (15/12/2026).** O rótulo "Telefones" não anunciava a aba Úteis, e a lista só aparecia no atalho do fim do painel de Comarcas, depois das 69 comarcas. O rail passa a ter **seis destinos** — Comarcas · Sede · Telefones · Úteis · Ramais · Favoritos —, e `/uteis` acende "Úteis" (não mais "Telefones"; a listagem por canal continua com Telefones aceso). O ícone é **um fone com duas ondas de chamada** — décima rodada de 15/12/2026: o `@case('uteis')` do `x-icone` traz um bocal com duas ondas no canto superior direito (paths `M13.832 16.568…`, `M14.05 2a9 9…`, `M14.05 6A5 5…`), silhueta aberta que diz "ligar/atendimento" e se separa do bocal solto de "Telefones"; a tinta mede 20 × 20 unidades (x 2–22, y 2–22) na caixa de 22 px, traço 1,7, e o glifo aparece 2× no HTML servido (rail e gaveta). O telefone de disco (quinta a nona rodadas) foi aposentado porque o dono não gostou do desenho; antes dele foram descartados o fone de atendimento (lia como fone de ouvido), o bocal + "?" (interrogação solta), o círculo com "i" (não dizia telefone) e o círculo com fone (fone dentro de um selo). No disco, eram três formas fechadas — monofone em `y 4,1–9,5`, base `3,3–20,7 × 12,4–19,9` com `rx="2"` e disco `r="2,55"` ; na **oitava rodada de 15/12/2026** o desenho foi refeito a partir das duas referências recebidas (escolhida a mais limpa): monofone em arco (`M4.2 8.4…`), base em sino (`M9.4 13.1…`) e um único anel de disco (`r="2"`), com vão entre fone e base para as duas formas não colarem a 22 px — as duas conchas e o berço da outra referência sumiriam no rail. Na **nona rodada de 15/12/2026** o glifo foi ampliado, sem trocar de desenho, porque a base em sino (só 10,6 unidades de largura) lia menor que os vizinhos no rail: o monofone ganhou `<g transform="translate(12 6.4) scale(1.22) translate(-12 -6.4)">` com `vector-effect="non-scaling-stroke"` (o traço 1,7 não afina com a escala) e a base voltou a ser retangular, `x 3,8–20,2 × y 12,7–20,6` (`rx="2,5"`), com disco `r="2,4"`; a tinta mede 19 × 18,1 unidades (17,4 × 16,6 px na caixa de 22 px), contra 19,6 × 16 do prédio, 16,2 × 16,2 do bocal e 17,2 × 17 do `#`. A gaveta do celular repete o item porque usa o mesmo `$destinos`. Em janela baixa o rail rola em silêncio (`overflow-y: auto`, sem barra) para o pé com Gestão não ser cortado.
11. **O painel de "Telefones úteis" é destino, não filha (15/12/2026).** Saiu o "voltar": com "Úteis" no rail, a página não é ramo de Comarcas. O cabeçalho é o mesmo das outras consultas — título, rótulo e ações (copiar link, Imprimir/Salvar PDF e favoritar a **página**, chave `UTEIS`) —, empilhado no painel de 378 px porque "Telefones úteis" + as ações não cabem numa linha só. **A lista agrupa os números por serviço** (nona rodada de 15/12/2026; antes era uma linha por número com o nome do serviço embaixo, quartas a oitavas rodadas): cada serviço é um `<li class="grupo-util">` com cabeçalho próprio (`.util-grupo-cabeca`) — nome do serviço em `.util-nome` (13 px, peso 500, `--text`; agora é um `h3`), contagem em `.util-grupo-conta` (10 px mono) só quando o serviço tem 2+ números e **uma** estrela de favorito à direita, alinhada à borda das pílulas —, seguido de uma `<ul class="lista-uteis-itens">` com uma `.linha-util` por número: quadrado de ícone de telefone, **o número em mono como título** e a pílula "copiar" à direita — sem a seta `›`, que na Sede abre a ficha do contato e aqui não teria destino. Os grupos são separados por fio `var(--rule)` e respiro (`.grupo-util + .grupo-util`), as linhas dentro do grupo por fio de 70%; o cabeçalho mede 44 px no desktop (56 px no celular, com a estrela real de 44 px) e as linhas 44–45 px / 58–59 px. Na **décima rodada de 15/12/2026** a linha centralizou ícone, número e pílula no mesmo eixo vertical (`align-items: center` e `.linha-util .contato-icone { margin-top: 0 }`; o `flex-start` com `margin-top: 1px` deixava o número 6,5 px acima do centro do ícone no desktop e o ícone 7 px acima do número no celular), e as duas notas de rodapé — "Nenhum destes números tem documento de origem — sem selo de procedência." e "11 números mascarados na demonstração: o X não disca." — saíram do painel (com `.uteis-nota` do CSS, `$mascarados`/`$semFonte` do controller e as chaves `mascarados`/`sem_fonte` de `ListarUteis`); o mascarado continua sem `tel:` e com o valor-botão de copiar. Cada número é uma linha (11 linhas para 11 números), com a âncora da chave na linha (`/uteis#UTL...` continua valendo). O número real é o próprio link `tel:`, na régua do `link-canal` das listas por canal; **o número mascarado não disca, então o próprio valor é o botão que copia** (herda `.contato-valor`, aviso "Número copiado" no toast), e a pílula "copiar" ao lado repete a ação — fora do link, para o toque não copiar quando quer ligar. O "discar" só do celular saiu porque o link já disca. `.cabeca-uteis` ganhou 12 px entre o rótulo e as ações (o respiro de 4 px do cabeçalho comum deixava os botões colados no texto). A caixa do título é **"Telefones úteis"** (caixa de frase; só "Úteis" no rail fica capitalizado por ser rótulo de uma palavra). Favoritar a página segue a regra do favorito de lugar: chave `UTEIS`, tipo `lista`, contexto "Espírito Santo", sem contagem — o número útil individual não é favoritável. A gaveta do celular passou a ficar acima do painel do mapa (`z-index` 600 > 500; o `.toast` em 560) porque o pé com "Gestão em breve" ficava por baixo do painel.
12. **Títulos que abrem o painel usam a mesma margem (15/12/2026).** O `h1` de 24 px tem a tinta começando 5 px abaixo da caixa de linha; para a margem superior ficar igual à esquerda (24 px), os cabeçalhos de **Comarcas, Sede, Telefones úteis e Busca** levam a classe `.cabeca-topo` (no `<header>`, não em `:first-child`, porque no celular o `.puxador` é o primeiro filho do painel) e `.painel-mapa .cabeca-topo h1 { margin-top: -4px; }`. Comarcas, Sede e Úteis já tinham `margin: 0`; Busca mantém a margem inferior; `.cabeca-municipio h1` foi normalizado para `margin: 0` como comarca/local. Os painéis filhos (comarca, local, contato, município) começam no voltar/trilha e não recebem `.cabeca-topo`.
13. **Cada serviço de "Telefones úteis" é um local favoritável (15/12/2026).** O nome do serviço agrupa um ou mais números — Escola de formação 2, Previdência (perícia) 3 — e funciona como um setor: o cabeçalho do grupo (`.util-grupo-cabeca`) leva o nome, a contagem (só com 2+ números) e a estrela, e os números ficam embaixo. A chave é `UTEIS-<slug do nome>` (`TelefoneUtil::chaveDoGrupo`, ex.: `UTEIS-PREVIDENCIA-PERICIA`); desde a nona rodada de 15/12/2026 há **uma estrela por grupo** (8 estrelas de serviço para 8 grupos, mais a da página), não mais 11 estrelas repetidas nas linhas com o nome sincronizadas pelo `favoritos.js`. Em `/favoritos/dados` o grupo resolve como tipo `setor`, contexto "Telefones úteis", `contatos` igual ao número de números e URL `/uteis#UTL...` do primeiro número do grupo. O número individual continua não favoritável (muda de valor como qualquer contato); a página inteira segue com a chave `UTEIS`.

