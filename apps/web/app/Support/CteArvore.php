<?php

namespace App\Support;

/**
 * CTE recursiva `arvore`: desce a hierarquia de `nos` a partir de uma âncora
 * (raízes de um local, um nó, uma comarca) e devolve uma linha por nó
 * descendente. A mesma forma estava copiada em cinco Actions (B-09); aqui ela
 * é uma só, com o fragmento de âncora e as colunas de cada consulta explícitos.
 *
 * A âncora e as listas de colunas são literais de código — nunca entrada de
 * usuário; os valores vão sempre por `?` no SQL que envolve o retorno.
 */
final class CteArvore
{
    /**
     * @param  string  $colunasAncora  expressão do SELECT âncora, com o alias `n`
     * @param  string  $colunasFilho  a mesma expressão no braço recursivo, com `f` e `a`
     * @param  string  $ancora  cláusula depois de `nos n` (WHERE, ou JOIN ... WHERE)
     */
    public static function sql(string $colunasAncora, string $colunasFilho, string $ancora): string
    {
        return <<<SQL
            WITH RECURSIVE arvore AS (
                SELECT {$colunasAncora}
                FROM nos n
                {$ancora}
                UNION ALL
                SELECT {$colunasFilho}
                FROM nos f
                JOIN arvore a ON f.pai_id = a.id
            )
            SQL;
    }
}
