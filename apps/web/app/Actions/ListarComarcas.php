<?php

namespace App\Actions;

use App\Support\CteArvore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Lista da capa — fatia 2, passo 4 da #75.
 *
 * Devolve as comarcas na ordem do catálogo (a mesma do seed do v2: ordem_num,
 * ordem_idx, nome), a estrutura central à parte e os totais do rodapé. Cada
 * linha já vem com os três números que a tela mostra: fóruns, unidades e
 * contatos.
 *
 * "Unidade" aqui é o nó de primeiro nível do local — a mesma medida que a
 * página do local usa. Contato é o do local mais o da subárvore inteira.
 *
 * O agrupamento é só rótulo, nunca reordenação: o bloco contíguo de comarcas da
 * Grande Vitória ganha o nome da região e o resto é "Interior". Se uma comarca
 * da RMGV aparecer fora do bloco, ela abre uma seção própria em vez de
 * desaparecer.
 */
final class ListarComarcas
{
    /**
     * Municípios da Grande Vitória, pelos códigos do IBGE. É geografia do
     * estado — a mesma lista que o inset do mapa usa em recursos/js/mapa.js —,
     * não dado do banco.
     */
    public const GRANDE_VITORIA = [
        '3201308', // Cariacica
        '3202207', // Fundão
        '3202405', // Guarapari
        '3205002', // Serra
        '3205101', // Viana
        '3205200', // Vila Velha
        '3205309', // Vitória
    ];

    /**
     * Chave e tempo do cache do menu (B-03). O retorno é o mesmo em toda tela
     * enquanto os dados não mudam; a escrita nos modelos que o alimentam limpa
     * a chave pelo `AppServiceProvider`, e o TTL cobre alteração feita fora do
     * Eloquent (seed/SQL direto em `locais_geo`).
     */
    public const CACHE_KEY = 'listar-comarcas:v1';

    public const CACHE_SEGUNDOS = 300;

    /**
     * @return array{
     *     sede: list<array{chave: string, nome: string, unidades: int, contatos: int, geo: array{lat: float, lon: float, precisao: string}|null}>,
     *     grupos: list<array{rotulo: string, comarcas: list<array{chave: string, nome: string, codigo_ibge: string, foruns: int, unidades: int, contatos: int}>}>,
     *     mapa: list<array{chave: string, nome: string, ibge: string, contatos: int}>,
     *     pinos: list<array{chave: string, nome: string, tipo: string, comarca: string|null, comarca_nome: string, lat: float, lon: float, aprox: bool}>,
     *     legenda: list<int>,
     *     totais: array{comarcas: int, contatos: int}
     * }
     */
    public function executar(): array
    {
        /** @var array{sede: list<array{chave: string, nome: string, unidades: int, contatos: int, geo: array{lat: float, lon: float, precisao: string}|null}>, grupos: list<array{rotulo: string, comarcas: list<array{chave: string, nome: string, codigo_ibge: string, foruns: int, unidades: int, contatos: int}>}>, mapa: list<array{chave: string, nome: string, ibge: string, contatos: int}>, pinos: list<array{chave: string, nome: string, tipo: string, comarca: string|null, comarca_nome: string, lat: float, lon: float, aprox: bool}>, legenda: list<int>, totais: array{comarcas: int, contatos: int}} $listagem */
        $listagem = Cache::remember(
            self::CACHE_KEY,
            self::CACHE_SEGUNDOS,
            fn (): array => $this->montar(),
        );

        return $listagem;
    }

    /** Limpa o cache do menu — chamado pelas escritas nos modelos que o alimentam. */
    public static function esquecerCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{
     *     sede: list<array{chave: string, nome: string, unidades: int, contatos: int, geo: array{lat: float, lon: float, precisao: string}|null}>,
     *     grupos: list<array{rotulo: string, comarcas: list<array{chave: string, nome: string, codigo_ibge: string, foruns: int, unidades: int, contatos: int}>}>,
     *     mapa: list<array{chave: string, nome: string, ibge: string, contatos: int}>,
     *     pinos: list<array{chave: string, nome: string, tipo: string, comarca: string|null, comarca_nome: string, lat: float, lon: float, aprox: bool}>,
     *     legenda: list<int>,
     *     totais: array{comarcas: int, contatos: int}
     * }
     */
    private function montar(): array
    {
        $comarcas = $this->comarcas();
        $mapa = $this->mapa($comarcas);

        $grupos = [];

        foreach ($comarcas as $comarca) {
            $rotulo = in_array($comarca['codigo_ibge'], self::GRANDE_VITORIA, true)
                ? 'Grande Vitória'
                : 'Interior';

            $ultimo = count($grupos) - 1;

            if ($ultimo < 0 || $grupos[$ultimo]['rotulo'] !== $rotulo) {
                $grupos[] = ['rotulo' => $rotulo, 'comarcas' => []];
                $ultimo++;
            }

            $grupos[$ultimo]['comarcas'][] = $comarca;
        }

        return [
            'sede' => $this->estruturaCentral(),
            'grupos' => $grupos,
            'mapa' => $mapa,
            // Marcadores de fórum do mapa (item 1 da #97). Vêm da mesma
            // consulta da página: a coordenada é a de `locais_geo`, e o que
            // não tem coordenada simplesmente não vira pino.
            'pinos' => $this->pinos(),
            // As três amostras da legenda saem dos dados, não de constante: a
            // legenda promete que o disco pequeno é o mínimo desta base. Base
            // sem contato nenhum não desenha disco — e não ganha amostra.
            'legenda' => $this->amostrasDaLegenda($mapa),
            'totais' => [
                'comarcas' => count($comarcas),
                // Só os contatos das comarcas: a Sede é órgão próprio, fica
                // fora do resumo e tem a própria entrada. Antes o número era
                // `Contato::count()` (a base inteira) e lia como se fosse da
                // lista de comarcas — 1.807 em vez dos contatos das comarcas.
                'contatos' => array_sum(array_column($comarcas, 'contatos')),
            ],
        ];
    }

    /**
     * @return list<array{chave: string, nome: string, codigo_ibge: string, foruns: int, unidades: int, contatos: int}>
     */
    private function comarcas(): array
    {
        $sql = CteArvore::sql(
            'n.id, n.local_id',
            'f.id, f.local_id',
            'JOIN locais l ON l.id = n.local_id WHERE n.pai_id IS NULL',
        )."\n".<<<'SQL'
            , unidades_por_local AS (
                SELECT n.local_id, count(*) AS unidades
                  FROM nos n
                 WHERE n.pai_id IS NULL
                 GROUP BY n.local_id
            )
            , contatos_por_local AS (
                -- Uma passada por contato, não uma subconsulta por local: o
                -- `IN (SELECT a.id FROM arvore ...)` correlacionado varria a
                -- árvore inteira (8.560 nós no 10×) uma vez por local. Aqui o
                -- array de ids da árvore de cada local sai uma vez da `arvore` e
                -- o `ANY` fica O(1) por contato.
                SELECT ct.local_id,
                       count(*) FILTER (WHERE ct.no_id IS NULL OR ct.no_id = ANY(ids.ids)) AS contatos
                  FROM contatos ct
                  LEFT JOIN (SELECT local_id, array_agg(id) AS ids
                               FROM arvore GROUP BY local_id) ids
                         ON ids.local_id = ct.local_id
                 GROUP BY ct.local_id
            )
            , por_local AS (
                SELECT l.id AS local_id, l.comarca_id, l.tipo,
                       coalesce(u.unidades, 0) AS unidades,
                       coalesce(ct.contatos, 0) AS contatos
                  FROM locais l
                  LEFT JOIN unidades_por_local u ON u.local_id = l.id
                  LEFT JOIN contatos_por_local ct ON ct.local_id = l.id
            )
            -- Uma coordenada por comarca: a do fórum de menor ordem. A Sede não
            -- entra (não tem comarca) e comarca sem coordenada fica com NULL —
            -- a tela sabe viver sem ela (ideia 01, #5).
            , geo_comarca AS (
                SELECT DISTINCT ON (l.comarca_id) l.comarca_id, g.lat, g.lon, g.precisao
                  FROM locais l
                  JOIN locais_geo g ON g.local_id = l.id
                 WHERE l.comarca_id IS NOT NULL
                 ORDER BY l.comarca_id, l.ordem_num NULLS LAST, l.ordem_idx, l.chave
            )
            SELECT c.chave, c.nome, c.codigo_ibge,
                   coalesce(sum(CASE WHEN pl.tipo = 'FORUM' THEN 1 ELSE 0 END), 0) AS foruns,
                   coalesce(sum(pl.unidades), 0) AS unidades,
                   coalesce(sum(pl.contatos), 0) AS contatos,
                   gc.lat, gc.lon, gc.precisao
              FROM comarcas c
              LEFT JOIN por_local pl ON pl.comarca_id = c.id
              LEFT JOIN geo_comarca gc ON gc.comarca_id = c.id
             GROUP BY c.id, c.chave, c.nome, c.codigo_ibge, c.ordem_num, c.ordem_idx, gc.lat, gc.lon, gc.precisao
             ORDER BY c.ordem_num, c.ordem_idx, c.nome
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql);

        $comarcas = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $comarcas[] = [
                'chave' => (string) $campos['chave'],
                'nome' => (string) $campos['nome'],
                'codigo_ibge' => (string) $campos['codigo_ibge'],
                'foruns' => (int) $campos['foruns'],
                'unidades' => (int) $campos['unidades'],
                'contatos' => (int) $campos['contatos'],
                'geo' => $campos['lat'] === null ? null : [
                    'lat' => (float) $campos['lat'],
                    'lon' => (float) $campos['lon'],
                    'precisao' => (string) $campos['precisao'],
                ],
            ];
        }

        return $comarcas;
    }

    /**
     * O que o mapa desenha: uma linha por comarca com polígono. A contagem é a
     * mesma da lista — o disco é a magnitude que o painel afirma, e duas
     * contagens diferentes na mesma tela seriam duas verdades. A Sede e a
     * comarca sem código IBGE (base sintética de um clone sem o seed do v2)
     * ficam fora: sem polígono não há onde pôr o disco.
     *
     * @param list<array{chave: string, nome: string, codigo_ibge: string, contatos: int}> $comarcas
     * @return list<array{chave: string, nome: string, ibge: string, contatos: int}>
     */
    private function mapa(array $comarcas): array
    {
        $mapa = [];

        foreach ($comarcas as $comarca) {
            if ($comarca['codigo_ibge'] === '') {
                continue;
            }

            $mapa[] = [
                'chave' => $comarca['chave'],
                'nome' => $comarca['nome'],
                'ibge' => $comarca['codigo_ibge'],
                'contatos' => $comarca['contatos'],
            ];
        }

        return $mapa;
    }

    /**
     * Marcadores do mapa: os fóruns e a Sede que têm coordenada em
     * `locais_geo`.
     *
     * `locais_geo` cobre 70 dos 73 locais no seed de demonstração, e a Sede só
     * entra quando o endereço real foi geocodificado — o seed mascarado traz
     * `Av. Exemplo, 1000` e ela cai nas pendências. O `tipo` viaja no pino
     * porque o desenho é outro: a Sede ganha marcador próprio, e o mapa a
     * diferencia dos losangos de fórum. `aprox` marca a posição que não é de
     * endereço: `precisao` `endereco` é a rua, e `municipio`/`cep` é o centro
     * do município — o pino vazado e a dica "posição aproximada" existem para
     * não afirmar exatidão que o dado não tem.
     *
     * A comarca vem por chave porque é ela que o mapa acesa no hover; o nome
     * entra junto para a dica não fazer segunda consulta no navegador. A Sede
     * não tem comarca e vem por último: o marcador dela é desenhado por cima.
     *
     * @return list<array{chave: string, nome: string, tipo: string, comarca: string|null, comarca_nome: string, lat: float, lon: float, aprox: bool}>
     */
    private function pinos(): array
    {
        // SEDE entra desde a #104: a coordenada é a mesma tabela, e quem decide
        // o desenho é o `tipo`, não a ausência do pino. `FORUM` primeiro e a
        // Sede no fim: dentro da pane, a ordem de criação é a de empilhamento.
        $sql = <<<'SQL'
            SELECT l.chave, l.nome, l.tipo, c.chave AS comarca_chave, c.nome AS comarca_nome,
                   g.lat, g.lon, g.precisao
              FROM locais l
              JOIN locais_geo g ON g.local_id = l.id
              LEFT JOIN comarcas c ON c.id = l.comarca_id
             WHERE l.tipo IN ('FORUM', 'SEDE')
             ORDER BY (l.tipo = 'SEDE'), l.ordem_num NULLS LAST, l.ordem_idx, l.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql);

        $pinos = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $pinos[] = [
                'chave' => (string) $campos['chave'],
                'nome' => (string) $campos['nome'],
                'tipo' => (string) $campos['tipo'],
                'comarca' => $campos['comarca_chave'] === null ? null : (string) $campos['comarca_chave'],
                'comarca_nome' => $campos['comarca_nome'] === null ? '' : (string) $campos['comarca_nome'],
                'lat' => (float) $campos['lat'],
                'lon' => (float) $campos['lon'],
                'aprox' => (string) $campos['precisao'] !== 'endereco',
            ];
        }

        return $pinos;
    }

    /**
     * Mínimo, mediana e máximo de contatos — os três tamanhos da legenda.
     * Valores repetidos não viram três amostras iguais: a legenda mostra o que
     * existe.
     *
     * @param list<array{contatos: int}> $mapa
     * @return list<int>
     */
    private function amostrasDaLegenda(array $mapa): array
    {
        if ($mapa === []) {
            return [];
        }

        $contagens = array_map('intval', array_column($mapa, 'contatos'));
        sort($contagens);

        $maximo = $contagens[count($contagens) - 1];

        if ($maximo === 0) {
            return [];
        }

        $amostras = array_values(array_unique([
            $contagens[0],
            $contagens[intdiv(count($contagens), 2)],
            $maximo,
        ]));

        return $amostras;
    }

    /**
     * A estrutura central é um local, não uma comarca: não tem polígono no
     * mapa e nunca aparece como seção. Hoje é uma linha só; a consulta não
     * supõe isso.
     *
     * @return list<array{chave: string, nome: string, unidades: int, contatos: int, geo: array{lat: float, lon: float, precisao: string}|null}>
     */
    private function estruturaCentral(): array
    {
        $sql = CteArvore::sql(
            'n.id, n.local_id',
            'f.id, f.local_id',
            'JOIN locais l ON l.id = n.local_id WHERE n.pai_id IS NULL',
        )."\n".<<<'SQL'
            SELECT l.chave, l.nome,
                   (SELECT count(*) FROM nos n
                     WHERE n.local_id = l.id AND n.pai_id IS NULL) AS unidades,
                   (SELECT count(*) FROM contatos ct
                     WHERE ct.local_id = l.id
                       AND (ct.no_id IS NULL OR ct.no_id IN (SELECT a.id FROM arvore a WHERE a.local_id = l.id))) AS contatos,
                   g.lat, g.lon, g.precisao
              FROM locais l
              LEFT JOIN locais_geo g ON g.local_id = l.id
             WHERE l.tipo = 'SEDE'
             ORDER BY l.ordem_num NULLS LAST, l.ordem_idx, l.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql);

        $sede = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $sede[] = [
                'chave' => (string) $campos['chave'],
                'nome' => (string) $campos['nome'],
                'unidades' => (int) $campos['unidades'],
                'contatos' => (int) $campos['contatos'],
                'geo' => $campos['lat'] === null ? null : [
                    'lat' => (float) $campos['lat'],
                    'lon' => (float) $campos['lon'],
                    'precisao' => (string) $campos['precisao'],
                ],
            ];
        }

        return $sede;
    }
}
