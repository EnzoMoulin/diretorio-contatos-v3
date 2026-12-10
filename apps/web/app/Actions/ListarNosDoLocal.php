<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Local;
use Illuminate\Support\Facades\DB;

/**
 * Nós de primeiro nível de um local (passo 2 da retomada da #43).
 *
 * O v2 respondia `GET /api/unidades?forum_id=` com ids numéricos e uma unidade
 * virtual; a v3 responde a mesma pergunta pela chave lógica do local
 * (`FOR####`, `MUN0000`), e é esta lista que o comparador de contrato usa para
 * medir `unidades`.
 *
 * Decisões que valem registro:
 *
 *   - **`contatos` do nó é a subárvore dele**, não só o próprio nó: no v2 o
 *     contato do cartório pertencia ao setor, e a unidade publicava o total dos
 *     setores — o balcão conta o mesmo número. Medido no seed: **244 nós de
 *     primeiro nível** nos 73 locais (Sede: 21), e nenhum deles com zero
 *     contatos, então o `HAVING COUNT(ct.id)>0` do v2 não descarta ninguém e as
 *     duas listas batem nome a nome nos seis fóruns do fixture.
 *   - **"Atendimento geral" não vira nó.** O v2 chamava de unidade virtual o
 *     bloco de contatos que o catálogo do PJES imprime sem título, direto sob o
 *     cabeçalho do fórum; na v3 esses contatos têm `no_id` nulo. Eles saem em
 *     `contatos_sem_no` (572 no seed, de 1 a 25 por local) — o comparador
 *     remonta a linha virtual com o número medido, sem inventar contagem.
 *   - **Arquivamento é por subárvore.** Raiz arquivada sai da lista; filho
 *     arquivado deixa de contar o contato no pai. O seed não tem nenhum nó
 *     arquivado, então só a base sintética do teste prova a regra.
 *   - **A Sede é local, não comarca.** `MUN0000` responde por esta rota com
 *     `comarca` nulo, como na `/api/v1/locais`.
 *   - **A ordem é a do catálogo**: `ordem_num` com nulos no fim, `ordem_idx` e
 *     a chave como desempate — a mesma dupla que o `ListarLocais` usa.
 */
final class ListarNosDoLocal
{
    /**
     * `null` quando a chave não é de um local ativo — o controller devolve 404.
     *
     * @return array{
     *     local: array{chave: string, tipo: string, nome: string, comarca: array{chave: string, nome: string}|null},
     *     contatos_sem_no: int,
     *     total: int,
     *     nos: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>
     * }|null
     */
    public function executar(string $chave): ?array
    {
        $local = Local::query()
            ->with('comarca:id,chave,nome')
            ->where('chave', $chave)
            ->whereNull('arquivado_em')
            ->first();

        if ($local === null) {
            return null;
        }

        // A raiz é o nó de primeiro nível; a recursão desce a subárvore ativa
        // para contar os contatos dela. Profundidade hoje é 1 (nó → filho),
        // mas a consulta não depende disso.
        $sql = <<<'SQL'
            WITH RECURSIVE arvore AS (
                SELECT n.id AS raiz_id, n.id
                FROM nos n
                WHERE n.local_id = ? AND n.pai_id IS NULL AND n.arquivado_em IS NULL
                UNION ALL
                SELECT a.raiz_id, f.id
                FROM nos f
                JOIN arvore a ON f.pai_id = a.id
                WHERE f.arquivado_em IS NULL
            )
            SELECT n.chave, n.tipo, n.nome,
                   (SELECT count(*) FROM nos f
                     WHERE f.pai_id = n.id AND f.arquivado_em IS NULL) AS nos,
                   (SELECT count(*) FROM contatos c
                     WHERE c.no_id IN (SELECT a.id FROM arvore a WHERE a.raiz_id = n.id)) AS contatos
            FROM nos n
            WHERE n.id IN (SELECT raiz_id FROM arvore)
            ORDER BY n.ordem_num NULLS LAST, n.ordem_idx, n.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql, [$local->id]);

        $nos = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $nos[] = [
                'chave' => (string) $campos['chave'],
                'tipo' => (string) $campos['tipo'],
                'nome' => (string) $campos['nome'],
                'nos' => (int) $campos['nos'],
                'contatos' => (int) $campos['contatos'],
            ];
        }

        return [
            'local' => [
                'chave' => $local->chave,
                'tipo' => $local->tipo,
                'nome' => $local->nome,
                'comarca' => $local->comarca === null ? null : [
                    'chave' => $local->comarca->chave,
                    'nome' => $local->comarca->nome,
                ],
            ],
            'contatos_sem_no' => Contato::query()
                ->where('local_id', $local->id)
                ->whereNull('no_id')
                ->count(),
            'total' => count($nos),
            'nos' => $nos,
        ];
    }
}
