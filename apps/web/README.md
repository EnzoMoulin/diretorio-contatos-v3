# Aplicação — Diretório de Contatos v3

Laravel 13 + PHP 8.6 + Postgres 16 (o `composer.json` mantém o piso `^8.4`). A camada de banco, a
API de leitura e as telas da consulta pública estão versionadas; Pint, Larastan e Pest rodam no CI.

## O que já funciona

- `GET /` — o mapa municipal do IBGE (78 municípios; 73 locais geocodificados — os 72 fóruns e a Sede em nível de endereço) com os pinos
  de fórum e o pino da Sede, o brasão sobre o disco de Vitória, o inset e a legenda da Grande
  Vitória; a lista de comarcas na capa traz as 69 comarcas ativas (a Sede fica na sidebar e no
  mapa). A moldura da Direção A vale para todas as telas: topbar de 56 px, rail de 64 px com cinco
  destinos (Comarcas · Sede · Úteis · Listas · Favoritos), gaveta no celular, tema
  escuro padrão e claro em `ramal:tema`.
- `GET /comarca/{chave}`, `GET /local/{chave}` e `GET /contato/{chave}` — página da comarca, do
  local (fórum, Sede ou unidade, com os setores ancorados) e ficha do contato
  (`tel:` só no número real, `wa.me` só com o número completo); cada recorte imprime a ficha A4
  própria, na mesma moldura de papel das folhas de `/listas` (marca + data, olho em mono, título e
  contagem em Georgia, fios pretos e rodapé com a nota — papel branco, zero cor).
- `GET /busca` — busca global agrupada por tipo, com contagem, filtro `?tipo=` e paginação de 20
  em 20 na tela (`?pagina=`) — a API segue no teto de 20 —, com destaque do recorte no mapa;
  `GET /favoritos` lê os favoritos guardados no `localStorage`.
- `GET /listas` — índice das quatro folhas A4 no rail (entre Úteis e Favoritos), cada uma com a
  contagem do recorte inteiro: 1.019 telefones, 47 WhatsApp, 292 e-mails e 444 ramais.
- `GET /telefones/impressao`, `GET /whatsapp/impressao`, `GET /emails/impressao` e
  `GET /ramais/impressao` — as folhas A4 das listagens (1.019 / 47 / 292 contatos e 444 ramais;
  47, 3, 14 e 21 páginas medidas em A4), no recorte inteiro; aceitam `comarca`, `local`, `no` e `q`
  na URL (as quatro folhas, desde 19/12/2026; `ListarRamais` usa o mesmo `FiltroTexto`) e o
  `← Voltar` leva à origem do recorte — o local, a unidade/setor ou a comarca; sem recorte, a
  `/listas`. A comarca, o fórum/Sede e a unidade ligam as quatro folhas do próprio recorte pelo
  componente `x-folhas`. As quatro folhas têm duas colunas — o lugar à esquerda (unidade ·
  setor; nas de contato também a descrição como papel, "Geral", "Institucional"; origem embaixo
  quando difere) e o contato/ramal à direita (26% da largura; 46% na de e-mails), com o cabeçalho
  corrente repetido pelo `thead` em cada página. Todas seguem a ordem do catálogo local
  (`ordem_num`, `ordem_idx`), contato (`ordem_idx`) e `chave`; o Índice de ramais deixou o
  `so_digitos(valor)` em 19/12/2026 e os mascarados (`XXXX`) ficam onde o catálogo os põe. As telas
  `/telefones`, `/whatsapp`, `/emails` e `/ramais` saíram do rail e do código em 18/12/2026. `GET /municipio/{ibge}` responde
  302 para a comarca ativa, mostra o estado vazio com o município destacado nos 9 sem comarca e
  404 fora dos 78.
- `GET /uteis` — os 11 telefones úteis em 8 serviços, uma linha por número no formato da lista de
  contatos do local: ícone de telefone, número real como `tel:`, mascarado como botão de copiar;
  o painel tem copiar link, Imprimir/Salvar PDF e favorito por serviço (`UTEIS-<slug>`) além da
  página (`UTEIS`). A folha impressa é peça própria (`.ficha-impressao.ficha-uteis`), um bloco por
  serviço na moldura das listas — o painel da tela sai de cena no print.
- `GET /up` — health check do Laravel (usado pelo Render).
- `GET /api/v1/hierarquia`, `GET /api/v1/busca?q=&limite=`, `GET /api/v1/locais?comarca=&tipo=`,
  `GET /api/v1/locais/{chave}/nos` e `GET /api/v1/contatos` — API de leitura no contrato do v2;
  `docs/paridade-contrato-v2.md` registra as duas lacunas declaradas.
- `php artisan migrate --seed` — cria o administrador e carrega o seed mascarado do v2 quando ele
  existe; sem o arquivo, gera um conjunto sintético.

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
tier. As variáveis obrigatórias são `APP_KEY`, `APP_URL`, `DB_URL` e
`ADMIN_EMAIL`. **Das sementes, só o léxico sobe no boot** — ele é código
versionado e a busca depende dele; as tabelas de dado vêm do seed da v2,
carregado uma vez do host, porque o seed mora no repositório irmão.
