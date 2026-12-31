<?php

namespace App\Actions;

use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use JsonException;

/**
 * Listagem de contatos por canal (issue #43).
 *
 * O v2 respondia `GET /api/contatos` com 1.807 linhas de uma vez e sem recorte
 * por tipo; a pergunta do balcão ("quais são os telefones desta comarca?")
 * exigia navegar nó a nó. Esta ação devolve a mesma leitura com o eixo `tipo`
 * e com os filtros do v2 — comarca, local, nó e texto —, paginada.
 *
 * Decisões que valem registro:
 *   - **`tipo` é comparado normalizado.** `E-MAIL` e `EMAIL` caem no rótulo
 *     `E-mail` do banco. O catálogo do PJES não tem `Fax`; o tipo não existe
 *     no CHECK do DDL nem é aceito aqui (28/12/2026).
 *   - **Nó filtra a subárvore.** A profundidade máxima abaixo do local é 2, e o
 *     contato do cartório é o telefone que o balcão procura pelo nome da vara:
 *     filtrar por `UNI` inclui os filhos diretos.
 *   - **`q` é filtro sobre o texto normalizado, não busca.** Cada palavra casa
 *     por trecho (ou pelos dígitos) no rótulo do contato — descrição, valor,
 *     unidade, setor, local e comarca —, então `cartorio` acha `Cartório` e
 *     `vitoria` devolve os mesmos 166 da comarca. O v2 fazia `LIKE` sensível a
 *     acento justamente sobre essas colunas e devolvia 0 para `cartorio`.
 *     Semelhança, ranking e tolerância a erro de digitação continuam em
 *     `GET /api/v1/busca`.
 *   - **A ordem é a do seed**, por local e, dentro dele, pelo `ordem_idx` do
 *     catálogo — não pelo `ordem_num`, que numera por bloco de unidade e
 *     espalharia o WhatsApp do gabinete para o fim da lista — e nem pela data
 *     de criação.
 *   - **O recorte intermediário é estreito e o texto é resolvido por nome.**
 *     `filtrados` guarda só id, tipo, chave e as colunas de ordem; os nomes de
 *     comarca, local, nó e setor só são juntados para as linhas da página.
 *     Com `q`, os nomes distintos de nós, locais e comarcas são normalizados
 *     uma vez em CTE materializada e cada palavra vira o conjunto de ids de
 *     local e de nó que casam pelo próprio nome ou pelo nome do pai/comarca; o
 *     `WHERE` do contato testa só o texto dele (`busca_texto`/`busca_digitos`)
 *     e a pertinência a esses conjuntos, em vez de normalizar seis colunas de
 *     cada linha da listagem. Total, contagem por canal e página saem na mesma
 *     consulta.
 */
final class ListarContatos
{
    public const POR_PAGINA = 50;

    public const POR_PAGINA_MAXIMO = 200;

    /** Rótulo como está no banco, por forma normalizada da entrada. */
    private const TIPOS = [
        'TELEFONE' => 'Telefone',
        'WHATSAPP' => 'WhatsApp',
        'RAMAL' => 'Ramal',
        'E-MAIL' => 'E-mail',
        'EMAIL' => 'E-mail',
    ];

    /** Colunas da linha da listagem: as mesmas chaves que `itens` expõe. */
    private const COLUNAS = <<<'SQL'
        ct.chave, ct.tipo, ct.valor, ct.descricao, ct.fonte, ct.vigente_desde,
        ct.ordem_num AS ordem_contato, ct.ordem_idx AS ordem_contato_idx,
        l.chave AS local_chave, l.nome AS local_nome, l.tipo AS local_tipo,
        l.ordem_num AS ordem_local, l.ordem_idx AS ordem_local_idx,
        cm.chave AS comarca_chave, cm.nome AS comarca_nome,
        coalesce(pai.nome, n.nome, l.nome) AS unidade,
        coalesce(pai.chave, n.chave, l.chave) AS unidade_chave,
        CASE WHEN pai.id IS NOT NULL THEN n.nome END AS setor
    SQL;

    /** Rótulo canônico do tipo, ou `null` quando a forma não existe. */
    public static function rotulo(?string $tipo): ?string
    {
        if ($tipo === null || trim($tipo) === '') {
            return null;
        }

        $normalizado = str_replace(['_', ' '], '-', strtoupper(trim(Str::ascii($tipo))));

        return self::TIPOS[$normalizado] ?? null;
    }

    /**
     * @return array{
     *     tipo: string|null,
     *     filtros: array{comarca: string|null, local: string|null, no: string|null, q: string},
     *     total: int,
     *     pagina: int,
     *     por_pagina: int,
     *     paginas: int,
     *     totais: array<string, int>,
     *     itens: list<array<string, mixed>>
     * }
     *
     * `$porPagina = null` devolve o recorte inteiro, sem `LIMIT`: é o que a
     * folha A4 usa, porque papel não pagina. Na API o parâmetro continua
     * limitado por `POR_PAGINA_MAXIMO`.
     */
    public function executar(
        ?string $tipo = null,
        ?string $comarca = null,
        ?string $local = null,
        ?string $no = null,
        string $q = '',
        int $pagina = 1,
        ?int $porPagina = self::POR_PAGINA,
    ): array {
        $rotulo = self::rotulo($tipo);
        $q = trim($q);
        $pagina = max(1, $pagina);
        $porPagina = $porPagina === null ? null : max(1, min(self::POR_PAGINA_MAXIMO, $porPagina));

        [$sql, $parametros] = $this->consulta(
            $comarca,
            $local,
            $no,
            $this->termos($q),
            $rotulo,
            $porPagina,
            $porPagina === null ? 0 : ($pagina - 1) * $porPagina,
        );

        /** @var array<string, mixed> $registro */
        $registro = (array) (DB::selectOne($sql, $parametros) ?? []);

        $total = (int) ($registro['total'] ?? 0);

        // `total` e `itens` respeitam o `tipo`; `totais` não — ele é justamente
        // a contagem por aba.
        $totais = ['Telefone' => 0, 'WhatsApp' => 0, 'Ramal' => 0, 'E-mail' => 0];

        /** @var array<string, int|string> $porCanal */
        $porCanal = self::jsonDoBanco($registro['totais'] ?? null, 'totais');

        foreach ($porCanal as $canal => $n) {
            $totais[(string) $canal] = (int) $n;
        }

        /** @var list<array<string, mixed>> $linhas */
        $linhas = self::jsonDoBanco($registro['itens'] ?? null, 'itens');

        $itens = [];

        foreach ($linhas as $campos) {
            $itens[] = [
                'chave' => (string) $campos['chave'],
                'tipo' => (string) $campos['tipo'],
                'valor' => (string) $campos['valor'],
                'descricao' => (string) $campos['descricao'],
                'comarca' => $campos['comarca_nome'] === null ? null : (string) $campos['comarca_nome'],
                'comarca_chave' => $campos['comarca_chave'] === null ? null : (string) $campos['comarca_chave'],
                'local' => (string) $campos['local_nome'],
                'local_chave' => (string) $campos['local_chave'],
                'local_tipo' => (string) $campos['local_tipo'],
                'unidade' => (string) $campos['unidade'],
                'unidade_chave' => (string) $campos['unidade_chave'],
                'setor' => $campos['setor'] === null ? null : (string) $campos['setor'],
                'fonte' => (string) $campos['fonte'],
                'vigente_desde' => $campos['vigente_desde'] === null ? null : (string) $campos['vigente_desde'],
            ];
        }

        return [
            'tipo' => $rotulo,
            'filtros' => [
                'comarca' => $comarca,
                'local' => $local,
                'no' => $no,
                'q' => $q,
            ],
            'total' => $total,
            'pagina' => $pagina,
            'por_pagina' => $porPagina ?? $total,
            'paginas' => $total === 0
                ? 0
                : ($porPagina === null ? 1 : (int) ceil($total / $porPagina)),
            'totais' => $totais,
            'itens' => $itens,
        ];
    }

    /**
     * Palavras do `q` normalizadas como no resto da busca: sem acento, em
     * minúsculas, e só `[a-z0-9]` — o resto vira separador.
     *
     * @return list<string>
     */
    private function termos(string $q): array
    {
        $normalizado = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($q))) ?? '');

        if ($normalizado === '') {
            return [];
        }

        return array_values(array_unique(array_filter(
            explode(' ', $normalizado),
            fn (string $termo): bool => $termo !== '',
        )));
    }

    /**
     * Consulta única que devolve `total`, `totais` (JSON por canal) e `itens`
     * (JSON da página).
     *
     * Sem `q`, o recorte é um CTE `NOT MATERIALIZED`: o planejador repete a
     * expansão em cada uma das três subconsultas como se fossem três queries
     * soltas — materializar o recorte inteiro custaria mais que os planos
     * separados. Com `q`, o recorte é materializado uma vez porque o filtro é
     * a parte cara e não pode rodar três vezes.
     *
     * @param  list<string>  $termos
     * @return array{0: string, 1: list<mixed>}
     */
    private function consulta(
        ?string $comarca,
        ?string $local,
        ?string $no,
        array $termos,
        ?string $rotulo,
        ?int $porPagina,
        int $deslocamento,
    ): array {
        $filtro = [];
        $parametros = [];

        if ($comarca !== null && $comarca !== '') {
            $filtro[] = 'l.comarca_id = (SELECT id FROM comarcas WHERE chave = ?)';
            $parametros[] = $comarca;
        }

        if ($local !== null && $local !== '') {
            $filtro[] = 'l.chave = ?';
            $parametros[] = $local;
        }

        if ($no !== null && $no !== '') {
            $filtro[] = '(ct.no_id = (SELECT id FROM nos WHERE chave = ?)'
                .' OR ct.no_id IN (SELECT id FROM nos WHERE pai_id = (SELECT id FROM nos WHERE chave = ?)))';
            $parametros[] = $no;
            $parametros[] = $no;
        }

        $colunas = self::COLUNAS;

        if ($termos === []) {
            $where = $filtro === [] ? '' : "\n             WHERE ".implode(' AND ', $filtro);

            $ctes = <<<SQL
                filtrados AS NOT MATERIALIZED (
                    SELECT ct.id AS contato_id, ct.tipo, ct.chave,
                           l.ordem_num AS ordem_local, l.ordem_idx AS ordem_local_idx,
                           ct.ordem_idx AS ordem_contato_idx
                      FROM contatos ct
                      JOIN locais l ON l.id = ct.local_id{$where}
                )
                SQL;
        } else {
            foreach ($termos as $termo) {
                $condicao = ['ct.busca_texto LIKE ?'];
                $parametros[] = '%'.$termo.'%';

                $digitos = preg_replace('/\D+/', '', $termo) ?? '';

                if ($digitos !== '') {
                    $condicao[] = 'ct.busca_digitos LIKE ?';
                    $parametros[] = '%'.$digitos.'%';
                }

                $condicao[] = 'ct.local_id IN (SELECT id FROM locais_casam WHERE termo = ?)';
                $condicao[] = 'ct.no_id IN (SELECT id FROM nos_casam WHERE termo = ?)';
                $parametros[] = $termo;
                $parametros[] = $termo;

                $filtro[] = '('.implode(' OR ', $condicao).')';
            }

            // Os termos já são só `[a-z0-9]` (sem espaço): um texto separado por
            // espaço vira o array no banco via `string_to_array` (B-09), sem
            // montar literal `{...}` na mão.
            array_unshift($parametros, implode(' ', $termos));

            $where = "\n             WHERE ".implode(' AND ', $filtro);

            $ctes = <<<SQL
                distintos AS MATERIALIZED (
                    SELECT nome FROM nos UNION SELECT nome FROM locais UNION SELECT nome FROM comarcas
                ),
                nomes AS MATERIALIZED (
                    SELECT nome, norm_texto(nome) AS normalizado FROM distintos
                ),
                casamentos AS MATERIALIZED (
                    SELECT tm.termo, n.nome
                      FROM unnest(string_to_array(?::text, ' ')) AS tm(termo)
                      JOIN nomes n ON n.normalizado LIKE '%' || tm.termo || '%'
                ),
                locais_casam AS MATERIALIZED (
                    SELECT cs.termo, l.id
                      FROM casamentos cs JOIN locais l ON l.nome = cs.nome
                    UNION
                    SELECT cs.termo, l.id
                      FROM casamentos cs JOIN comarcas cm ON cm.nome = cs.nome
                      JOIN locais l ON l.comarca_id = cm.id
                ),
                nos_casam AS MATERIALIZED (
                    SELECT cs.termo, n.id
                      FROM casamentos cs JOIN nos n ON n.nome = cs.nome
                    UNION
                    SELECT cs.termo, n.id
                      FROM casamentos cs JOIN nos p ON p.nome = cs.nome
                      JOIN nos n ON n.pai_id = p.id
                ),
                filtrados AS MATERIALIZED (
                    SELECT ct.id AS contato_id, ct.tipo, ct.chave,
                           l.ordem_num AS ordem_local, l.ordem_idx AS ordem_local_idx,
                           ct.ordem_idx AS ordem_contato_idx
                      FROM contatos ct
                      JOIN locais l ON l.id = ct.local_id{$where}
                )
                SQL;
        }

        $porTipo = $rotulo === null ? '' : ' WHERE tipo = ?';
        $limite = $porPagina === null ? '' : ' LIMIT ? OFFSET ?';

        $sql = <<<SQL
            WITH {$ctes}
            SELECT
                (SELECT count(*) FROM filtrados{$porTipo}) AS total,
                (SELECT json_object_agg(tipo, n) FROM (SELECT tipo, count(*) AS n FROM filtrados GROUP BY tipo) t) AS totais,
                (SELECT json_agg(x) FROM (
                    SELECT {$colunas}
                      FROM (
                          SELECT * FROM filtrados{$porTipo}
                          ORDER BY ordem_local NULLS LAST, ordem_local_idx, ordem_contato_idx, chave{$limite}
                      ) f
                      JOIN contatos ct ON ct.id = f.contato_id
                      JOIN locais l ON l.id = ct.local_id
                      LEFT JOIN comarcas cm ON cm.id = l.comarca_id
                      LEFT JOIN nos n ON n.id = ct.no_id
                      LEFT JOIN nos pai ON pai.id = n.pai_id
                     ORDER BY f.ordem_local NULLS LAST, f.ordem_local_idx, f.ordem_contato_idx, f.chave
                ) x) AS itens
            SQL;

        if ($rotulo !== null) {
            $parametros[] = $rotulo;
            $parametros[] = $rotulo;
        }

        if ($porPagina !== null) {
            $parametros[] = $porPagina;
            $parametros[] = $deslocamento;
        }

        return [$sql, $parametros];
    }

    /**
     * Decodifica o JSON que a consulta devolve em `totais`/`itens`. `null`
     * (nenhuma linha) vira lista vazia; JSON malformado não pode virar lista
     * vazia calada (B-10): registra no log e falha com erro de domínio.
     *
     * @return array<mixed>
     */
    public static function jsonDoBanco(mixed $valor, string $campo): array
    {
        if ($valor === null || $valor === '') {
            return [];
        }

        try {
            $decodificado = json_decode((string) $valor, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $excecao) {
            Log::error('JSON inválido na listagem de contatos.', [
                'campo' => $campo,
                'erro' => $excecao->getMessage(),
            ]);

            throw new DomainException("Os dados de contatos estão corrompidos ({$campo}).", 0, $excecao);
        }

        return is_array($decodificado) ? $decodificado : [];
    }
}
