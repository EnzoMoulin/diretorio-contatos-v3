# ADR-012 — Papel único de escrita: `EDITOR` absorve o `GESTOR_COMARCA`

- **Status:** aceito em 29/12/2026.
- **Plano vigente:** `plano-v3.md` (§3.4; item 3).
- **Relacionado:** ADR-011, `pre-mortem-item-3.md`, migration `0001_01_01_000009_papel_unico_editor.php`, `PapelUnicoTest`.

## Contexto

- `GESTOR_COMARCA` e `EDITOR` sempre tiveram a mesma regra de autorização: a decisão de 26/11 no
  `pre-mortem-item-3.md` diz "mesma regra de `EDITOR`; o que muda é o papel, não a autorização". A
  Policy aplica o mesmo critério aos dois.
- O recorte real de poder está na tabela `acessos` (`comarca`, `local` ou `no`), não no papel: um
  `EDITOR` pode receber acesso de comarca; um `GESTOR_COMARCA` pode receber acesso de nó. Nada no
  banco amarra o nível da concessão ao valor de `usuarios.papel`.
- O fluxo de pedidos sempre cria `EDITOR` (`AprovarPedido`), qualquer que seja o nível pedido.
- A diferença entre os dois era só de rótulo e descrição no seletor, cor do badge na lista de
  usuários e sufixo do autor no histórico. As descrições prometiam uma separação que o código não
  aplica ("dentro das comarcas concedidas" × "dentro dos locais e unidades concedidos") e
  confundiam o cadastro.

## Decisão

- `EDITOR` passa a ser o único papel de escrita por escopo; `ADMIN` continua com acesso total e
  `DEMO` só lê.
- `GESTOR_COMARCA` sai de `Usuario::PAPEIS`, `PAPEIS_ROTULOS`, `PAPEIS_DESCRICAO`, do badge de
  `UsuariosTable`, do `match` de `Historico::autorDe` e da factory (`gestor()`), e o CHECK de
  `usuarios.papel` passa a aceitar só `ADMIN`, `EDITOR` e `DEMO` na migration
  `0001_01_01_000009_papel_unico_editor.php`.
- A migration converte contas existentes com `GESTOR_COMARCA` em `EDITOR` sem tocar em `acessos`:
  ninguém perde permissão, porque a autorização nunca dependeu do papel.
- "Gestor de comarca" deixa de ser valor de papel. Se um dia precisar aparecer em tela, é derivado
  do escopo (quem tem acesso de comarca), nunca gravado em `usuarios.papel`.

## Consequências

**Positivas**

- Um só papel de escrita para documentar, testar e explicar; o formulário de usuário para de
  prometer dois poderes que o código não separa.
- `CriarUsuario` e `AlterarPapel` recusam `GESTOR_COMARCA`, e o banco recusa pelo CHECK
  (`PapelUnicoTest`: três papéis, recusa na criação e na troca, conversão pela migration).
- Contas `GESTOR_COMARCA` existentes migram para `EDITOR` mantendo o escopo concedido.

**Negativas aceitas**

- O rótulo "Gestor de comarca" some da lista de usuários; um perfil com acesso de comarca passa a
  aparecer como "Editor" (o escopo continua visível na coluna de acessos).
- Histórico já gravado com sufixo `:gestor` continua legível como está; não é reescrito.
- O `down()` da migration restaura o CHECK antigo, mas não devolve o papel às contas convertidas:
  `EDITOR` e o antigo `GESTOR_COMARCA` são indistinguíveis depois da conversão.

**Reabre se**

- o papel de comarca ganhar poder exclusivo (aprovar pedidos da própria comarca, gerir usuários da
  comarca, ver relatório que o `EDITOR` não vê) ou surgir nível de escopo que exija regra própria
  por papel. Nesse caso o papel volta com autorização própria — e não como sinônimo de `EDITOR`.
