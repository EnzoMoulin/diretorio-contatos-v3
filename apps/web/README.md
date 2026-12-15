# Aplicação — Diretório de Contatos v3

Laravel 13 + PHP 8.4 + Postgres 16. A camada de banco (migrations) chegou no
PR #34; este é o esqueleto da aplicação, com Pint, Larastan e Pest ligados.

## O que já funciona

- `GET /` — capa com os totais do diretório (comarcas, fóruns, nós, telefones úteis).
- `GET /ramais?q=` — índice reverso dos 444 ramais, com comarca · local · unidade · setor,
  busca por número (prefixo curto incluído) e folha A4 própria.
- `GET /api/v1/hierarquia` — mesma leitura em JSON, no formato do contrato do v2
  (`docs/paridade/esperado.json`, rota `hierarquia`).
- `GET /api/v1/busca?q=&limite=` — busca por trigrama sobre comarcas, locais, nós,
  contatos e telefones úteis, com léxico de sinônimos (`SinonimoSeeder`). O
  contrato está no README da raiz, seção *Busca por sinônimos*.
- `GET /api/v1/locais?comarca=&tipo=` — os 73 locais (72 fóruns e a Sede `MUN0000`) na
  ordem do catálogo, com `nos` de primeiro nível e o total de `contatos`; é o mapa
  nome→chave que o comparador de contrato esperava.
- `GET /uteis` — os 11 telefones úteis na ordem do seed, **uma linha por número no formato da
  lista de contatos do local**: ícone de telefone, número em mono como título, `tipo · nome`
  embaixo e a pílula "copiar" à direita; o valor real é `tel:` no próprio valor e o mascarado é
  botão de copiar (mascarado não abre `tel:`); o painel tem copiar link, Imprimir/Salvar PDF e
  favoritar a página (chave `UTEIS`).
- `GET /municipio/{ibge}` — código IBGE de 7 dígitos: comarca ativa responde **302** para
  `/comarca/{chave}`; os 9 municípios sem comarca ganham o estado vazio com o mapa
  destacado; código fora dos 78 responde **404**.
- `GET /up` — health check do Laravel (usado pelo Render).
- **Mapa da consulta (item 5, fatia 2 — passos 1 a 3):** os 78 municípios do IBGE (UF 32) estão em
  `resources/malha/`, com crédito e data de coleta no README da pasta; a capa injeta os códigos
  IBGE das comarcas em `#malha-dados` e publica `window.__malha` (78 polígonos, 9 sem comarca).
  A home desenha o mapa com Leaflet (sem tiles), enquadra no maior múltiplo de 0,25 que cabe na
  área livre e publica `window.__mapa`; o inset da Grande Vitória, a legenda (base direita, também
  obstáculo do recorte) e o crédito vivem na mesma tela.
- **Moldura da consulta (Direção A):** todas as telas estendem `layouts/consulta.blade.php` —
  topbar de 56 px com marca, busca e selo de demonstração, rail de 64 px com os seis destinos
  (Comarcas · Sede · Telefones · Úteis · Ramais · Favoritos) e Gestão no pé, gaveta no celular.
  O conteúdo de cada tela ainda está na paleta provisória: a repintura é das próximas fatias do
  item 5.
- `php artisan migrate --seed` — cria o administrador e carrega o seed mascarado
  do v2 quando ele existe; sem o arquivo, gera um conjunto sintético.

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

Sem Docker, com PHP 8.4 e um Postgres 16 à mão, use um banco de teste separado:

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
