# Auditoria Técnica — `diretorio-contatos-v3`

## Fase 1: Auditoria e Revisão do Sistema

- **Repositório:** `diretorio-contatos-v3` (monorepo: app Laravel em `apps/web`, DDL em `db/`, scripts em `scripts/`, testes de UI/medição em `tests/`)
- **Commit auditado:** marco `2c6c23c0` — `feat(ui): marca no eixo da sidebar e gaveta no celular (#232–#235)` (30/12/2026), árvore de trabalho limpa — a mesma árvore do topo auditado de 30/12; a cauda do histórico foi reescrita em 31/12/2026 e o marco preserva o conteúdo
- **Data da auditoria:** 31/12/2026
- **Stack observada:** PHP 8.6.0, Laravel 13.49.0, Filament 5.12.7, Livewire 4.4.13, PostgreSQL, Blade/Alpine.js/Tailwind/Vite; utilitários em Python e Node
- **Escopo desta fase:** somente leitura e análise (4 eixos da Fase 1). Nenhum arquivo de código, teste ou configuração foi alterado. O único arquivo criado é este relatório.
- **Fase 2:** executada em 31/12/2026 — os 18 achados foram tratados (A-01 a B-11 no código/configuração; B-12 mantido e documentado, sem Redis/fila no Render free) e a suíte foi a **432 testes / 3.087 asserções**; estado detalhado no histórico do `README.md`.

---

## 1. Sumário executivo

| Severidade | Quantidade | Achados |
|---|---:|---|
| **Crítico** | 0 | — |
| **Alto** | 2 | `A-01` XSS armazenado pela folha de impressão; `A-02` erro 500 ao criar contato com a Sede (`MUN0000`) |
| **Médio** | 4 | `M-01` ausência de rate limiting; `M-02` corridas em aprovação de pedido/concessão de acesso; `M-03` N+1 na comarca; `M-04` N+1 no histórico |
| **Baixo** | 12 | `B-01` a `B-12` (hardening, performance e manutenibilidade) |
| **Total** | **18** | |

**Leitura executiva:**

1. **Não foi encontrado achado Crítico.** Não há segredo versionado, injeção de SQL, bypass de autenticação ou autorização no caminho público encontrado nesta inspeção. Os controles de escopo, Policies, mass assignment e trava de chaves estão consistentes e cobertos pela suíte.
2. **O achado Alto mais relevante é um XSS armazenado (A-01).** O escape de CSS da folha de impressão não neutraliza `</style>`; o nome de um local ou comarca (editável no painel por quem tem escrita no escopo) entra literal em `<style>` no `<head>` de **toda página pública** daquele local/comarca.
3. **A-02 é uma quebra funcional do painel:** com os dados reais (que incluem a Sede `MUN0000`, sem comarca), a tela de novo contato avalia `$local->comarca->nome` e emite warning/erro de propriedade em `null` para o ADMIN (escopo total).
4. **Médios** concentram riscos de disponibilidade/custo (sem throttling em nenhuma rota pública, inclusive o endpoint de CEP que chama a BrasilAPI e grava no cache) e N+1 reais, ambos sem impacto de segurança direto.
5. **Qualidade:** os portões configurados estão verdes — PHPStan nível 5 sem erros, Pint (PSR-12) sem violações e Pest com **403 testes / 2.940 asserções aprovados** (3 avisos reportados pelo runner). O código é bem organizado (Actions, Policies, EscopoResolvido, histórico, auditoria); as dívidas são localizadas.

### Portões executados nesta auditoria

| Ferramenta | Comando | Resultado |
|---|---|---|
| PHPStan / Larastan (nível 5) | `vendor/bin/phpstan analyse --no-progress --memory-limit=1G` | 0 erros |
| Pint (PSR-12) | `php vendor/laravel/pint/builds/pint --test` | aprovado |
| Pest | `php artisan test --compact` | 403 testes, 403 aprovados, 2.940 asserções, 51,3 s, 3 avisos |

---

## 2. Escopo, método e limitações

**Eixos cobertos (conforme o anexo):**

1. Arquitetura e qualidade de código;
2. Segurança (OWASP Top 10 e boas práticas);
3. Performance e escalabilidade;
4. Resiliência e edge cases.

**Método:** inspeção manual de rotas, bootstrap, configuração, controllers web e de API, Requests/Resources, Actions, Models, Policies, Escopo, componentes Filament (Resources, Pages, Widgets, Auth), views Blade, JavaScript de `resources/js`, DDL (`db/schema.sql`), migrations, seeders, `render.yaml`, Docker/Nginx/entrypoint e scripts operacionais; execução dos portões acima; verificações de runtime via `artisan tinker` (configuração efetiva de sessão/CORS e chamada ao método de opções do formulário de contato); consulta somente leitura ao banco local (`69` comarcas, `73` locais — `72` fóruns + `1` Sede `MUN0000` com `comarca_id = null`, `2` fóruns no máximo por comarca).

**Limitações:**

- Não foi executado teste de intrusão/DAST nem payload em navegador real nesta fase; o `A-01` está confirmado por leitura de código e o `A-02` por execução do método via reflection (warning observado).
- Não foi executada análise automatizada de código morto nem auditoria de CVEs de dependências (`composer audit` / `npm audit`).
- Os testes do Pest foram executados contra o banco de teste local; nenhum arquivo de código, teste ou configuração do projeto foi modificado.

---

## 3. Achados — Alto

### A-01 — XSS armazenado via nome de local/comarca na folha de impressão

- **Severidade:** Alto
- **Eixo:** Segurança — XSS armazenado (OWASP A03)
- **Localização:**
  - `apps/web/resources/views/partials/folha-margens.blade.php:7-11`, `:20`, `:45`
  - `apps/web/resources/views/local.blade.php:547-549`
  - `apps/web/resources/views/comarca.blade.php:273-275`
  - `apps/web/resources/views/layouts/consulta.blade.php:105`
  - `apps/web/resources/views/local.blade.php:400` e `comarca.blade.php:141` (a seção `ficha-impressao` é sempre renderizada)
  - `apps/web/app/Filament/Resources/Locais/Schemas/LocalForm.php:35-39`
  - `apps/web/app/Filament/Resources/Comarcas/Schemas/ComarcaForm.php:17-20`
  - `apps/web/app/Policies/DiretorioPolicy.php:99-103`
- **Evidência:**
  - `folha-margens.blade.php` define `$escaparCss` escapando apenas barra invertida, aspas duplas e quebras de linha (`:7-11`), e imprime o valor **sem escape HTML** (`{!! $escaparCss($topo) !!}` em `:20` e `:45`) dentro de um bloco `<style>`.
  - O partial é incluído sem condição na seção de ficha A4 das telas de local (`local.blade.php:547-549`, usando `$local['nome']`) e de comarca (`comarca.blade.php:273-275`, usando `$comarca['nome']`), e empurra o estilo para `@stack('estilos')` no `<head>` (`layouts/consulta.blade.php:105`). Logo, o `<style>` com o nome do registro é emitido no carregamento normal da página pública — não só na impressão.
  - `LocalForm` e `ComarcaForm` aceitam qualquer caractere no campo `nome` (apenas `required`, `maxLength(120)` e `trim`). `DiretorioPolicy::editar` autoriza `update` para qualquer papel com `escreve` e escopo cobrindo o registro (`:99-103`).
  - Em HTML, o parser encerra o elemento `<style>` ao encontrar o texto `</style>`, mesmo dentro de uma string CSS. Um nome como `</style><script src="//exemplo"></script>` (36 caracteres, cabe no limite de 120) sai do bloco de estilo e vira marcação executável.
- **Impacto:**
  - Um usuário autenticado com permissão de escrita no painel (ADMIN, GESTOR_COMARCA ou EDITOR coberto pelo escopo) pode injetar script que roda para **qualquer visitante** da página pública do local/comarca — inclusive administradores que abrirem a página, o que potencialmente permite ações autenticadas em nome deles (CSRF token/Livewire e DOM acessíveis; o cookie de sessão é `HttpOnly`, mas o script pode agir na origem).
  - O mesmo vetor serve para desfiguração persistente e para capturar dados exibidos na página. Exige conta com escrita no escopo, então não é explorável anonimamente — por isso **Alto** e não Crítico.
- **Solução sugerida:**
  1. Escapar também os caracteres que encerram o elemento HTML no contexto `raw text` do `<style>`: trocar `<` por `\3C ` e `>` por `\3E ` (além de `\`, `"`, `\n`, `\r`) — ou seja, um escape de CSS válido para string, não apenas para aspa.
  2. Em paralelo, restringir o formato de `nome` de local/comarca (`alpha_dash`/regra que rejeite `<`, `>` e quebras) nos formulários e/ou sanitizar na entrada.
  3. Adicionar teste de regressão renderizando a página de um local cujo nome contenha `</style><script>` e afirmando que o HTML final não contém a sequência literal `</style><script` e mantém o texto visível/escapado.
  4. Avaliar `Content-Security-Policy` (ver `B-08`) como defesa em profundidade.

### A-02 — Erro 500 ao abrir "Novo contato" com dados reais: Sede sem comarca

- **Severidade:** Alto (funcional)
- **Eixo:** Resiliência / Edge cases (dados válidos pelo domínio)
- **Localização:**
  - `apps/web/app/Filament/Resources/Contatos/Schemas/ContatoForm.php:181` (e `:174-183`)
  - `apps/web/db/schema.sql:116` e `:126` (`comarca_id` é `NULL` exatamente na Sede; `CHECK local_forum_tem_comarca`)
  - `apps/web/database/seeders/DiretorioSeeder.php:64` (trata `MUN0000` como Sede)
- **Evidência:**
  - `opcoesDeLocal()` carrega os locais com `->with('comarca:id,nome')` e mapeia cada opção com `$local->id => $local->comarca->nome.' — '.$local->nome` (`ContatoForm.php:174-183`). Para a Sede `MUN0000`, `$local->comarca` é `null` por desenho do schema (`db/schema.sql:126`).
  - Chamada direta ao método (escopo total de ADMIN) no banco local retornou: `Attempt to read property "nome" on null in app/Filament/Resources/Contatos/Schemas/ContatoForm.php on line 181`, processando 73 locais.
  - Em produção `APP_DEBUG=false` e o handler do Laravel converte warnings em exceção; a avaliação das opções acontece ao renderizar o `Select` da seção "Onde fica" (`ContatoForm.php:29-44`, visível na criação), derrubando a página de criação de contato para quem tem escopo total (ADMIN).
  - O problema não aparece em testes atuais porque as factories usam locais `FORUM` com comarca (`tests/Feature/PainelContatosTest.php` não exercita a Sede).
- **Impacto:**
  - ADMIN não consegue cadastrar contato pelo painel com a base semeada (erro 500 em `/admin/contatos/create`), afetando o fluxo principal de manutenção do diretório.
  - Editores com escopo restrito que incluam a Sede também são afetados.
- **Solução sugerida:**
  - Fallback explícito no rótulo: `($local->comarca?->nome ?? 'Sede').' — '.$local->nome` (ou exibir apenas `$local->nome` para `tipo = 'SEDE'`).
  - Adicionar teste de Feature/Livewire que crie um local `SEDE` sem comarca (ou use `DiretorioSeeder`) e renderize `CreateContato` como ADMIN, verificando 200 e a presença da opção da Sede.

---

## 4. Achados — Médio

### M-01 — Nenhuma rota pública tem rate limiting; CEP e busca amplificam custo

- **Severidade:** Médio
- **Eixo:** Segurança (A05/CWE-770) e escalabilidade
- **Localização:**
  - `apps/web/routes/api.php:10-26`
  - `apps/web/routes/web.php:18`, `:23`, `:27`, `:34`, `:38`, `:43`, `:48`
  - `apps/web/bootstrap/app.php:25-37` (não há `throttleApi()` nem middleware `throttle` no grupo `api`; confirmado em `vendor/laravel/framework/src/Illuminate/Foundation/Configuration/Middleware.php:122`, `:517`: `throttle:api` só entra se `$apiLimiter` for definido)
  - `apps/web/app/Support/Cep.php:41-56`
  - `apps/web/app/Http/Controllers/FavoritosController.php:34-41`
- **Evidência:**
  - Todas as rotas de `/api/v1/*` e as páginas de consulta estão sem qualquer middleware de limitação de taxa. O comentário em `bootstrap/app.php:19-21` sugere que `/healthz` ficaria fora do throttle do grupo `api`, mas o grupo `api` não tem throttle configurado.
  - `Cep::coordenadas` consulta a BrasilAPI (`timeout(4)`) a cada CEP ainda não cacheado e grava `cep:<cep>` na tabela `cache` por 30 dias, inclusive resultado negativo (`Cep.php:53-55`). Um cliente anônimo com CEPs válidos distintos gera uma chamada externa e uma linha de cache por requisição (o espaço de CEPs é grande), sem limite.
  - `GET /busca`, `/balcao`, `/favoritos/dados` (até 50 chaves, `FavoritosController:34-41`) e `/api/v1/contatos` (até 200 itens por página) disparam consultas pesadas (busca trigram/CTE e montagem em PHP).
- **Impacto:**
  - Abuso trivial do serviço em Render free + Neon: esgotamento de conexões/compute do banco, crescimento descontrolado da tabela `cache` e consumo da cota da BrasilAPI; lentidão para usuários legítimos. É um risco de disponibilidade/custo, não de alteração de dados.
- **Solução sugerida:**
  - Definir `RateLimiter::for('api', ...)` em `AppServiceProvider` e habilitar `$middleware->throttleApi('api')` em `bootstrap/app.php`; aplicar `throttle` também ao grupo `web` (ou pelo menos em `/busca`, `/balcao`, `/favoritos/dados`) e um limite mais estrito para requisições que usam CEP (ex.: `throttle:cep` por IP).
  - Retornar 429 com JSON em `/api/*` (já coberto por `shouldRenderJsonWhen` em `bootstrap/app.php:38-40`).
  - Testes: `Feature/RateLimitTest` batendo no limite e verificando `429`.

### M-02 — Condição de corrida em `AprovarPedido` e em `ConcederAcesso`

- **Severidade:** Médio
- **Eixo:** Resiliência — concorrência
- **Localização:**
  - `apps/web/app/Actions/AprovarPedido.php:34-51`
  - `apps/web/app/Actions/ConcederAcesso.php:33-45`
  - `apps/web/database/migrations/0001_01_01_000001_criar_identidade_e_escopo.php:43` (unique em `acessos`)
  - `apps/web/database/migrations/0001_01_01_000001_criar_identidade_e_escopo.php:64` (status de `pedidos`)
- **Evidência:**
  - `AprovarPedido` lê `$pedido->status` do objeto já carregado **dentro** da transação, sem `lockForUpdate` (`:34-37`), cria/concede e salva o status com `forceFill(...)->save()` incondicional (`:45-51`). Duas aprovações concorrentes do mesmo pedido passam as duas pela checagem. Se o usuário já existe e o pedido não tem `alvo_chave`, ambas gravam `aprovado` e duplicam a linha de auditoria `pedido.aprovado`; se há `alvo_chave`, a segunda pode colidir no unique de `acessos` e falhar com `QueryException` (500), não com erro de domínio.
  - `ConcederAcesso` faz `firstOrNew` (`:33-37`) seguido de `save()` (`:45`) sem lock; duas concessões simultâneas do mesmo `(usuario_id, nivel, alvo_chave)` podem disputar o índice único da migration `:43`, resultando em exceção.
  - O fluxo de criação de contato/util já usa `pg_advisory_xact_lock` para chaves (`CriarContato.php:90`, `CriarUtil.php:67`); o mesmo cuidado não foi aplicado a pedidos/acessos.
- **Impacto:**
  - Erros 500 esporádicos sob clique duplo/duas abas/dois administradores; auditoria duplicada ou tentativas de aprovação que falham sem mensagem amigável. Não há escalada de privilégio (o unique e a Policy seguem valendo), mas há inconsistência de UX/relatórios.
- **Solução sugerida:**
  - Dentro da transação, recarregar o pedido com trava: `$atual = Pedido::query()->lockForUpdate()->findOrFail($pedido->id);` e checar `$atual->status !== 'pendente'`; usar `$atual` no restante.
  - Para `ConcederAcesso`, usar `Acesso::firstOrCreate([...], [...])` capturando `Illuminate\Database\UniqueConstraintViolationException` para devolver o registro existente; ou `insertOrIgnore` + leitura.
  - Teste de regressão: chamar `AprovarPedido` duas vezes (sequencial e com `DB::beginTransaction` concorrente via dois processos, se viável) e garantir que a segunda chamada lança `DomainException` e a auditoria tem uma única entrada.

### M-03 — N+1 em `ObterComarca` ao montar a ficha A4 dos fóruns

- **Severidade:** Médio (performance; impacto atual limitado)
- **Eixo:** Performance — consultas N+1
- **Localização:**
  - `apps/web/app/Actions/ObterComarca.php:126-128`
  - `apps/web/app/Actions/ObterLocal.php:124-127` (chamada inicial de `ObterLocal::executar`), `:164`, `:399` (CTEs recursivas)
- **Evidência:**
  - `ObterComarca` percorre `$foruns` e chama `$this->obterLocal->executar($forum['chave'])` para cada fórum (`:126-128`), mesmo sem parâmetro de impressão — a ficha é montada em toda requisição da página da comarca.
  - Cada `ObterLocal::executar` refaz as consultas de local, nós (CTE recursiva), contatos e ficha (outra CTE recursiva). Hoje o banco local tem 72 fóruns em 69 comarcas e no máximo **2 fóruns por comarca** (Vitória, Vila Velha e Viana), então o pior caso é ~1 + 2 × (várias consultas) em vez de um carregamento em lote — custo pequeno hoje, mas cresce linearmente e soma latência do Neon.
- **Impacto:**
  - Latência extra na página da comarca e na folha A4; desperdício de consultas idênticas já cobertas por `ListarComarcas`/`ObterLocal`.
- **Solução sugerida:**
  - Criar um método de lote (`ObterLocal::paraVarios(array $chaves)`) que carregue nós e contatos de todos os fóruns da comarca em 2–3 consultas, ou fazer `ObterComarca` reutilizar os dados já carregados por `ListarComarcas` (que já tem contagens e a árvore). 
  - Medir com `DB::listen`/`QueryExecuted` em teste de Feature e fixar o número máximo de consultas para a comarca com mais fóruns (regressão de N+1).

### M-04 — N+1 em `Historico::autorLegivel` nas telas do painel

- **Severidade:** Médio
- **Eixo:** Performance — consultas N+1
- **Localização:**
  - `apps/web/app/Models/Historico.php:144-156` (`:154` é a consulta)
  - `apps/web/app/Filament/Pages/Historico.php:90`
  - `apps/web/app/Filament/Widgets/UltimasMudancas.php:64`
- **Evidência:**
  - `autorLegivel()` resolve o nome do autor opaco (`usr_00042:admin`) com `Usuario::query()->whereKey(...)->value('nome')` a cada chamada (`Historico.php:150-154`), sem cache por requisição.
  - A coluna `autor` da página de Histórico (`Historico.php:90`) e do widget de últimas mudanças (`UltimasMudancas.php:64`) chama `formatStateUsing` linha a linha. Uma página com 25 registros de 5 autores distintos executa 25 consultas (uma por linha), quando bastaria 1 consulta para os ids distintos ou uma memoização.
- **Impacto:**
  - Consultas extras no banco a cada abertura de Histórico e do dashboard; cresce com o número de linhas paginadas.
- **Solução sugerida:**
  - Memoizar por request (`static` array em `autorLegivel` ou cache no componente) e/ou resolver os autores em lote no `getTableRecords()`/widget com `whereIn` sobre os `usr_<id>` coletados.
  - Alternativamente, guardar o `ator_id` como FK separado ou replicar o nome no momento do registro. Teste com `DB::listen` garantindo consultas O(1) por página.

---

## 5. Achados — Baixo

### B-01 — Cookie de sessão sem `Secure` e sessão sem criptografia em produção

- **Severidade:** Baixo
- **Eixo:** Segurança — configuração de transporte/sessão
- **Localização:** `apps/web/config/session.php:172` (`'secure' => env('SESSION_SECURE_COOKIE')`), `:50` (`'encrypt' => env('SESSION_ENCRYPT', false)`); `render.yaml:21-55` (não define `SESSION_SECURE_COOKIE`); `apps/web/app/Providers/AppServiceProvider.php:41-43` (força apenas o esquema das URLs); `apps/web/docker/producao/nginx.conf.template:18-20` (sem HSTS)
- **Evidência:** No runtime local, `config('session.secure')` é `null`; o `Cookie` do Symfony só marca `Secure` quando o valor é `true`/inferido por `$_SERVER['HTTPS']`, e o construtor recebe `null` (`vendor/laravel/framework/src/Illuminate/Session/Middleware/StartSession.php:211-222`; `vendor/symfony/http-foundation/Cookie.php:144`, `:426-428`, `secureDefault = false` em `:29`). O `render.yaml` não define a variável.
- **Impacto:** Se o usuário alcançar o app por `http://` (link antigo, digitação manual) antes do redirecionamento do proxy, o cookie de sessão (não `HttpOnly`? — `http_only` é `true`; o problema é o envio sobre HTTP por falta de `Secure`) pode trafegar em claro; sem HSTS não há garantia de upgrade. A sessão em banco (`SESSION_DRIVER=database`) não é criptografada por padrão (`session.encrypt=false`), o que expõe o payload a quem tiver leitura do banco.
- **Solução:** definir `SESSION_SECURE_COOKIE=true` em `render.yaml` (e nos testes, quando aplicável), avaliar `SESSION_ENCRYPT=true` e HSTS no proxy/nginx; documentar em `.env.example`.

### B-02 — CORS padrão do framework aberto (`*`) em `/api/*`

- **Severidade:** Baixo
- **Eixo:** Segurança — configuração de CORS
- **Localização:** `config/cors.php` inexistente no app; padrão do framework em `vendor/laravel/framework/config/cors.php:18-32`; rotas em `apps/web/routes/api.php:10-26`
- **Evidência:** Runtime confirmou `paths = ["api/*", "sanctum/csrf-cookie"]`, `allowed_origins = ["*"]`, `supports_credentials = false`. O caminho `sanctum/csrf-cookie` está no default mesmo sem Sanctum instalado.
- **Impacto:** Baixo porque a API é somente leitura pública (`GET`) e não usa credenciais; ainda assim, qualquer site pode consumir a API de terceiros e o CORS fica mais permissivo do que o necessário (métodos/headers `*`).
- **Solução:** publicar `config/cors.php` restringindo `paths` a `['api/*']`, métodos a `['GET', 'OPTIONS']`, origens ao domínio do serviço (ou lista de parceiros) e headers apenas os usados.

### B-03 — `ListarComarcas` refaz 3 consultas (incluindo CTE/json) em toda página

- **Severidade:** Baixo
- **Eixo:** Performance — oportunidade de cache
- **Localização:** `apps/web/app/Actions/ListarComarcas.php:169`, `:260`, `:339` (`DB::select` em `comarcas()`, `pinos()`, `estruturaCentral()`); chamado por `InicioController.php:15`, `ComarcaController.php:43`, `LocalController.php:34`, `ContatoController.php:20`, `UteisController.php:14`, `MunicipioController.php:26`
- **Evidência:** O menu/legenda lateral é o mesmo conjunto de comarcas, pinos e estrutura central para todas as páginas, mas é recalculado a cada requisição com três `DB::select` (um deles com `WITH RECURSIVE` e `json`).
- **Impacto:** Latência desnecessária em todas as telas (especialmente no free tier) e carga repetida no banco.
- **Solução:** cachear o retorno por um curto período (`Cache::remember('listar-comarcas:v1', 300, ...)`) e invalidar em observers/salvamentos do painel (ou por versão de dado); teste garantindo invalidação após edição.

### B-04 — N+1 em `ResolverFavoritos` para chaves `UTEIS-*`

- **Severidade:** Baixo
- **Eixo:** Performance — consultas N+1
- **Localização:** `apps/web/app/Actions/ResolverFavoritos.php:71-84`, `:121-127`; `apps/web/app/Http/Controllers/FavoritosController.php:34-41`
- **Evidência:** Para cada chave favorita que começa com `UTEIS-`, `linhaDoGrupoDeUteis` executa `TelefoneUtil::query()->orderBy(...)->get(['chave','nome'])` (tabela inteira) e filtra em PHP (`:123-127`). O endpoint aceita até 50 chaves por requisição (`FavoritosController:34-41`), então o pior caso são 50 varreduras completas e 50 consultas por requisição.
- **Impacto:** Pequeno hoje (a tabela `telefones_uteis` é curta), mas é N+1 real em rota pública e sem throttle (ver `M-01`).
- **Solução:** carregar `TelefoneUtil` uma vez por requisição, indexar por `chaveDoGrupo` e resolver as chaves em memória; ou fazer uma única query `whereIn` com os slugs. Adicionar teste de contagem de consultas para `chaves=UTEIS-a,UTEIS-b,...`.

### B-05 — Ações de administração de usuário não checam permissão internamente

- **Severidade:** Baixo
- **Eixo:** Segurança — defesa em profundidade
- **Localização:** `apps/web/app/Actions/ConcederAcesso.php:20-45`, `RevogarAcesso.php:16`, `CriarUsuario.php:17-39`, `DefinirSenha.php:17-29`, `AlterarPapel.php:16`, `DefinirAtivo.php:16`, `AtualizarUsuario.php:16`; contraste com `CriarContato.php:31`, `CriarUtil.php:24`, `RemoverContato.php:20`, `AprovarPedido.php:32`, `RecusarPedido.php:22`
- **Evidência:** As Actions que alteram dados do diretório e as que decidem pedidos chamam `Gate::forUser($ator)->authorize(...)`. Já as Actions de gestão de usuários recebem `?Usuario $ator` e gravam direto, delegando a checagem às páginas do painel (`EditUsuario`, `Pedidos`), que hoje estão protegidas por `UsuarioPolicy`. Não há checagem dentro da Action.
- **Impacto:** Hoje não há caminho público explorável; o risco é de regressão futura (um novo chamador — comando, endpoint, teste — pode executar criação/alteração de papel/senha sem autorização). Os testes atuais cobrem as páginas, não as Actions isoladamente.
- **Solução:** mover a checagem para dentro das Actions (`Gate::forUser($ator)->authorize('update', $usuario)` / `'criarUsuario'` etc.) e tornar o `$ator` obrigatório (não anulável) onde a operação é privilegiada; manter a checagem nas páginas como UI.

### B-06 — `trustProxies(at: '*')` confia em qualquer proxy

- **Severidade:** Baixo
- **Eixo:** Segurança — configuração de proxy
- **Localização:** `apps/web/bootstrap/app.php:26-32`
- **Evidência:** O comentário documenta a escolha (o container só recebe tráfego do proxy do Render). Todavia `at: '*'` aceita `X-Forwarded-For/Proto/Host` de qualquer origem que alcance a aplicação diretamente. Se um dia o container for exposto ou houver outra rota de rede, IPs de rate limit/logs e URLs geradas podem ser forjados.
- **Impacto:** Baixo no desenho atual; risco condicional à topologia de rede.
- **Solução:** restringir `at` aos IPs/faixas do proxy do Render (ou à rede privada do serviço) quando possível; manter o teste de HTTPS.

### B-07 — `/healthz` público expõe commit e latência do banco

- **Severidade:** Baixo
- **Eixo:** Segurança — divulgação de informação
- **Localização:** `apps/web/app/Http/Controllers/SaudeController.php:24-31`; `apps/web/app/Observabilidade/BancoVivo.php:23-32`; rota em `bootstrap/app.php:17-23`
- **Evidência:** A resposta JSON traz `ok`, `commit` (7 primeiros caracteres do SHA em produção), `banco.latencia_ms` e `hora`, sem autenticação. É intencional para a sonda de operação (comentário nas linhas 8-16), e `/up` continua sendo o health check do Render.
- **Impacto:** Facilita reconhecimento de build/versão e timing do banco; baixo risco, mas informação operacional desnecessária para o público.
- **Solução:** proteger `/healthz` com um segredo compartilhado via header (ou restringir por IP no proxy) e remover `commit`/latência da resposta pública; manter o monitor usando o endpoint interno.

### B-08 — Cabeçalhos de segurança incompletos (sem CSP, Permissions-Policy ou HSTS)

- **Severidade:** Baixo
- **Eixo:** Segurança — configuração de headers
- **Localização:** `apps/web/docker/producao/nginx.conf.template:18-20`
- **Evidência:** O nginx adiciona `X-Content-Type-Options`, `X-Frame-Options` e `Referrer-Policy`; não há `Content-Security-Policy`, `Permissions-Policy` nem `Strict-Transport-Security` (nem no `render.yaml`).
- **Impacto:** Sem CSP, um XSS como o de `A-01` executa sem barreira adicional; sem HSTS, o primeiro acesso por HTTP fica sujeito a downgrade; `Permissions-Policy` reduz superfície de APIs do navegador.
- **Solução:** adicionar CSP compatível com o app (Vite/Blade/Alpine/Livewire e estilos inline usados — exige cuidado), `Permissions-Policy` restritiva e HSTS (no proxy do Render ou no nginx, quando o TLS for terminado lá).

### B-09 — CTE recursiva duplicada em 5 classes e SQL dinâmico manual

- **Severidade:** Baixo
- **Eixo:** Arquitetura e qualidade — DRY / manutenibilidade
- **Localização:** `apps/web/app/Actions/ListarComarcas.php:45`, `ObterComarca.php:26`, `ListarNosDoLocal.php:62`, `ObterLocal.php:164` e `:399`, `ResolverFavoritos.php:212`; `apps/web/app/Actions/Buscar.php:221`; `apps/web/app/Actions/ListarContatos.php:125-282` (montagem de `WHERE`/placeholders em `:248-282`)
- **Evidência:** A mesma CTE `WITH RECURSIVE arvore` (nós descendentes por local) aparece em cinco arquivos com variações; `Buscar` concatena `self::LIMIAR` em `DB::statement` (`:221`) e `ListarContatos` monta o `WHERE` por `implode`/`str_replace` e insere os termos da busca como array literal via `array_unshift($parametros, '{'.implode(',', $termos).'}')` (`:276-282`).
- **Impacto:** Hoje as duas construções são seguras (constantes de classe e termos filtrados por regex; parâmetros ligados por `?` — ver seção 6), mas a duplicação de CTE e o SQL manual aumentam o custo de manutenção e o risco de divergência futura.
- **Solução:** extrair a CTE recursiva para um escopo/Query Builder reutilizável; centralizar a montagem de filtros de `ListarContatos` em um construtor tipado com bindings; usar helper/classe de busca para evitar concatenação de SQL.

### B-10 — Erros silenciosos ao interpretar JSON do seed no catálogo

- **Severidade:** Baixo
- **Eixo:** Qualidade — tratamento silencioso/erros genéricos
- **Localização:** `apps/web/app/Actions/ListarContatos.php:134`, `:141`
- **Evidência:** `json_decode((string) ($registro['totais'] ?? ''), true) ?: []` e o mesmo para `itens`: se o JSON gerado pelo seed/catálogo estiver corrompido ou vazio, o código devolve `[]` sem logar ou sinalizar, transformando uma falha de dado em uma listagem vazia. (Os `catch` amplos de `BancoVivo.php:23-27`, `Cep.php:64-72` e `BuscaController.php:153-158` são intencionais e documentados — não são achado.)
- **Impacto:** Diagnóstico dificultado de problemas de dados; falha silenciosa em vez de aviso no painel.
- **Solução:** validar a decodificação (`json_decode(..., JSON_THROW_ON_ERROR)`) e, em caso de falha, logar/reportar e devolver erro de dados explícito; teste com JSON inválido.

### B-11 — Service locator em `AprovarPedido` e validação de e-mail só no formulário

- **Severidade:** Baixo
- **Eixo:** Arquitetura/Qualidade — injeção de dependência e validação
- **Localização:** `apps/web/app/Actions/AprovarPedido.php:86-97` (`app(CriarUsuario::class)` em `:91`); `apps/web/app/Actions/CriarUsuario.php:17-39`
- **Evidência:** `AprovarPedido` já injeta `ConcederAcesso` no construtor (`:26`), mas resolve `CriarUsuario` pelo contêiner dentro do método. `CriarUsuario` valida apenas o `papel` (`:25-29`), sem validar formato/tamanho de `nome`/`email` — essas regras vivem só no formulário Filament; `AprovarPedido` passa direto `nome`/`email` do pedido (`:92-94`). Um pedido com e-mail malformado criaria usuário com e-mail inválido (login impossível), sem erro de domínio.
- **Impacto:** Testabilidade/legibilidade pioram e a validação fica dependente de cada chamador; dados ruins de `pedidos` (vindos de importação/seed) podem gerar usuários inconsistentes.
- **Solução:** injetar `CriarUsuario` no construtor; validar `nome`/`email` na Action (ou usar um Form Request/DTO comum) e lançar `DomainException`; teste com e-mail inválido em `AprovarPedido`.

### B-12 — Upsert síncrono em `eventos` a cada requisição

- **Severidade:** Baixo
- **Eixo:** Performance — processamento assíncrono
- **Localização:** `apps/web/app/Observabilidade/RegistroDeEventos.php:31-42`; registro no middleware em `apps/web/bootstrap/app.php:34-36`
- **Evidência:** Cada requisição (exceto `/up` e `/healthz`) executa `INSERT ... ON CONFLICT DO UPDATE` em `eventos` no `terminate`, depois da resposta. A chave `(dia, metodo, rota, status)` é a mesma para todo o tráfego de uma rota no dia; sob concorrência, as requisições disputam a mesma linha (lock de linha) no Neon. Em `QUEUE_CONNECTION=sync` (`render.yaml:54-55`), não há fila para desacoplar.
- **Impacto:** Uma escrita síncrona extra por requisição e contenção na linha quente; baixo volume atual do demo, mas cresce com tráfego.
- **Solução:** considerar `Cache::increment`/Redis ou agregar em memória e descarregar periodicamente; ou fila/`terminating` com amostragem se o volume subir. Manter o contrato de privacidade (rota padrão, nunca caminho concreto) documentado em `RegistroDeEventos.php:9-14`.

---

## 6. Verificados e considerados adequados (sem achado)

- **Injeção de SQL:** as consultas cruas encontradas usam parâmetros ligados ou fragmentos constantes (`Buscar.php:221-223`: `SET LOCAL ... = `.constante + `DB::select($sql, $parametros)`; `ListarContatos.php:125`: `DB::selectOne($sql, $parametros)`; `RegistroDeEventos.php:31-42`: bindings). Os termos de busca passam por divisão/regex antes de virarem parâmetros; não foi encontrada concatenação de entrada do usuário em SQL.
- **XSS nos demais sinks:** os outros usos de `{!! !!}` em views passam por `Realce::destacar`, que escapa com `e()` (`Realce.php:63-97`), ou por `json_encode` com `JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT` (`mapa.blade.php:125-138`); `contato.blade.php:85` aplica `e()` antes do `<wbr>`. O único sink inseguro encontrado é o de `A-01`.
- **Segredos:** nenhum segredo real em arquivos rastreados (grep de padrões de chaves/tokens/URLs com credencial encontrou apenas o placeholder de exemplo em `db/testar-schema.sh:10`); `.env` não está versionado nem há histórico dele em `git log --all -- apps/web/.env`; `.env.example` usa placeholders de Sail (`DB_PASSWORD=password` etc.) e `APP_KEY` vazio.
- **Autenticação e autorização:** Policies registradas em `AppServiceProvider.php:49-55`; `UsuarioPolicy` restringe criação/edição de usuários ao ADMIN ativo; `DiretorioPolicy::editar` exige `escreve` + cobertura de escopo (`DiretorioPolicy.php:99-103`); todos os recursos do painel usam escopo e a suíte `EscopoTest`/`PainelEscritaTest` passa. Login do painel usa mensagem genérica e herdou o rate limiting do Filament (`Login.php` importa `TooManyRequestsException` e sobrescreve a notificação).
- **CSRF e superfície de escrita:** todas as rotas de `routes/api.php:10-26` são `GET`; os formulários web usam o grupo `web`; `/healthz` fica fora do grupo `web` (`bootstrap/app.php:17-23`). Não há rota pública de escrita encontrada.
- **Mass assignment:** `Model::preventSilentlyDiscardingAttributes()` em `AppServiceProvider.php:45-47`; `Usuario` mantém `papel`/`ativo` fora de `$fillable` (`Usuario.php:56-65`) e `senha`/`remember_token` em `$hidden` (`:67`).
- **Resiliência externa:** a única chamada HTTP externa do app (BrasilAPI) tem `timeout(4)` e degrada para `null` em rede/TLS/erro (`Cep.php:62-72`), com cache negativo (`:53-55`); `/healthz` devolve 503 quando o banco não responde (`SaudeController.php:29-31`, `BancoVivo.php:23-27`); a busca na tela mantém a página de pé e reporta a exceção (`BuscaController.php:153-158`).
- **Concorrência de chaves:** criação de contato e de telefone útil serializa a geração de chave com `pg_advisory_xact_lock` (`CriarContato.php:90`, `CriarUtil.php:67`).
- **Qualidade:** não há `try/catch` vazio; os catches silenciosos são intencionais e documentados (`BancoVivo`, `Cep`). PHPStan nível 5 (`phpstan.neon:6`) sem erros, Pint PSR-12 sem diffs, Pest 403/403.

---

## 7. Observações da Fase 2 (remediação executada em 31/12/2026)

Lista original de pontos que a expansão de testes devia cobrir, mantida como registro do diagnóstico; todos foram cobertos pelos testes de feature novos (`SegurancaDaFolhaTest`, `ContatoDaSedeTest`, `DecisaoDePedidoTest`, `LimitesDeRequisicaoTest`, `ConsultasEmLoteTest`, `AutorizacaoDeAcoesTest`, `CacheDeComarcasTest`, `BlindagemDeProducaoTest`, `ConsultasDeApoioTest`) e pelos 403 testes existentes, que não foram alterados:

1. **Regressão de segurança:** renderização da ficha/página de local e comarca com `nome` contendo `</style>` (`A-01`), garantindo escape/CSP.
2. **Formulário de contato com a Sede:** `CreateContato` como ADMIN com local `SEDE` sem comarca (`A-02`) — hoje as factories não reproduzem o cenário semeado.
3. **Concorrência/idempotência:** dupla aprovação de pedido e dupla concessão de acesso (`M-02`), verificando exceção de domínio e auditoria única.
4. **Configuração de sessão/CORS:** `session.secure`/`secure` cookie e CORS restrito (`B-01`, `B-02`), se as correções forem aplicadas na Fase 2.
5. **Regressões de performance:** contagem de consultas (`DB::listen`) para `ObterComarca` (`M-03`), `Historico`/`UltimasMudancas` (`M-04`), `ResolverFavoritos` (`B-04`) e cache de `ListarComarcas` (`B-03`).
6. **Rate limiting:** testes de 429 em `/api/v1/busca`, `/busca`, `/favoritos/dados` e CEP quando o throttle for introduzido (`M-01`).
7. **Testes de integração faltantes:** `AprovarPedido` ponta a ponta (pedido → usuário → acesso → auditoria) com e-mail inválido (`B-11`); `CriarUsuario`/`DefinirSenha` isolados quanto a autorização (`B-05`).

---

## 8. Evidências de execução (resumo)

```text
$ php -v
PHP 8.6.0 (cli)

$ php artisan --version
Laravel Framework 13.49.0   (Filament v5.12.7, Livewire v4.4.13)

$ vendor/bin/phpstan analyse --no-progress --memory-limit=1G
{"tool":"phpstan","result":"passed","errors":0}

$ php vendor/laravel/pint/builds/pint --test
{"tool":"pint","result":"passed"}

$ php artisan test --compact
{"tool":"pest","result":"passed","tests":403,"passed":403,"assertions":2940,"duration_ms":51325,"warnings":3}

$ php artisan tinker --execute='... opcoesDeLocal(escopo ADMIN) ...'
Warning: Attempt to read property "nome" on null in app/Filament/Resources/Contatos/Schemas/ContatoForm.php on line 181
ok 73 locais

$ php artisan tinker --execute='... config(session/cors) ...'
{"secure":null,"same_site":"lax","encrypt":false,"http_only":true,
 "cors_paths":["api/*","sanctum/csrf-cookie"],"cors_origins":["*"],"cors_cred":false}

$ php artisan tinker --execute='... count Locais ...'
73 locais (69 comarcas, 72 fóruns + 1 SEDE MUN0000 com comarca_id null)
```

*Relatório gerado na Fase 1 (somente leitura). Fase 2 executada em 31/12/2026: remediação dos achados, testes de regressão e atualização de README/docs; números, arquivos e trade-offs no histórico do `README.md`.*
