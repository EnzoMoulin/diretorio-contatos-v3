# Reconciliação da base × catálogos oficiais — 12/11/2026

Conferência única, como pedido: a base do diretório contra os três documentos que a
originaram. Não é rotina periódica — os dados são de demonstração e não precisam
envelhecer bem, mas precisam estar certos agora.

## Fontes da verdade usadas

| Documento | Versão | O que sustenta na base |
| :--- | :--- | :--- |
| Catálogo de ramais por comarcas | JUNHO/2026 | 69 comarcas, 72 fóruns, 659 nós e 1.478 contatos do interior e da Grande Vitória |
| Catálogo de ramais da Sede | 28/08/2026 | 179 nós e 286 contatos da Sede (observação "catálogo agosto/2026") |
| ofício de março/2024 — Diretoria do Foro (processo administrativo interno) | 03/2024 | 43 contatos de Vitória (observação "ofício de março/2024") |

Os três PDFs ficam em `../dados/catalogo-2026/` (fora do git, junto com os CSVs).
Cópias de trabalho extraídas por `pdftotext`.

## Como foi conferido

`scripts/reconciliar-catalogo.py` lê os PDFs, reconstrói a estrutura (comarca → fórum →
unidade) e compara cada nome da base com o texto do catálogo **por cobertura de
palavras**, não por substring: no PDF a etiqueta e o telefone ficam em subcolunas, então
uma etiqueta longa aparece cortada por números no meio ("Gabinete da 1ª Vara da Fazenda /
(27) 3334-XXXX / Pública Estadual…"). Substring reprovaria nome correto; cobertura não.

Limiares: ≥ 90% das palavras presentes = confirmado; 60–89% = parcial (diferença de
redação); < 60% = ausente (ou atribuído a outra comarca — o script testa o catálogo
inteiro nesse caso, para separar erro de dado de erro do parser).

## Resultado

| Item | Conferidos | Confirmados | Divergente | Natureza |
| :--- | --: | --: | --: | :--- |
| Comarcas | 69 | 69 | 0 | — |
| Fóruns | 72 | 72 | 0 | 1 com nome ampliado |
| Nós de comarca | 659 | 652 | 0 ausentes · 7 parciais | redação / atribuição |
| E-mails de comarca | 297 | 296 | 1 | artefato de extração; base correta |
| Nós da Sede | 179 | 177 | 1 ausente · 1 parcial | redação |
| ofício de março/2024 | 23 e-mails | 23 | 0 | — |

Estrutura da base: **69 comarcas + Sede · 72 fóruns · 838 nós · 1.807 contatos**
(1.019 telefone, 444 ramal, 297 e-mail, 47 WhatsApp) **· 11 telefones úteis**.
Nenhuma comarca do catálogo falta na base e nenhuma comarca da base sobra.

## A única divergência de conteúdo — e a correção aplicada

**`C000978`, "PID • Central de Atendimento" de São José do Calçado.** A base trazia
`contato.demo1@exemplo.jus.br`, um preenchimento provisório; o catálogo de junho traz o
endereço institucional dessa central (`pid.sjcalcado@…`). Era o único lugar em que a base
tinha um valor inventado onde a fonte tinha dado.

Corrigido em 12/11/2026 no CSV de origem e no `seed_mascarado.json` da v2, agora como
`pid.sjcalcado@exemplo.jus.br` — parte local da fonte, domínio de demonstração, como os
outros 296. Conferido no banco recriado: 1.807 contatos, nenhum e-mail `demo` restante.
Depois da correção, a conferência fecha em **296 de 297**.

**`C000033` — falso positivo, base correta.** O e-mail da 10ª Vara Criminal de Vitória
aparece no Ofício com hífen colado à palavra anterior ("1ª Vara Criminal -`10criminal`-…"),
e o extrator cria um endereço fantasma começando com hífen. A base gravou o endereço certo;
nada a corrigir.

## O que é diferença de redação, não de dado

- `Fórum de Viana (Areinha)` — o catálogo escreve só "Fórum de Viana"; "Areinha" é o bairro,
  acrescentado na base para desambiguar.
- `Central de Mandados`, `1ª Contadoria`, `2ª Contadoria` (Vitória) — não estão no catálogo
  por comarcas; estão no ofício de março/2024, que é a fonte desses contatos. Confirmados lá.
- `Atendimento Vara Cível` / `Gabinete Vara Cível` (Viana) — o catálogo lista "Vara Cível /
  Cartório / Gabinete" em linhas separadas; a base agrupou em dois nós.
- `Subsecretaria Geral` × "Sub Secretaria Geral" (Sede) — grafo e separação.
- `Unidade de Coordenação de Programas (UCP)` × "UCP" (Sede) — a base expandiu a sigla.

Essas cinco ficam como estão: mudar a base para copiar a redação do PDF perderia a
desambiguação que a base ganhou.

## O que a base muda em relação à fonte — e por quê

Comparação direta CSV ↔ `seed_mascarado.json` (o que o app carrega):

- **33 nós renomeados por mascaramento**: 30 "Gabinete de Desembargador 01…30" e
  3 "Comissário 01…03" no lugar dos nomes de pessoa que existem no catálogo de agosto.
  O nome de pessoa existe **só** na fonte crua (`dados/`, fora do git); o que é servido não
  tem nenhum.
- **4 nós desambiguados** (`Gabinete, Assessoria e Sala de Audiência da 10ª Secretaria
  Inteligente (3º JEC)` etc.): a base acrescentou o Juizado entre parênteses porque o
  catálogo repete o mesmo rótulo para blocos diferentes.
- **1 comarca renomeada**: `MUN0000` é "Sede Administrativa" na base, e no catálogo aparece
  com o nome institucional do tribunal — a regra do projeto é não levar nome institucional
  para dentro do sistema.
- **297 e-mails com domínio trocado** para `@exemplo.jus.br` e **1.019 telefones + 444
  ramais com dígitos finais em `XXXX`**: mascaramento aplicado já no export dos CSVs, então
  CSV e seed coincidem.
  A **parte local do e-mail é preservada de propósito** (ex.: `1criminal-vitoria@exemplo.jus.br`):
  ela é derivada de número de vara + unidade + comarca, informação pública do próprio
  catálogo, e mantê-la é o que deixa a busca por e-mail e a identificação por comarca
  funcionarem no demo. Conferi as **279 partes locais distintas**: nenhuma é nome de pessoa
  (`nome.sobrenome`); todas carregam palavra de unidade (`vara`, `civel`, `criminal`, `jec`,
  `contadoria`, `secretaria`, `gabinete`, `atendimento`, `pid`…). O que o mascaramento tira é
  o último passo — trocar o domínio de volta entregaria um endereço que talvez exista —, e
  isso é o mesmo critério dos telefones, que mantêm DDD e prefixo e escondem só o final.

## O que este laudo não prova

- **Conteúdo dos telefones.** Estão mascarados na base; a conferência prova que o contato
  existe e a que unidade pertence, não que o número está discado certo. Provar exigiria a
  base sem máscara.
- **Microregião.** A coluna `MICRORREGIAO` foi conferida inteira em 18/12/2026 contra o
  agrupamento do catálogo (ver "Quinta correção"): 69 de 69 comarcas caem no bloco da sua
  microrregião. O que o método não prova é a divisão em si — ela é a declaração do catálogo.
- **45 linhas do PDF sem atribuição de comarca** (cabeçalhos de página, mapa, índice). Não
  afetam nenhuma contagem acima, mas explicam por que a extração tem 45 "órfãos".
- **Completude da fonte.** Se o catálogo de junho não listar uma unidade que existe, esta
  conferência não tem como saber — ela prova aderência à fonte, não verdade de campo.

## O caso dos 286 — fechado por esta conferência

A diferença de 286 registros entre o v1 e o v2 do diretório estava registrada como caso
aberto: não se sabia se era porte fiel do v1 ou defeito introduzido no v2. Esta conferência
fecha o caso **pela fonte oficial, sem comparar os dois bancos**:

- o catálogo de ramais da Sede de **28/08/2026** tem **286 contatos em 179 nós** — e a base
  tem exatamente 286 contatos nesse bloco (177 confirmados por documento, 1 ausente e 1
  parcial por diferença de rótulo, ambos já explicados acima);
- 1.521 (69 comarcas) + 286 (Sede) = **1.807**, que é o total declarado;
- a inclusão da estrutura central em `/api/contatos` é decisão registrada (opção C,
  `939311e`), travada por `TestContagens` (lista plana = árvore = banco).

Conclusão: os 286 não são regressão do v2, são o bloco que o v1 não trazia na lista plana —
e o número que a fonte datada confirma é o do v2. O caso deixa de estar aberto; não é
necessário investigar o `src/frontend` do v1 para decidir nada.

## Conclusão

A base está **aderente aos três catálogos**: nenhuma comarca, nenhum fórum e nenhum nó
ausente; 296 dos 297 e-mails confirmados por documento; os 286 contatos da Sede e os 43 do
Ofício batem com suas fontes. A única divergência de conteúdo que existia — o e-mail
provisório de São José do Calçado — foi corrigida. As cinco diferenças de redação ficam como
estão, porque a base desambiguou o que o PDF repete. Não há segunda rodada a fazer enquanto a
fonte não mudar.

## O que fica congelado a partir daqui

Esta é a base final de demonstração da v3. Duas travas baratas garantem que ela
não se perde nem se contamina:

1. **Manifesto com hash** — `../dados/catalogo-2026/base-verificada.json`, gerado junto
   com o laudo (`--manifesto`). Guarda a data, as contagens, o SHA-256 dos cinco CSVs e o
   dos três PDFs. O `estado.sh` do workspace lê esse arquivo, recomputa os hashes em cada
   execução e responde "base intacta" ou acusa qual arquivo mudou desde a conferência.
2. **Varredura do seed** — `scripts/varrer_privacidade.py --seed
   ../diretorio-contatos-v2/seed_mascarado.json`. O seed vive no repositório da v2 e não é
   versionado neste repo, então a varredura daqui nunca o lia: aquele era o ponto cego.
   O modo `--seed` falha se encontrar telefone/e-mail fora do padrão sintético ou **nome
   de pessoa** em nó, rótulo de contato ou telefone útil. `--autoteste` roda 33 casos e
   prova que o detector não é um carimbo: pega nome de pessoa e ignora "Manutenção
   Predial", "Cíveis Reunidas", "Comissários da Infância e Juventude" e "Gabinete de
   Desembargador 01".

## Como repetir

```bash
cd diretorio-contatos-v3
python3 scripts/reconciliar-catalogo.py \
  --base ../dados/mascarados-oficial \
  --comarcas ../dados/catalogo-2026/ramais-comarcas-junho-2026.pdf \
  --sede ../dados/catalogo-2026/ramais-sede-agosto-2026.pdf \
  --oficio ../dados/catalogo-2026/oficio-432-2024.pdf \
  --seed ../diretorio-contatos-v2/seed_mascarado.json \
  --saida ../dados/catalogo-2026/reconciliacao.json \
  --manifesto ../dados/catalogo-2026/base-verificada.json
```

Requer `poppler-utils`. O JSON de saída é o laudo em forma de dado; ele contém nomes de
unidades e contagens, não telefone, e-mail nem nome de pessoa.

## Correção posterior — e-mail do Fórum Cível (18/12/2026)

A conferência acima comparou os contatos (`CONTATOS.csv`) e as chaves e nomes dos fóruns;
o campo `EMAIL` de `FORUM.csv` ficou fora do confronto. O dono viu no cartão do Fórum
Cível o endereço do Fórum Criminal (`vitoria@exemplo.jus.br`) e o cabeçalho da página 7
do catálogo de comarcas traz o do Fórum Cível, `editais-civel-vitoria@exemplo.jus.br`
(que já constava no contato `C000003`). Corrigido `FOR0001` em
`dados/mascarados-oficial/FORUM.csv` e no `seed_mascarado.json`; o banco SQLite da v2 e
o Postgres local da v3 foram alinhados. Os 1.807 contatos, 297 e-mails de contato e 296
confirmados não mudaram; o manifesto foi regerado em 18/12/2026 com os hashes novos
(`conferido_em` mudou de 19/11 para 18/12) e o comando de reprodução passou a incluir
`--seed`, como o manifesto já trazia.

## Segunda correção — conferência de todos os e-mails (18/12/2026)

Depois do reparo do `FOR0001`, o dono pediu a conferência de cada **Comarca**, **Fórum/Órgão (Sede)** e **Unidade** contra o catálogo, com atenção a Prainha e Serra (que não têm e-mail de
fórum no catálogo). O confronto foi feito bloco a bloco: os 72 cabeçalhos de fórum de
`ramais-comarcas-junho-2026.pdf` contra `FORUM.csv`, e cada ocorrência de `@tjes.jus.br` dos
catálogos contra os contatos `E-mail` de `CONTATOS.csv`; o `ramais-sede-agosto-2026.pdf` não tem
e-mails, e `COMARCAS.csv` não tem coluna de e-mail.

**Fóruns corrigidos** (18/12/2026):

| Fórum | Antes | Catálogo / depois |
| :--- | :--- | :--- |
| `FOR0004` Fórum da Prainha (Vila Velha) | `vvelha@exemplo.jus.br` | sem e-mail no cabeçalho (`''`) |
| `FOR0005` Fórum de Serra | `serra@exemplo.jus.br` | sem e-mail no cabeçalho (`''`) |
| `FOR0030` Fórum de Apiacá | `apiaca@exemplo.jus.br` | `varaunica-apiaca@exemplo.jus.br` |
| `FOR0032` Fórum de Cachoeiro de Itapemirim | `cachoeiro@exemplo.jus.br` | sem e-mail no cabeçalho (`''`) |

Os quatro valores antigos vinham de linhas de unidade do catálogo (o e-mail de outra unidade ou
do gabinete), não do cabeçalho do fórum. `FOR0001` continua com
`editais-civel-vitoria@exemplo.jus.br`. Os 69 fóruns que o catálogo traz com e-mail de cabeçalho
batem com `FORUM.csv`; os três sem e-mail de cabeçalho (`FOR0004`, `FOR0005`, `FOR0032`) ficam
com campo vazio. O catálogo repete o e-mail do cabeçalho em quatro unidades que a base não
modela como nó (`Diretoria do Foro` de Aracruz, `Secretaria de Gestão do Foro` de Ibiraçu,
Colatina e Nova Venécia); o e-mail já está no fórum e não é duplicado como contato.

**Contatos corrigidos** (na base oficial e no seed da v2):

- `C001474` (`3secunificada-serra@exemplo.jus.br`) saiu de `UNI0094` (`3ª Secretaria Inteligente`
  do Fórum Annibal de Athayde Lima, Vila Velha) e foi para `UNI0159` (`3ª Secretaria Inteligente`
  do Fórum de Serra, página 14 do catálogo de comarcas).
- `C001808` (`1secunificada-cachoeiro@exemplo.jus.br`) criado em `UNI0401` (`1º Secretaria
  Inteligente (Vara Cível)`, Cachoeiro), que estava sem o e-mail que o catálogo lista.
- Removidas seis linhas que repetiam um e-mail sem segunda ocorrência no catálogo, todas em
  unidade errada: `C000677` (`cariacica@`, Portaria), `C001593` (`4secunificada-cariacica@`,
  1ª Vara da Infância e da Juventude), `C000702` (`muqui@`, Vara Única), `C000685` (`ibitirama@`,
  Secretaria de Gestão do Foro • Portaria), `C000698` (`mfreire@`, Vara Única) e `C000691`
  (`marilandia@`, Portaria).

**Contagens finais:** 1.802 contatos (eram 1.807), 292 e-mails de contato (eram 297), 856 nós,
11 telefones úteis, 69 comarcas + Sede, 72 fóruns e 73 locais. Dos 292 e-mails de contato, 273
estão no catálogo de comarcas e 19 no Ofício 432/2024 — **292 de 292 localizados**, sem falso
positivo. A extração precisou exigir início alfanumérico (`[A-Za-z0-9]`) depois do separador
` - ` do ofício, que antes capturava `-10criminal-vitoria` como se fosse outro endereço; com a
correção, o confronto também fecha em `fora_do_catalogo = 0` e `no_catalogo_e_nao_na_base = 0`.
Nenhum contato exibe e-mail divergente do catálogo.

**Interface:** com o e-mail do fórum também presente em `contatos` (linha `Institucional`), o
topo do cartão deixa de repeti-lo quando o mesmo valor já está na lista de contatos; a página do
fórum mostra uma vez, na lista. A página de unidade não herda mais o e-mail do fórum no topo —
mostra apenas os contatos da própria unidade. Os testes novos em `LocalTest` cobrem os dois casos.

## Terceira correção — ordem do catálogo e e-mails de fórum versionados (18/12/2026)

**Ordem.** `scripts/ordenar-catalogo.py` passou a resolver o fórum efetivo do contato pelo nó da
unidade quando `contatos[*].forum` está vazio (848 dos 1.134 contatos nessa condição; os outros
286 são da Sede) e a gravar os nós em pré-ordem (unidade, setores, próxima unidade). Com isso os
1.802 contatos foram gravados na ordem de leitura do catálogo: fórum/Sede (bloco direto) antes
das unidades; cada unidade seguida dos seus setores em pré-ordem; dentro de cada bloco, todos os
números do mesmo rótulo juntos, no primeiro lugar em que o rótulo aparece; `ordem` reescrita de
1…n por bloco e `idx` regravado como a posição global 0…1.801 (a ordem de leitura), de modo que
`/api/contatos` da v2 (agora ordenado por `ordem_idx`) e `/telefones` da v3 também saem na ordem
do catálogo. A Sede fica no fim, depois dos 72 fóruns. O SQLite da v2 (1.802 contatos) e o
Postgres local da v3 foram recarregados a partir do seed. Na v3, `Contato::naOrdemDoCatalogo` e
as duas consultas da ficha em `ObterLocal` deixaram de forçar `descricao = 'Geral'` ao topo e
passaram a ordenar só por `ordem_num, ordem_idx, chave`; `LocalTest` foi ajustado para a ordem
real (e-mail institucional antes de Telefone · Geral).

**E-mails de fórum no CI.** A conferência manual dos 72 cabeçalhos de fórum virou fixture
versionada na v2 (`docs/catalogo-emails-foruns.json`, com os endereços de exemplo mascarados) e
script `scripts/verificar-emails-foruns.py`, executado no job `test` de
`.github/workflows/testes.yml` (v2). Qualquer edição futura do seed que troque, apague ou crie
e-mail de fórum sem refletir o catálogo falha o CI. O reconciliador da v3 continua conferindo os
292 e-mails de contato; os dois controles são complementares.

## Quarta correção — CEPs do Edifício Greenwich e catálogo da Sede conferido (18/12/2026)

**Três CEPs.** As unidades `UNI0001` (Protocolo • Distribuição), `UNI0006` (5ª Secretaria
Unificada) e `UNI0007` (6ª Secretaria Unificada), do Fórum Cível (`FOR0001`), estavam com
`29000-000` no seed da v2 e no Postgres local da v3; o catálogo de comarcas (junho/2026) e o
`UNIDADES_ORGANIZACIONAIS.csv` trazem `29050-275` para as três — Edifício Greenwich, Rua
Desembargador Homero Mafra, 89, 11º andar. O endereço já estava certo; só o CEP divergia.
Corrigido em `seed_mascarado.json` (diretorio-contatos-v2#105) e o Postgres local recarregado pelo
`db/carregar-seed.py` + `db/carregar-geo.py`; as 21 invariantes de `db/verificar-carga.sql`
passam. Nenhum nó do seed resta com `29000-000`; todos os CEPs batem com o catálogo, exceto as
duas divergências deliberadas já documentadas — `FOR0002` com `29066-380` (Av. Fernando Ferrari,
1000, Mata da Praia; endereço atual do Fórum Criminal) e a Sede com `29050-906` no loader da v3
(o volume de ramais da Sede não traz CEP). Manifesto `base-verificada.json` e
`reconciliacao.json` regerados; `estado.sh` fecha com base e seed intactos.

**Catálogo da Sede (agosto/2026), conferido contra o PDF.** A base tem 179 nós e 286 contatos na
Sede (`FORUM_ID` vazio). Contra o volume de ramais da Sede:

- **Nomes — 179 de 179.** 177 aparecem literalmente no PDF; os outros dois são grafia:
  `Subsecretaria Geral` está como "Sub Secretaria Geral" (duas palavras) e `Unidade de Coordenação
  de Programas (UCP)` aparece pela sigla "UCP". No seed, 31 desses nomes estão mascarados (os 30
  gabinetes de desembargador, pelo número, e a Presidência, sem o nome do desembargador); o CSV
  traz os nomes que o PDF confirma.
- **Contatos — 286 = 223 ramais + 63 telefones**, e a contagem independente dos números do PDF
  fecha: 63 números completos (62 no formato `DDDD-DDDD` + o `0800-970-2442` da Ouvidoria) e 223
  ramais (222 de quatro dígitos + o ramal `9` da Telefonista); ficam de fora o `2026` do rodapé e
  o segundo `2126` de "2164•2126•2126" em Cíveis Reunidas, que a base modela em dois contatos
  (`C001522` e `C001523`).
- **Descrições — 286 de 286 iguais às do CSV**: 246 aparecem literalmente no PDF, 38 são os
  gabinetes mascarados (`Gabinete de Desembargador 01…30`, em 30 gabinetes), uma é a sigla UCP e
  uma é a Subsecretaria pela grafia do PDF.
- **Endereço, CEP e e-mails:** o PDF da Sede não traz nenhum dos três (0 "Rua", 0 CEP, 0 "@"); o
  endereço oficial do Palácio da Justiça segue vindo do loader/`DiretorioSeeder` (#141).
- **Ordem:** a Sede é o último bloco do seed — nós em `idx` 659…837 e contatos em `idx`
  1516…1801, depois dos 72 fóruns — e o bloco direto (Geral, Telefonista ×3, Recepção) vem antes
  das unidades, como em #104; o `ObterLocal` real devolve essa ordem sem divergência.

## Quinta correção — MICRORREGIAO conferida e CEP do Fórum Criminal mantido (18/12/2026)

**CEP do Fórum Criminal (`FOR0002`).** O seed da v2 mantém `29066-380` (Avenida Fernando
Ferrari, 1000, Mata da Praia), como antes desta rodada. O dono confirmou em 18/12/2026 que esse
é o CEP real e que a informação anterior de `29015-160` foi engano. O catálogo de comarcas de
junho/2026, no verbete do Fórum Desembargador José Mathias de Almeida Neto, e o `FORUM.csv`
trazem `29015-160`; a diferença segue como divergência deliberada do seed, não como erro de
carga. A troca para `29015-160` feita em diretorio-contatos-v2#106 foi revertida em
diretorio-contatos-v2#107, com SQLite e Postgres locais realinhados; endereço e coordenada não
mudam. O seed volta ao hash `8bcec8ec…584c78`; `base-verificada.json` e `reconciliacao.json`
foram regerados, e `.contagens`, README e paridade acompanham o hash.

**MICRORREGIAO — 69 de 69 comarcas.** Conferidos os 69 nomes de `COMARCAS.csv` contra os blocos
de comarcas das barras laterais do catálogo, nas páginas físicas de abertura de cada uma das 10
microrregiões (4 Metropolitana, 15 Central Serrana, 16 Sudoeste Serrana, 18 Litoral Sul, 22
Central Sul, 25 Caparaó, 28 Rio Doce, 31 Centro-Oeste, 34 Nordeste e 37 Noroeste): todas as 69
comarcas caem no bloco da microrregião que o CSV declara; a Sede fica fora das 10 por ser
`Órgão Estadual`. Duas ressalvas de extração, sem efeito na base: a barra de Central Sul omite o
nome "Apiacá" ao lado do `PÁG. 42` (a comarca abre a página, e o rodapé lista Apiacá • Atílio
Vivacqua • Cachoeiro de Itapemirim), e a barra grafa "Atílo Vivacqua" sem o segundo `i` (a
grafia do CSV, `Atílio Vivacqua`, foi mantida). O índice geral (p. 3) lista as páginas de início
uma a menos que as barras laterais a partir de Central Serrana (27 vs. 28; 30 vs. 31; …; 72 vs.
73; Metropolitana coincide em 07); a conferência usou os blocos nominais das barras, não o
número do índice. A divisão em microrregiões é declaração do catálogo; o que se conferiu foi a
aderência da coluna a ela.
