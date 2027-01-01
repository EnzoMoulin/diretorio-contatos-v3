# Ramal — Diretório de contatos · Espírito Santo

[![Testes](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/testes.yml/badge.svg)](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/testes.yml)
[![Laravel](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/laravel.yml/badge.svg)](https://github.com/EnzoMoulin/diretorio-contatos-v3/actions/workflows/laravel.yml)

**No ar:** [diretorio-contatos-v3.onrender.com](https://diretorio-contatos-v3.onrender.com/) — Render free (Docker) + Neon free; a instância dorme sem tráfego (o primeiro acesso leva ~1 min).

**Acesso demo somente leitura para recrutadores:** [diretorio-contatos-v3.onrender.com/admin/login](https://diretorio-contatos-v3.onrender.com/admin/login) — entre com `demo@diretorio.test` e a senha `Demo2026!`. O perfil `DEMO` lê o painel inteiro (Comarcas, Locais, Unidades, Contatos, Telefones úteis, Usuários, Conferência, Histórico e Pedidos de acesso) e não grava nada: as Policies recusam toda escrita, e só a conta `ADMIN` — credencial fora do repositório — edita. Na tela **Usuários**, o `DEMO` vê nome, papel, situação e acessos, sem os e-mails.

**O que é:** sistema de consulta e gestão de contatos organizacionais modelado sobre a estrutura do
Judiciário do Espírito Santo (comarcas, fóruns e setores da Sede), desenvolvido como projeto de
portfólio com dados fictícios. A consulta pública navega do mapa do estado até o ramal de um setor
(comarca → local → unidade → setor); a gestão fica no backoffice `/admin` (Filament 5), com login
por e-mail e senha, autorização por escopo em Policies e histórico de cada alteração. É a terceira
fase do mesmo produto — v1 em Apps Script (repositório privado), v2 em Python stdlib; o HTML e o
JSON da API saem do mesmo processo e a API segue o contrato da
[v2](https://github.com/EnzoMoulin/diretorio-contatos-v2). **Todos os dados são fictícios** — ver `LICENSE`.

> **Como este repositório foi feito.** Parte da documentação e das rodadas de revisão foi produzida
> com apoio de agentes de IA (Hermes e Claude). As decisões de produto, o código e a verificação são
> meus; os documentos registram o processo, inclusive os caminhos descartados.

![Home do Ramal: mapa do Espírito Santo e painel de comarcas](docs/capturas/01-inicio-1440.png)

## Números da base de demonstração

> **Números verificados.** A base tem **1.802 contatos: 1.516 nas comarcas e 286 na Sede** —
> 856 nós, 69 comarcas, 73 locais (72 fóruns + a Sede) e 11 úteis.
> No seed, há 70 entradas em `comarcas` (69 com IBGE + a Sede); na v3, a Sede vira o local
> `MUN0000` e a tabela `comarcas` fica com 69. As contagens foram medidas no
> `diretorio-contatos-v2` em 24/11/2026, atualizadas em 18/12/2026 e conferidas no seed
> (`sha256 8bcec8ec…584c78`). Quem confere é `scripts/verificar-contagens.py`; o laudo está em
> `docs/reconciliacao-2026-11-12.md`.

## Stack

- **Laravel 13 / PHP 8.6** no runtime, no CI e na imagem (o `composer.json` mantém o piso `^8.4`);
  Blade e `/api/v1` saem do mesmo processo.
- **Vite 8 + Tailwind 4 + Alpine 3** no front, sem CDN; **Filament 5** no backoffice `/admin`,
  no mesmo Laravel (ADR-011), com `composer audit` limpo.
- **PostgreSQL 16 no Neon free** (o Postgres free do Render expira em 30 dias) e **um serviço
  Docker no Render free** (nginx + php-fpm); blueprint em `render.yaml`.
- **Testes e régua:** Pest (432 testes, 3.091 asserções), Pint (PSR-12), Larastan nível 5,
  Postgres real no CI e axe-core (WCAG 2.1 A/AA) como check obrigatório.

## Destaques de engenharia e auditoria

- **Modelo em quatro níveis** (comarca → local → unidade → setor) com 49 invariantes no DDL,
  `db/schema.sql` reaplicável (idempotente) e um CI que aplica o schema em Postgres 16 real.
- **Backoffice com autorização por escopo** em Policies, pedidos de acesso, histórico de cada
  alteração e trilha `auditoria` de cada decisão; papéis `ADMIN` e `EDITOR`, com um perfil `DEMO`
  somente leitura para recrutadores.
- **Remediação da auditoria técnica** (31/12/2026): os 18 achados do `AUDIT_REPORT.md` foram
  tratados — escape de `<`/`>` no CSS da folha, limite de tentativas na API, Sede sem comarca nos
  rótulos —, com testes novos para cada um.
- **Impressão como peça própria:** ficha A4 por unidade/fórum/Sede, folha da comarca e recorte
  por canal (`?imprimir=`), com `@page` margin boxes repetindo cabeçalho e rodapé a cada folha.
- **Busca com léxico de sinônimos**, modo balcão (`/balcao`) e paleta de busca rápida (Ctrl+K);
  benchmark da base sintética 10× fechou com quatro otimizações (índices GIN e agregação numa
  passada) — ver `docs/benchmark.md`.
- **Observabilidade sem APM:** `/healthz` (banco + commit no ar), contagem de requisições por
  rota/status e resumo diário no log — sem custo extra no Render free.
- **Portões no CI:** varredura de privacidade (nenhum telefone/e-mail real nem nome de pessoa),
  DDL e invariantes, Pint, Larastan, Pest/Blade, acessibilidade WCAG 2.1 AA e paridade de contrato
  v2 × v3. O fluxo é issue → branch → PR com `Closes #N` → squash; nada entra por push direto.

## Rodar localmente

```bash
# app — PHP 8.6 com pdo_pgsql, intl, mbstring e zip
(cd apps/web && composer install)
(cd apps/web && { test -f .env || cp .env.example .env; } && ./vendor/bin/sail up -d \
  && ./vendor/bin/sail artisan key:generate && ./vendor/bin/sail artisan migrate --seed)
# sem Docker: DB_DATABASE=... php artisan migrate --seed (o Sail de compose.yaml usa 8.4;
# CI e imagem de produção usam 8.6). Sem o repo irmão do v2 montado, o seeder cria
# 12 contatos sintéticos (ver apps/web/README.md).

# banco — DDL aplicado duas vezes + invariantes (o script só age em base *_teste)
db/testar-schema.sh
SEED_JSON=../diretorio-contatos-v2/seed_mascarado.json db/testar-schema.sh
```

## Documentos e histórico

- **Histórico detalhado, diário de decisões, runbook de deploy, capturas e tabela completa de
  documentos:** [`docs/historico.md`](docs/historico.md).
- **Plano vigente e arquitetura:** `docs/plano-v3.md` (vence onde houver conflito),
  `docs/arquitetura-v3.md`, `docs/adr-010-backend-unico-em-laravel.md`.
- **Qualidade:** `docs/plano-de-testes.md` (requisito → teste → invariante),
  `docs/acessibilidade.md`, `AUDIT_REPORT.md`.
- **Base e contrato:** `db/README.md`, `docs/paridade-contrato-v2.md`,
  `docs/reconciliacao-2026-11-12.md`, `docs/benchmark.md`.

## Licença

Direitos reservados. Ver `LICENSE`.
