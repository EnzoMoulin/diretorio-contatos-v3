# ADR-011 — Filament 5 no `/admin` e exceção temporária para o advisory do openspout

- **Status:** aceito em 24/12/2026.
- **Plano vigente:** `plano-v3.md` (item 6 / issue #179; §5.7).
- **Relacionado:** ADR-010, issue #179, issue-gatilho #184.

## Contexto

O item 6 do plano prevê o backoffice em Filament. A instalação de `filament/filament:"^5.0"` resolve
Filament 5.12.7; `filament/actions` exige `openspout/openspout ^4.23`, e o lock resolve 4.33.0. O
Composer 2.11 recusa a instalação porque o advisory **PKSA-fzw3-cjhk-3239**
(GHSA-84qc-g7hh-cwgg) — DoS de memória ao ler ODS/XLSX — cobre `>=3.4.0, <=5.16.0`.

O advisory atinge só o leitor de planilhas do openspout, alcançável neste app apenas por
`filament/actions` (ações de importação/exportação), atrás do login do painel `/admin`. O painel
não expõe importação nem exportação de planilha.

## Decisão

1. Instalar Filament 5 com a exceção de **um único ID** em `apps/web/composer.json`:
   `config.policy.advisories.ignore-id = {"PKSA-fzw3-cjhk-3239": "<motivo>"}`.
2. Enquanto a exceção existir, o painel **não expõe importação/exportação de planilha** (nem
   `ImportAction`/`ExportAction`); `AdminExcecaoTest` guarda isso e confere que só esse ID está
   ignorado.
3. O login do `/admin` é o do Filament com o model `Usuario` (e-mail + senha; `ativo` obrigatório;
   `DEMO` lê, `ADMIN` escreve, `GESTOR_COMARCA`/`EDITOR` pelo escopo). Isso fecha a D-1 do plano.
4. Condição de saída: quando o Filament aceitar `openspout >5.16`, rodar `composer update`, remover
   a entrada do `composer.json`, atualizar este ADR e fechar a issue-gatilho **#184** (label
   `roadmap`).

## Consequências

- Positivas: backoffice disponível sem esperar release do Filament; a exceção é mínima, nomeada e
  auditável (`composer audit` mostra o motivo).
- Negativas: o lock carrega um pacote com advisory high conhecido; a superfície afetada (leitura de
  planilha) não é exposta. Qualquer outro advisory continua bloqueando instalação/update.
- O ADR-011 não altera o backend único do ADR-010: Filament é a camada de gestão do mesmo Laravel.

## Quando revisitar

Na issue-gatilho #184: assim que `filament/actions` aceitar `openspout >5.16`, atualizar o lock e
remover a exceção.
