# ADR-011 — Filament 5 no `/admin` e exceção temporária para o advisory do openspout

- **Status:** aceito em 24/12/2026; **revisado em 26/12/2026** — a exceção de advisory foi removida e a issue #184 fechada.
- **Plano vigente:** `plano-v3.md` (item 6 / issue #179; §5.7).
- **Relacionado:** ADR-010, issue #179, issue #184.

## Revisão de 26/12/2026

O openspout **4.33.1** (24/12/2026) corrigiu o advisory PKSA-fzw3-cjhk-3239 no 4.x; o
GHSA-84qc-g7hh-cwgg passou a cobrir `>=3.4.0, <=4.33.0` e `>=5.0.0, <=5.16.0`. Como
`filament/actions` já aceita `openspout ^4.23`, não foi preciso esperar o Filament aceitar
`openspout >5.16`: o lock subiu para 4.33.1, a entrada `config.policy.advisories.ignore-id` saiu de
`apps/web/composer.json`, `composer audit` ficou limpo sem exceção e a issue-gatilho #184 foi
fechada. O restante do ADR (Filament 5 no `/admin`, login pelo `Usuario`, papéis e escopo) continua
valendo.

## Contexto

O item 6 do plano prevê o backoffice em Filament. A instalação de `filament/filament:"^5.0"` resolve
Filament 5.12.7; `filament/actions` exige `openspout/openspout ^4.23`, e o lock resolvia 4.33.0 (hoje
4.33.1). O Composer 2.11 recusava a instalação porque o advisory **PKSA-fzw3-cjhk-3239**
(GHSA-84qc-g7hh-cwgg) — DoS de memória ao ler ODS/XLSX — cobria `>=3.4.0, <=5.16.0` (hoje
`>=3.4.0, <=4.33.0` e `>=5.0.0, <=5.16.0`).

O advisory atinge só o leitor de planilhas do openspout, alcançável neste app apenas por
`filament/actions` (ações de importação/exportação), atrás do login do painel `/admin`. O painel
não expõe importação nem exportação de planilha.

## Decisão

1. Instalar Filament 5. Na época, com a exceção de **um único ID** em `apps/web/composer.json`:
   `config.policy.advisories.ignore-id = {"PKSA-fzw3-cjhk-3239": "<motivo>"}` — removida em
   26/12/2026 (ver Revisão; hoje não há `config.policy.advisories`).
2. O painel **não expõe importação/exportação de planilha** (nem `ImportAction`/`ExportAction`);
   `PainelSemPlanilhaTest` guarda isso e confere que o `composer.json` não ignora advisory algum.
3. O login do `/admin` é o do Filament com o model `Usuario` (e-mail + senha; `ativo` obrigatório;
   `DEMO` lê, `ADMIN` escreve, `EDITOR` pelo escopo — papel único desde 29/12/2026, ADR-012). Isso
   fecha a D-1 do plano.
4. Condição de saída: quando o Filament aceitar `openspout >5.16`, rodar `composer update`, remover
   a entrada do `composer.json`, atualizar este ADR e fechar a issue-gatilho **#184** (label
   `roadmap`). Cumprida em 26/12/2026 pelo patch 4.33.1 do openspout (sem precisar de release do
   Filament); `composer update`, remoção da entrada, ADR e fechamento da #184 feitos.

## Consequências

- Positivas: backoffice disponível sem esperar release do Filament; a exceção foi mínima, nomeada e
  auditável (`composer audit` mostra o motivo), e durou dois dias.
- Negativas: enquanto existiu (24/12 a 26/12/2026), o lock carregou um pacote com advisory high
  conhecido; a superfície afetada (leitura de planilha) nunca foi exposta. Removida a exceção, o lock
  não tem advisories (`composer audit` limpo).
- O ADR-011 não altera o backend único do ADR-010: Filament é a camada de gestão do mesmo Laravel.

## Quando revisitar

Revisado e encerrado em 26/12/2026 (#184): o openspout 4.33.1 corrigiu o advisory no 4.x e a exceção
foi removida. Não há gatilho aberto; um advisory novo em qualquer pacote volta a bloquear o
`composer` e deve ser tratado antes de atualizar o lock.
