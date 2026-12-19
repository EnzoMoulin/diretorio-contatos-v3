<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;

/**
 * Índice reverso de ramais (issue #7, fila de 15/11/2026; folha A4 desde 18/12/2026).
 *
 * A pergunta do balcão é "quem é o ramal 1234?" e o produto só respondia por
 * lugar. Esta ação lê os contatos de tipo `Ramal` e devolve, para cada um, o
 * contexto em que ele aparece na árvore: comarca (ou Sede), unidade e setor.
 *
 * A ordem é numérica quando há número (`so_digitos(valor)` ordena pelo número,
 * não pela string); os mascarados (`XXXX`) vão para o fim, na ordem do catálogo
 * (`locais.ordem_num`/`nos.ordem_num`), e a folha avisa que a base é de
 * demonstração. A busca por prefixo saiu com a tela (18/12/2026): o papel
 * sempre mostrou o índice inteiro.
 */
final class ListarRamais
{
    /**
     * @return array{
     *     itens: list<array{chave: string, valor: string, comarca: string, local: string, local_tipo: string, unidade: string, setor: string|null, digitos: string}>,
     *     total_geral: int,
     *     mascarados: int
     * }
     */
    public function executar(): array
    {
        $sql = <<<'SQL'
            SELECT ct.chave,
                   ct.valor,
                   COALESCE(cm.nome, 'Sede') AS comarca,
                   l.nome AS local,
                   l.tipo AS local_tipo,
                   COALESCE(pai.nome, n.nome, l.nome) AS unidade,
                   CASE WHEN pai.id IS NOT NULL THEN n.nome END AS setor,
                   so_digitos(ct.valor) AS digitos
              FROM contatos ct
              JOIN locais l ON l.id = ct.local_id
              LEFT JOIN comarcas cm ON cm.id = l.comarca_id
              LEFT JOIN nos n ON n.id = ct.no_id
              LEFT JOIN nos pai ON pai.id = n.pai_id
             WHERE ct.tipo = 'Ramal'
             ORDER BY CASE WHEN so_digitos(ct.valor) = '' THEN 1 ELSE 0 END,
                      so_digitos(ct.valor),
                      l.ordem_num NULLS LAST,
                      l.ordem_idx,
                      n.ordem_num NULLS LAST,
                      n.ordem_idx,
                      ct.ordem_num NULLS LAST,
                      ct.ordem_idx,
                      ct.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql);

        $itens = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $itens[] = [
                'chave' => (string) $campos['chave'],
                'valor' => (string) $campos['valor'],
                'comarca' => (string) $campos['comarca'],
                'local' => (string) $campos['local'],
                'local_tipo' => (string) $campos['local_tipo'],
                'unidade' => (string) $campos['unidade'],
                'setor' => $campos['setor'] === null ? null : (string) $campos['setor'],
                'digitos' => (string) $campos['digitos'],
            ];
        }

        return [
            'itens' => $itens,
            'total_geral' => (int) DB::scalar("SELECT count(*) FROM contatos WHERE tipo = 'Ramal'"),
            'mascarados' => (int) DB::scalar("SELECT count(*) FROM contatos WHERE tipo = 'Ramal' AND so_digitos(valor) = ''"),
        ];
    }
}
