<?php

namespace App\Actions;

use App\Models\Comarca;
use App\Models\Local;
use Illuminate\Support\Facades\DB;

/**
 * Painel da comarca — fatia 2, passo 4 da #75.
 *
 * Resolve a chave para comarca (MUN0001…) ou para a estrutura central
 * (MUN0000, que é local e não comarca) e devolve o que o painel mostra. Chave
 * desconhecida ou arquivada devolve null: a rota responde 404.
 *
 * Os fóruns vêm na ordem do catálogo, cada um com as unidades de primeiro nível
 * e o contato da subárvore ativa — a mesma régua da lista da capa.
 */
final class ObterComarca
{
    /**
     * Árvore ativa de nós da comarca, com o local de cada um. A raiz é sempre
     * de primeiro nível; filho de nó arquivado não entra.
     */
    private const CTE_ARVORE = <<<'SQL'
        WITH RECURSIVE arvore AS (
            SELECT n.id, n.local_id
              FROM nos n
              JOIN locais l ON l.id = n.local_id
             WHERE l.comarca_id = ? AND l.arquivado_em IS NULL AND n.arquivado_em IS NULL AND n.pai_id IS NULL
            UNION ALL
            SELECT f.id, f.local_id
              FROM nos f
              JOIN arvore a ON f.pai_id = a.id
             WHERE f.arquivado_em IS NULL
        )
        SQL;

    public function __construct(
        private readonly ListarNosDoLocal $nosDoLocal,
        private readonly ObterLocal $obterLocal,
    ) {
    }

    /**
     * @return array{
     *     chave: string,
     *     nome: string,
     *     sede: bool,
     *     codigo_ibge: string|null,
     *     foruns: list<array{chave: string, nome: string, endereco: string|null, email: string|null, unidades: int, contatos: int}>,
     *     unidades: list<array{chave: string, nome: string, contatos: int}>,
     *     contatos_sem_no: int,
     *     numeros: array{foruns: int, unidades: int, contatos: int},
     *     ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>, grupo: array{chave: string, nome: string, endereco: string|null, unidades: int, contatos: int}|null}>
     * }|null
     */
    public function executar(string $chave): ?array
    {
        $chave = strtoupper(trim($chave));

        $sede = Local::query()
            ->where('tipo', 'SEDE')
            ->where('chave', $chave)
            ->whereNull('arquivado_em')
            ->first();

        if ($sede !== null) {
            return $this->daSede($sede);
        }

        $comarca = Comarca::query()
            ->where('chave', $chave)
            ->whereNull('arquivado_em')
            ->first();

        return $comarca === null ? null : $this->daComarca($comarca);
    }

    /**
     * @return array{chave: string, nome: string, sede: bool, codigo_ibge: string|null, foruns: list<array{chave: string, nome: string, endereco: string|null, email: string|null, unidades: int, contatos: int}>, unidades: list<array{chave: string, nome: string, contatos: int}>, contatos_sem_no: int, numeros: array{foruns: int, unidades: int, contatos: int}, ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>, grupo: array{chave: string, nome: string, endereco: string|null, unidades: int, contatos: int}|null}>}
     */
    private function daComarca(Comarca $comarca): array
    {
        $sql = self::CTE_ARVORE."\n".<<<'SQL'
            SELECT l.chave, l.nome, l.endereco, l.email,
                   (SELECT count(*) FROM nos n
                     WHERE n.local_id = l.id AND n.arquivado_em IS NULL AND n.pai_id IS NULL) AS unidades,
                   (SELECT count(*) FROM contatos ct
                     WHERE ct.local_id = l.id
                       AND (ct.no_id IS NULL OR ct.no_id IN (SELECT a.id FROM arvore a WHERE a.local_id = l.id))) AS contatos
              FROM locais l
             WHERE l.comarca_id = ? AND l.tipo = 'FORUM' AND l.arquivado_em IS NULL
             ORDER BY l.ordem_num NULLS LAST, l.ordem_idx, l.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql, [$comarca->id, $comarca->id]);

        $foruns = [];
        $unidades = 0;
        $contatos = 0;

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $forum = [
                'chave' => (string) $campos['chave'],
                'nome' => (string) $campos['nome'],
                'endereco' => $campos['endereco'] === null ? null : (string) $campos['endereco'],
                'email' => $campos['email'] === null ? null : (string) $campos['email'],
                'unidades' => (int) $campos['unidades'],
                'contatos' => (int) $campos['contatos'],
            ];

            $foruns[] = $forum;
            $unidades += $forum['unidades'];
            $contatos += $forum['contatos'];
        }

        // A folha A4 da comarca (21/12/2026) empilha a ficha de cada fórum,
        // na ordem do catálogo: os mesmos blocos da ficha do local, com o
        // fórum abrindo um grupo (nome, endereço e os números do cartão) no
        // primeiro bloco. O título do bloco não leva o nome do fórum: os
        // nomes são longos e estourariam a coluna de 78 mm.
        $ficha = [];

        foreach ($foruns as $forum) {
            $detalhe = $this->obterLocal->executar($forum['chave']);
            $blocos = $detalhe === null ? [] : $detalhe['ficha'];

            if ($blocos === []) {
                $blocos = [['titulo' => 'Contatos do fórum', 'raiz' => null, 'contatos' => []]];
            }

            foreach ($blocos as $indice => $bloco) {
                $ficha[] = [
                    'titulo' => $bloco['titulo'],
                    'raiz' => $bloco['raiz'],
                    'contatos' => $bloco['contatos'],
                    'grupo' => $indice === 0 ? [
                        'chave' => $forum['chave'],
                        'nome' => $forum['nome'],
                        'endereco' => $forum['endereco'],
                        'unidades' => $forum['unidades'],
                        'contatos' => $forum['contatos'],
                    ] : null,
                ];
            }
        }

        return [
            'chave' => $comarca->chave,
            'nome' => $comarca->nome,
            'sede' => false,
            'codigo_ibge' => $comarca->codigo_ibge,
            'foruns' => $foruns,
            'unidades' => [],
            'contatos_sem_no' => 0,
            'numeros' => [
                'foruns' => count($foruns),
                'unidades' => $unidades,
                'contatos' => $contatos,
            ],
            'ficha' => $ficha,
        ];
    }

    /**
     * A sede não tem fóruns: o que o painel lista são as unidades dela. O
     * detalhamento desce a subárvore, então o número de contatos é o mesmo da
     * página do local — `contatos_sem_no` (os que moram no próprio local) mais
     * os das unidades.
     *
     * @return array{chave: string, nome: string, sede: bool, codigo_ibge: string|null, foruns: list<array{chave: string, nome: string, endereco: string|null, email: string|null, unidades: int, contatos: int}>, unidades: list<array{chave: string, nome: string, contatos: int}>, contatos_sem_no: int, numeros: array{foruns: int, unidades: int, contatos: int}, ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>, grupo: array{chave: string, nome: string, endereco: string|null, unidades: int, contatos: int}|null}>}
     */
    private function daSede(Local $sede): array
    {
        $detalhe = $this->nosDoLocal->executar($sede->chave);

        $unidades = [];
        $contatos = $detalhe['contatos_sem_no'];

        foreach ($detalhe['nos'] as $no) {
            $unidades[] = [
                'chave' => $no['chave'],
                'nome' => $no['nome'],
                'contatos' => $no['contatos'],
            ];

            $contatos += $no['contatos'];
        }

        return [
            'chave' => $sede->chave,
            'nome' => $sede->nome,
            'sede' => true,
            'codigo_ibge' => null,
            'foruns' => [],
            'unidades' => $unidades,
            'contatos_sem_no' => $detalhe['contatos_sem_no'],
            'numeros' => [
                'foruns' => 0,
                'unidades' => count($unidades),
                'contatos' => $contatos,
            ],
            'ficha' => [],
        ];
    }
}
