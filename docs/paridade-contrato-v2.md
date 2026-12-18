# Contrato de leitura — paridade v2 × v3

Registro de 12/11/2026. Fecha a ideia **06** do `backlog-ideias.md`: antes de escrever
tela, o contrato de leitura da v3 fica travado contra o do v2, que já está em uso.

O v2 tem 102 casos de teste, mas nenhum deles diz o que a **API** devolve: eles testam o v2
contra si mesmo. Este documento é a outra metade — o que a v3 tem de devolver para ser
sucessora e não reescrita com defeito novo.

## O que está congelado aqui

| Peça | Arquivo | Papel |
| :--- | :--- | :--- |
| Fixture de referência | `docs/paridade/esperado.json` | 28 KB, capturado do v2 local: nomes, ordem e contagens por rota |
| Captura | `scripts/capturar-contrato.py` | gera o fixture a partir de um servidor v2 no ar |
| Comparação | `scripts/comparar-contrato.py` | diff entre dois fixtures **ou** captura ao vivo da v3 (`--v3`), com classe de paridade por rota |

O fixture **não guarda telefone, e-mail nem nome de pessoa**. Nomes de comarca, fórum e
unidade são públicos (`dados/README.md`); a amostra de contatos usa só `nome`/`cargo` já
mascarados como `NN` no seed.

## Baseline vigente (v2, seed de 18/12/2026; captura inicial em 12/11/2026)

Contagens conferidas depois da auditoria de e-mails, da correção dos CEPs do Edifício Greenwich
e do Fórum Criminal e da conferência da `MICRORREGIAO` em 18/12/2026 (`seed_mascarado.json`,
`sha256 4a0986a4…79f2d3`).

| Medida | Valor |
| :--- | --: |
| Locais na árvore (`/api/hierarquia`) | 70 (69 comarcas + Sede) |
| Fóruns | 72 |
| Nós na árvore exposta | 856 |
| Úteis | 11 |
| Contatos | 1.802 |
| Sede | 286 contatos · 22 unidades · 166 setores |
| Vitória | 166 contatos · 2 fóruns |
| Vila Velha | 91 contatos |

O `nos_total` de 856 é o número que o v3 usa no README. Bate — e é a primeira coisa que a
comparação confirma.

## Rotas e classe de paridade

| Rota do v2 | Equivalente na v3 | Classe |
| :--- | :--- | :--- |
| `GET /api/hierarquia` | árvore de `/api/v1/locais` + nós | **estrita** |
| `GET /api/comarcas` | `/api/v1/locais` (tipo/counts) | **estrita** |
| `GET /api/foruns?comarca_id=` | `/api/v1/locais?comarca=` | **estrita** |
| `GET /api/unidades?forum_id=` | `/api/v1/locais/{chave}/nos` | **estrita** |
| `GET /api/contatos?{comarca,forum,unidade,setor}_id=&q=` | `/api/v1/contatos` | **estrita** (contagem) |
| `GET /api/busca?q=&limite=` | `/api/v1/busca` | **resultado** (recall muda por decisão) |
| `GET /api/setores?unidade_id=` | — | **sem equivalente** |
| `/api/me`, `/api/resumo`, `/api/usuarios`, `/api/pedidos`, `/api/historico*` | fora de escopo | autenticadas/admin |

**Estrita** = tem de bater exatamente (nomes, ordem, contagens). **Resultado** = a v3 pode
devolver conjunto diferente; a diferença é medida e registrada, não consertada. **Sem
equivalente** = o modelo mudou de propósito.

## As quatro armadilhas que a captura já revelou

1. **`id` não serve para comparar.** O v2 gera identificadores internos e descartáveis
   (`M1`, `F1`); a v3 usa a chave lógica do seed (`MUN0001`, `FOR0001`). Comparar por `id`
   entre versões não diz nada — por isso o fixture usa **nome + ordem** na estrutura e
   **contagem** nos contatos.
2. **`unidades` + `setores` ≠ `nos`.** O v2 tem 299 unidades e 886 setores em tabelas
   separadas; a v3 tem uma árvore única de 856 nós. O mapeamento não é 1:1 e não está
   demonstrado — quem escrever a migration do diretório precisa provar a equivalência antes
   de declarar paridade de estrutura. O fixture guarda as duas contagens para que a diferença
   apareça em vez de passar calada.
3. **O `LIKE` do v2 é sensível a acento.** Medido: `/api/contatos?q=cartorio` → **0**;
   `q=cartório` → **209**. A v3 normaliza (`norm_texto`) e vai achar as duas grafias. É
   divergência **esperada e desejada** — mas é mudança de comportamento, não detalhe, e por
   isso essa rota é classe *resultado*, não *estrita*.
4. **A busca satura no limite.** `/api/busca` corta em 20 (padrão 8, teto 20), então
   qualquer termo comum devolve 20 e o número não mede recall. Para medir recall de verdade
   é preciso comparar o **conjunto de chaves** com o limite alto, não o total — ajuste a
   fazer no comparador quando a rota da v3 existir.

Bônus medido: `q=273134` devolve 0 nas duas rotas do v2, apesar de o prefixo existir nos
telefones — o mascaramento quebra a busca por prefixo. A v3 tem `busca_digitos` justamente
para isso; a diferença também é classe *resultado*.

## Números por consulta (v2, 12/11/2026)

`/api/contatos?q=` (LIKE, sem limite) e `/api/busca?q=` (FTS, teto 20):

| Termo | contatos | busca |
| :--- | --: | --: |
| *(vazio)* | 1.802 | — |
| `cartório` | 209 | 20 |
| `cartorio` | 0 | 20 |
| `vitória` | 166 | 20 |
| `vitoria` | 34 | 20 |
| `sede` | 286 | 1 |
| `atendimento` | 781 | 18 |
| `juizado` | 127 | 11 |
| `protocolo` | 37 | 20 |
| `civel` | 19 | 20 |
| `distribuicao` | 4 | 9 |
| `vara do trabalho` | 0 | 20 |
| `cartorio de registro` | 0 | 20 |
| `firma` | 0 | 0 |
| `imobiliario` | 0 | 0 |
| `273134` | 0 | 0 |

A linha `cartorio` × `cartório` e a coluna `busca` saturada são o retrato da armadilha 3 e 4.

## Critério de aceite

1. `comparar-contrato.py` sem nenhuma linha **DIFERENTE** nas rotas de paridade estrita.
2. Toda diferença em rota *resultado* tem uma linha de justificativa neste documento, com
   número medido (não "melhorou").
3. `setores` não entra no aceite: o modelo mudou.
4. Contagem de contatos por comarca, fórum e unidade idêntica — é o que o usuário conta na
   tela.

## Como rodar

```bash
# 1. subir o v2 (na raiz do repositório do v2)
SIMULACAO_AUTO_APROVAR=1 ADMIN_EMAILS=dono@exemplo.jus.br PORT=8011 python3 app.py

# 2. capturar o fixture (neste repositório)
python3 scripts/capturar-contrato.py http://127.0.0.1:8011 docs/paridade/esperado.json

# 3. quando a v3 responder, capturar de novo e comparar
python3 scripts/capturar-contrato.py http://127.0.0.1:8000 /tmp/esperado-v3.json
python3 scripts/comparar-contrato.py docs/paridade/esperado.json /tmp/esperado-v3.json
```

Modo v3 (captura ao vivo, sem fixture intermediário):

```bash
# a v3 no ar, com o seed mascarado do v2
python3 scripts/comparar-contrato.py --v3 http://127.0.0.1:8000

# quando todas as rotas de leitura existirem, rota pendente também reprova
python3 scripts/comparar-contrato.py --v3 http://127.0.0.1:8000 --exigir-completo
```

Autoteste (fixture contra ele mesmo, tem de dar PASS em tudo):

```bash
python3 scripts/comparar-contrato.py docs/paridade/esperado.json docs/paridade/esperado.json
```

## Lado da v3 — modo `--v3` (issue #8)

O comparador passou a falar com a v3 no ar. Ele captura o que a v3 **já expõe**, no mesmo
formato do fixture, e compara só os campos cobertos — o que falta vira `PENDENTE`, não
diferença escondida:

| Rota | Estado na v3 | O que é comparado |
| :--- | :--- | :--- |
| `hierarquia` | **completa** | `foruns_total`, `locais`, `nos_total`, `ordem`, `uteis` |
| `comarcas` | **parcial** | `total` e `ordem`, derivados de `/api/v1/hierarquia`; `por_comarca` ainda não tem rota |
| `busca` | **parcial** | `total` de cada uma das 16 consultas do fixture |
| `foruns` | **completa** | `ordem`, `totais` e `n_unidades` das 6 comarcas do fixture (de 69), via `/api/v1/locais` + `/nos` |
| `unidades` | **completa** | `ordem` e `totais` dos 6 fóruns do fixture (de 72), com o "Atendimento geral" remontado |
| `contatos` | **parcial** | `total` de 5 dos 7 filtros: `comarca_id` e `forum_id` traduzidos para chave; `unidade_id` não é comparável por nome |
| `contatos_q` | **parcial** | `total` das 18 consultas, classe **resultado**: o `q` da v3 lê rótulo e lugar, o do v2 lia `nome`/`cargo` |
| `setores` | **sem equivalente** | árvore única de nós no v3 |

O recorte é declarado em `COBERTURA_V3`, ao lado de `CLASSES`: o comparador não pode
anunciar paridade que a v3 não tem.

### A listagem por canal, medida em 25/11/2026

Antes de o comparador consumir `/api/v1/locais`, `contatos` foi medido à mão, porque os alvos do v2
recortam por **nome** de comarca e faltava a rota que traduz nome em chave. Desde 10/12/2026 o
comparador traduz os filtros e compara 5 dos 7: `comarca_id` vira `comarca=` (e a comarca "Sede
Administrativa" vira `local=MUN0000`, porque na v3 a Sede é local), `forum_id` vira `local=`.
`unidade_id` fica de fora: o v2 o resolve por id interno e o nome se repete entre fóruns
("Protocolo • Distribuição" existe em dois). A medição à mão foi:

| Consulta | v2 | v3 | Leitura |
| :--- | --: | --: | :--- |
| sem filtro | 1.802 | 1.802 | igual |
| Sede | 286 | 286 | igual |
| Vitória (comarca) | 166 | 166 | igual |
| `q=cartório` | 209 | 215 | +6: a árvore de nós do v3 nomeia unidades que as tabelas `unidades`/`setores` do v2 não tinham |
| `q=cartorio` | 0 | 215 | divergência desejada: `norm_texto` no lugar do `LIKE` |
| `q=sede` | 286 | 286 | igual |
| `q=vitoria` | 34 | 166 | divergência desejada: os 34 do v2 casavam e-mail com "vitoria" sem acento |
| `q=atendimento` | 722 | 166 | **lacuna de modelo**: os 722 vêm de `nome`/`cargo`, que o v3 não guarda |

A ordem também é a do catálogo: local por `ordem_num`/`ordem_idx` e, dentro dele, o `ordem_idx` do
contato — o `ordem_num` numera por bloco de unidade e espalharia o WhatsApp do gabinete para o fim
da lista.

### Os locais, medidos em 10/12/2026

`GET /api/v1/locais` fecha a lacuna do mapa nome→chave: devolve os 73 locais (72 fóruns + a Sede
`MUN0000`) com a comarca em chave e nome, na ordem do catálogo. Medido contra o seed carregado:

| Grandeza | v3 | Leitura |
| :--- | --: | :--- |
| locais | 73 | 72 `FORUM` + 1 `SEDE` (`MUN0000`) |
| comarcas com fórum | 69 | Vitória, Vila Velha e Viana têm dois |
| nós | 856 | 244 de primeiro nível — é o `nos` da rota |
| contatos | 1.802 | somando, por local, os do local e os dos nós |
| Sede | 21 / 286 | nós de primeiro nível / contatos |

O comparador aplica a translação: o `n_unidades` do v2 vale `nos` + 1 **quando o fórum tem contato no
nível do local** — no seed os 72 têm, de 1 a 25. O v2 contava uma unidade virtual ("Atendimento
geral") para o bloco de contatos que o catálogo imprime sem título, direto sob o cabeçalho do fórum;
a v3 os deixa com `no_id` nulo. Com a translação, `n_unidades` e `totais` batem nos oito fóruns
amostrados do fixture.

### Os nós do local, medidos em 10/12/2026

`GET /api/v1/locais/{chave}/nos` é o par de `/api/unidades?forum_id=`: devolve os nós de primeiro
nível **ativos** do local na ordem do catálogo, com `contatos` por subárvore (o total que o v2
publicava por unidade) e `contatos_sem_no`, o bloco que o catálogo imprime sem título.

| Grandeza | Valor | Leitura |
| :--- | --: | :--- |
| nós de primeiro nível | 244 | nos 73 locais; Sede (`MUN0000`) com 21 |
| nós sem contato | 0 | o `HAVING COUNT(ct.id)>0` do v2 não descarta ninguém — as duas listas batem nome a nome |
| contatos sem nó | 572 | de 1 a 25 por local; é o "Atendimento geral" virtual do v2 |
| profundidade abaixo da raiz | 1 | nó → filho; a contagem da subárvore não depende disso |
| nós arquivados no seed | 0 | a regra de arquivamento só é provada pela base sintética de `NosDoLocalTest` |

Medido contra o seed carregado: nos seis fóruns do fixture de `unidades`, nome, ordem e totais batem
item a item — e o total por fórum fecha quando se soma `contatos_sem_no`. Nenhum contato do seed
fica sem nó: 572 + 1.230 = 1.802.

### O comparador ligado nas três rotas, em 10/12/2026

O modo `--v3` passou a consumir `/api/v1/locais`, `/api/v1/locais/{chave}/nos` e `/api/v1/contatos`,
e o job `Contrato v2 × v3` roda com `--exigir-completo` — rota que desaparecer reprova. O que ele
compara, e o recorte que ele declara:

| Rota do fixture | Classe | Recorte |
| :--- | :--- | :--- |
| `foruns` | estrita | 6 comarcas do fixture (de 69): `ordem`, `totais` e `n_unidades` |
| `unidades` | estrita | 6 fóruns (de 72), com o "Atendimento geral" remontado de `contatos_sem_no` |
| `contatos` | estrita | 5 dos 7 filtros; `unidade_id` não é comparável por nome |
| `contatos_q` | resultado | 18 consultas por `total`; a diferença de `q` é decisão, não regressão |
| `comarcas` | estrita | `total`/`ordem` da árvore; `por_comarca` continua sem rota |
| `busca` | resultado | `total` saturado em 20 no v2 |

Medido à mão antes de ligar, contra o seed: os oito fóruns de `foruns` batem em `totais` e em
`n_unidades = nos + 1`; os seis de `unidades` batem em nome, ordem e total; os totais de comarca
batem (Vitória 166, Vila Velha 91, Sede 286) e os de fórum também (85 e 81).

### Recall da busca, medido em 25/11/2026

O fixture do v2 guarda o `total` **saturado no limite de 20** (armadilha 4). A v3 conta
todas as ocorrências; por isso a coluna v3 quase nunca bate com a v2, e isso é esperado:

| Termo | v2 | v3 | Por quê |
| :--- | --: | --: | :--- |
| `cartorio` / `cartório` | 20 | 154 | v2 satura em 20; v3 conta tudo e normaliza acento |
| `atendimento` | 18 | 119 | idem |
| `civel` | 20 | 125 | idem |
| `juizado` | 11 | 148 | idem |
| `protocolo` | 20 | 37 | idem |
| `distribuicao` | 9 | 21 | idem |
| `vitoria` / `vitória` | 20 | 71 | idem |
| `273134` | 0 | 17 | v2 mascara o telefone e perde o prefixo; v3 busca nos dígitos |
| `a` | 20 | 0 | v3 descarta palavra com menos de 3 letras (`termos()`), então a consulta fica vazia; v2 casa tudo |
| `cartorio de registro` | 20 | 1 | v2 é OR; v3 exige todos os termos |
| `vara do trabalho` | 20 | 9 | idem |
| `sede` | 1 | 8 | v3 indexa nós e unidades, não só contatos |
| `firma` / `imobiliario` | 0 | 0 | iguais |

Essas diferenças são **decisão**, não regressão: por isso `busca` é classe *resultado*.
Quando o `limite` alto for comparado por conjunto de chaves — e não por total — a linha
`cartorio` ainda vai divergir por saturação do v2, e a justificativa continua esta.

### Prova do critério de aceite

Com a v3 local (seed real, 1.802 contatos):

```text
$ python3 scripts/comparar-contrato.py --v3 http://127.0.0.1:8013
hierarquia     PASS       estrita (completa)
comarcas       PASS       estrita (parcial 2/2 campos)
busca          RECALL     resultado (total por consulta) — 14 diferença(s)
foruns         PENDENTE   estrita — rota existe (/api/v1/locais); falta o comparador consumi-la
...
RESULTADO: ok          # exit 0
```

Diferença plantada de propósito (`nos_total` 856 → 857 num servidor falso):

```text
hierarquia     DIFERENTE  estrita (completa) — 1 diferença(s)
                hierarquia.nos_total: 856 × 857
RESULTADO: falhou      # exit 1
```

### CI

O job `contrato` vive no `testes.yml` e roda **a pedido** (`workflow_dispatch`), como o
`seed`: clona o v2, sobe a v3 com o seed real e compara. Ele ainda **não bloqueia** —
falta ligar o comparador a `locais`, `nos` e `contatos`. No dia em que as rotas estiverem
ligadas, o `--exigir-completo` vira o padrão e o job entra no push/PR.

## O que este documento não cobre

- Rotas de escrita, autenticação, auditoria e administração. A paridade ali é de
  comportamento e já está especificada no `fase-3-arquitetura-e-adrs.md`.
- A diferença de 286 registros entre v1 e v2: **caso fechado em 12/11/2026**, e não por
  comparação com o v1. Os 286 são o bloco da estrutura central (Sede), que o v2 passou a
  incluir em `/api/contatos` por decisão registrada (opção C, `939311e`); o catálogo de
  ramais da Sede de 28/08/2026 tem exatamente **286 contatos em 179 nós**, e a
  reconciliação de 12/11/2026 confirmou 177 deles por documento (1 ausente, 1 parcial, por
  diferença de rótulo). Ou seja: 1.516 das comarcas + 286 da Sede = 1.802, conforme a fonte
  oficial, não conforme o v1. Ver `docs/reconciliacao-2026-11-12.md`.
