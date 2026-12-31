# Aplicação — Diretório de Contatos v3

Laravel 13 + PHP 8.6 + Postgres 16 (o `composer.json` mantém o piso `^8.4`). A camada de banco, a
API de leitura e as telas da consulta pública estão versionadas; Pint, Larastan e Pest rodam no CI.

## O que já funciona

- `GET /` — o mapa municipal do IBGE (78 municípios; 73 locais geocodificados — os 72 fóruns e a Sede em nível de endereço) com os pinos
  de fórum e o pino da Sede, o brasão sobre o disco de Vitória, o inset e a legenda da Grande
  Vitória; a lista de comarcas na capa traz as 69 comarcas ativas (a Sede fica na sidebar e no
  mapa). A moldura da Direção A vale para todas as telas: topbar de 56 px, rail de 64 px com quatro
  destinos (Comarcas · Sede · Úteis · Favoritos), gaveta no celular, tema
  escuro padrão e claro em `ramal:tema`.
- `GET /comarca/{chave}`, `GET /local/{chave}` e `GET /contato/{chave}` — página da comarca, do
  local (fórum, Sede ou unidade, com os setores ancorados) e ficha do contato
  (`tel:` só no número real, `wa.me` só com o número completo); o botão **Imprimir/Salvar PDF** de
  cada local imprime a ficha A4 em blocos inteira em um clique e a seta ao lado abre um menu com
  "Todos os canais" e os canais existentes naquele local (Telefones, WhatsApp, E-mails, Ramais),
  que abrem a mesma ficha recortada via `?imprimir=` — papel branco, zero cor, sem controles de
  tela; o evento `afterprint` limpa o `?imprimir=` da URL ao terminar.
- `GET /busca` — busca global agrupada por tipo, com contagem, filtro `?tipo=` e paginação de 20
  em 20 na tela (`?pagina=`) — a API segue no teto de 20 —, com destaque do recorte no mapa;
  `GET /favoritos` lê os favoritos guardados no `localStorage`.
- `GET /municipio/{ibge}` responde 302 para a comarca ativa, mostra o estado vazio com o município
  destacado nos 9 sem comarca e 404 fora dos 78. A aba `/listas` e as quatro folhas globais
  `*/impressao` saíram do rail e do código em 19/12/2026, e as telas `/telefones`, `/whatsapp`,
  `/emails` e `/ramais` já tinham saído em 18/12/2026; a busca inversa de um ramal ou contato é
  respondida por `/busca`, e o canal de um lugar sai pelo botão de imprimir do próprio local.
  `GET /api/v1/contatos` segue no ar com o mesmo contrato.
- `GET /uteis` — os 11 telefones úteis em 8 serviços, uma linha por número no formato da lista de
  contatos do local: ícone de telefone, número real como `tel:`, mascarado como botão de copiar;
  o painel tem copiar link, Imprimir/Salvar PDF e favorito por serviço (`UTEIS-<slug>`) além da
  página (`UTEIS`). A folha impressa é peça própria (`.ficha-impressao.ficha-uteis`), um bloco por
  serviço na moldura das listas — o painel da tela sai de cena no print.
- `GET /up` — health check do Laravel (usado pelo Render).
- `GET /admin` — backoffice Filament 5 (ADR-011): login pelo model `Usuario` (e-mail/senha; só
  `ativo` entra; `DEMO` lê, `ADMIN` escreve, `EDITOR` pelo escopo — papel único desde 29/12/2026,
  ADR-012), com a
  entrada `/admin/login` na identidade da Direção A (`App\Filament\Auth\Login`, views em
  `resources/views/filament/auth/`, tema Vite em `resources/css/filament/admin/`), e os Resources
  de **Comarcas**, **Locais**, **Unidades** (o Resource `No`, rota `/admin/nos`), **Contatos**, **Úteis** e **Usuários** — listar/buscar/filtrar e editar,
  consulta filtrada pelo escopo; Comarcas, Locais e Unidades sem criar nem apagar, enquanto **Contatos**
  e **Úteis** têm **Novo** e **Remover** (chave sequencial `C######`/`UTL####`, procedência
  `criação manual`, `historico.acao = criar`/`remover`; o `delete` sai só para quem editaria, e
  Úteis é global, então só o escopo total cria e apaga — o demo lê) e **Usuários** tem **Novo
  usuário** e edição de nome, e-mail, papel, situação e nova senha, sem apagar — a conta é
  desativada por **Ativo**; qualquer usuário ativo lê, só ADMIN ativo cria e edita
  (`UsuarioPolicy`); na lista, o e-mail aparece e entra na busca para o ADMIN, mas fica oculto e
  fora da busca para o DEMO —, e o **Salvar** dos
  formulários longos fica fixo no rodapé e repetido no topo; no grupo **Controle**, **Conferência**
  (`/admin/conferencia`: fila de reconferência com
  a ação `✓ Conferir`, que grava `conferido_em`/`conferido_por` e o histórico), **Histórico**
  (`/admin/historico`: trilha do dado com autor, ação e antes/depois; toda edição dos Resources
  grava ali) e **Pedidos de acesso** (`/admin/pedidos`: fila de pedidos de acesso com **Aprovar** — vincula o
  usuário do e-mail e concede o escopo pedido — e **Recusar** com motivo obrigatório, só para ADMIN
  ativo; o demo lê). A entrada `/admin` é a **Visão geral** (aba e título desde 29/12/2026), um
  dashboard em três blocos: **Resumo da base** (contagem e link de cada lista do menu, pelo escopo de
  quem olhou — Telefones úteis só para ADMIN/DEMO), **Fila de trabalho** (Conferência e Pedidos de
  acesso pendentes, com o mesmo texto do subtítulo das telas) e **Últimas mudanças** (seis linhas do
  histórico com a mudança inteira e atalho para a trilha). As seis listas de recursos mostram a
  contagem do escopo e o que listam como legenda na faixa da busca (16 px a partir de 1200 px; 14 px abaixo disso) — sem trilha nem
  subtítulo de página —, com a coluna de ações presa à direita (`position: sticky`) e os botões
  centralizados na célula ("Editar", "Conferir", "Aprovar", "Recusar"), Chave/CEP/
  Chave/Documento ocultas por padrão em "Alternar colunas" e as três colunas de nome de Unidades
  (Unidade, Local e Unidade pai) quebrando linha (`wrap()`) para a tabela caber a 1366 px mesmo com
  nomes de unidade de até 160 caracteres;
  Conferência, Histórico e Pedidos de acesso também mostram o progresso da base como legenda na
  toolbar, sem subtítulo sob o título (29/12/2026), e a Visão geral não
  tem subtítulo. O grupo da sidebar é **Canais** (Contatos e Telefones úteis). A sidebar traz **Unidades** (SVG próprio de
  organograma) e **Telefones úteis** (fone com ondas, o mesmo do rail público) — os dois com SVG
  próprio 24×24 no menu e no cartão do resumo — e **Pedidos de acesso**. Sem import/export de planilha.
- `GET /api/v1/hierarquia`, `GET /api/v1/busca?q=&limite=`, `GET /api/v1/locais?comarca=&tipo=`,
  `GET /api/v1/locais/{chave}/nos` e `GET /api/v1/contatos` — API de leitura no contrato do v2;
  `docs/paridade-contrato-v2.md` registra as duas lacunas declaradas.
- `php artisan migrate --seed` — cria o administrador, carrega o seed mascarado do v2 quando ele
  existe (sem o arquivo, gera um conjunto sintético) e cria dois pedidos sintéticos da demo quando
  `pedidos` está vazia (`PedidoSeeder`).

Em produção as contas não vêm do seed: o entrypoint não roda o `UsuarioSeeder` e o painel do Render
não define `ADMIN_EMAIL`/`ADMIN_SENHA`, então a conta `ADMIN` e a conta `DEMO` foram criadas uma vez
no Neon pela Action `CriarUsuario` (com `auditoria`). A credencial do perfil `DEMO` é publicada no
README da raiz para o recrutador explorar o painel sem escrever; a do `ADMIN` fica fora do repositório.

## Subir com Sail

```bash
cp .env.example .env
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
```

A aplicação fica em `http://localhost` e o Mailpit em `http://localhost:8025`.

## Assets (Vite + Tailwind + Alpine)

As views usam `@vite`, então a tela só renderiza com o manifesto de assets no lugar:

```bash
npm install
npm run build     # grava public/build/manifest.json
npm run dev       # ou: servidor do Vite com recarga, durante o desenvolvimento
```

Sem o manifesto, qualquer rota de tela volta `Vite manifest not found` — o `/up` continua
respondendo, então o erro não aparece no health check. Na imagem Docker o build roda no stage
`assets`; no CI, o job de acessibilidade roda `npm ci && npm run build` antes de medir.

O mapa tem entrada própria (`resources/js/mapa.js`, carregada só pela capa) e a malha do IBGE
sai como asset com hash no nome (`assets/uf32-municipios-*.geojson`): o GeoJSON não entra no
bundle e o cache é por conteúdo. O Leaflet vem por `import` na mesma entrada (o CSS dele também),
e o mapa é vetorial puro — sem tile externo, sem requisição a terceiro.

No GeoJSON do IBGE, Vitória é um `MultiPolygon` que inclui **Trindade e Martim Vaz** (lng ≈ -29,3).
O arquivo versionado fica íntegro; o desenho corta a geometria fora da janela do litoral
(`semIlhasLonge()` em `mapa.js`, mesma janela do protótipo) para o enquadramento medir o continente.

O painel tem duas entradas próprias no mesmo `npm run build`: `resources/css/filament/admin/theme.css`
(o CSS do Filament via `@import` + o `login.css` da entrada) e `resources/js/filament/admin.js` (as
fontes Fontsource do site — Space Grotesk e JetBrains Mono, sem CDN), ligadas pelo `viteTheme()` do
`AdminPanelProvider`. O `theme.css` também leva os tokens da Direção A ao miolo do painel (27/12/2026): o escuro é o padrão
via `defaultThemeMode(ThemeMode::Dark)` no `AdminPanelProvider` (28/12/2026; antes o `html.fi` do tema
sobrepunha o `--default-theme-mode` inline do layout), o seletor tem só claro e escuro (a view própria
tira o "sistema"; 28/12/2026) e o claro só entra por `ramal:tema`; o `admin.js` mantém `ramal:tema` e
`filament:theme:mode` em sincronia nos dois sentidos — o seletor do Filament grava no site e o botão do
site vale no painel; a estrutura do Filament não muda. A etapa `assets` da imagem copia `vendor/filament` (o
`theme.css` importa o CSS dos nove pacotes do vendor — a etapa não roda composer) e `app/` (o
`@source` do tema). Os assets
publicados do Filament (`public/css/filament/`, `public/js/filament/`, `public/fonts/filament/`) não
são versionados: rode `php artisan filament:assets` uma vez no ambiente local; a imagem já roda no
build (sem eles o `/admin/login` fica sem CSS). O JavaScript do Livewire não depende desse comando:
ele sai por rota do Laravel (`/livewire-<hash>/livewire.min.js?id=…`) e o nginx da imagem precisa
cair no `index.php` quando o `.js` pedido não existe em `public/` — ver **Produção**.
O `render.yaml` fixa `APP_LOCALE=pt_BR` porque a imagem não leva `.env` e o painel sairia em inglês.

O administrador é criado com `ADMIN_EMAIL`. Se `ADMIN_SENHA` estiver vazio, o
seeder gera uma senha aleatória e a imprime **uma única vez** no terminal; copie
antes de fechar a saída do comando.

## Seed real x sintético

O seed mascarado do v2 não é copiado para este repositório. O seeder procura,
nesta ordem:

1. `SEED_JSON` (caminho absoluto ou relativo);
2. o irmão `../../../diretorio-contatos-v2/seed_mascarado.json` (no host);
3. se nenhum existir, gera 3 comarcas, 4 fóruns, 4 nós e 12 contatos sintéticos.

O caminho relativo vale para rodar no host. No contêiner do Sail, `apps/web` é o
único código montado: `../../..` vira `/` e o irmão só existe em
`/diretorio-contatos-v2` se o volume correspondente estiver descomentado no
`compose.yaml`. Sem ele, o seeder avisa e cai nos 12 sintéticos.

Para carregar o seed real a partir do clone do v2:

**No host, sem Sail:**

```bash
SEED_JSON=../../../diretorio-contatos-v2/seed_mascarado.json \
    php artisan db:seed --class=DiretorioSeeder
```

**Com Sail**, com o volume do repo irmão descomentado:

```bash
SEED_JSON=/diretorio-contatos-v2/seed_mascarado.json \
    ./vendor/bin/sail artisan db:seed --class=DiretorioSeeder
```

O seeder é idempotente por `chave` (roda de novo sem duplicar).

O `SinonimoSeeder` não depende do seed do v2: o léxico de busca é dado de
referência e entra em todo `migrate --seed`, sintético ou real.

## Testes, estilo e tipos

Dentro do Sail:

```bash
./vendor/bin/sail artisan test --compact
./vendor/bin/sail exec laravel.test vendor/bin/pint --test
./vendor/bin/sail exec laravel.test vendor/bin/phpstan analyse
```

Sem Docker, com PHP 8.6 e um Postgres 16 à mão, use um banco de teste separado:

```bash
DB_DATABASE=diretorio_teste php artisan test --compact
```

Os testes usam `RefreshDatabase` e rodam em Postgres — não em SQLite — porque a
busca do v3 usa `pg_trgm` e `unaccent`, que o SQLite não tem.

## Produção

O `Dockerfile` embute nginx + php-fpm e é o runtime do Render (`render.yaml`
aponta para `apps/web/`). O entrypoint roda `config:cache`, `migrate --force` e
a semente do léxico de sinônimos (`db:seed --class=SinonimoSeeder`) antes de
abrir a porta; é o que substitui o pre-deploy command, que não existe no free
tier. O build da imagem roda também `php artisan filament:assets` (publica o CSS,
o JS e as fontes do Filament) e o `render.yaml` fixa `APP_LOCALE=pt_BR`. O nginx
da imagem serve `css`/`js`/fontes/imagens com cache de 7 dias, mas quando o arquivo
não existe em `public/` cai no `index.php` (`try_files $uri /index.php?$query_string`);
o JavaScript do Livewire 4 é rota do Laravel (`/livewire-<hash>/livewire.min.js?id=…`),
não arquivo em `public/`, e com `try_files … =404` nesse regex o `/admin/login`
ficava sem Livewire — submit nativo GET com e-mail e senha na URL e o botão de
mostrar senha (Alpine) sem funcionar. O job `imagem` do `testes.yml` busca esse
script atravessando o nginx para não voltar. As variáveis obrigatórias são `APP_KEY`, `APP_URL` (a URL pública, com
`https://`) e `DB_URL`. **Atrás do proxy do Render o app confia no
`X-Forwarded-Proto`** (proxies em `config/trustedproxy.php`: loopback e faixas privadas,
sobrescreva com `TRUSTED_PROXIES`) e força `https` com `APP_ENV=production`
(`AppServiceProvider`): sem isso as URLs geradas saem em `http://` e o navegador bloqueia
CSS e JS como mixed content. Em produção o `render.yaml` liga `SESSION_SECURE_COOKIE` e
`SESSION_ENCRYPT`; o `/healthz` pede `X-Saude-Token` quando `SAUDE_TOKEN` está definido.
**Das sementes, só o léxico sobe no boot** — ele é código versionado e a busca
depende dele; as tabelas de dado vêm do seed da v2, carregado uma vez do host,
porque o seed mora no repositório irmão.
