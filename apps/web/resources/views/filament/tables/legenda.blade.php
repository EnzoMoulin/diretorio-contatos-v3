{{--
    Legenda da listagem na faixa da busca (29/12/2026): o texto de
    legendaDaTabela() da página — "69 comarcas · divisão territorial do estado"
    nas listas, o progresso da base em Conferência, Histórico e Pedidos —
    abre a toolbar da tabela no lugar do subtítulo grande sob o título.
--}}
@php
    $pagina = \Livewire\Livewire::current();
    $legenda = method_exists($pagina, 'legendaDaTabela')
        ? $pagina->legendaDaTabela()
        : null;
@endphp

@if (filled($legenda))
    <p class="ramal-legenda-tabela">{{ $legenda }}</p>
@endif
