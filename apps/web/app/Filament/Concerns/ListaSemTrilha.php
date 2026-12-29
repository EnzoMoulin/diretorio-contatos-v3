<?php

namespace App\Filament\Concerns;

/**
 * Listagem do painel sem a trilha "Recurso › Listar" acima do título: o item
 * da sidebar já nomeia a tela e "Listar" é só o rótulo da página atual, então
 * a trilha gastava 28 px de altura sem levar a outro lugar. O resumo da base
 * (contagem · descrição) sai de `legendaDaTabela()` e abre a faixa da busca,
 * como legenda da tabela (29/12/2026) — fora do cabeçalho da página, que
 * continuaria mostrando um subtítulo de 18 px.
 */
trait ListaSemTrilha
{
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /** Resumo da listagem, exibido como legenda na faixa da busca da tabela. */
    abstract public function legendaDaTabela(): string;
}
