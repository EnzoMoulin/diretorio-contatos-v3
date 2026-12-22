@props(['para', 'rotulo', 'href' => null])

{{-- "x" de limpar campo. Com filtro aplicado na URL, é um link para a rota
     limpa (funciona sem JavaScript e zera o filtro); sem filtro, é um botão
     que só apaga o rascunho e devolve o foco — `limpar.js` mostra/esconde. --}}
@if ($href)
    <a class="campo-limpar" href="{{ $href }}" data-limpar-para="{{ $para }}" aria-label="{{ $rotulo }}" title="{{ $rotulo }}"><x-icone nome="fechar" /></a>
@else
    <button type="button" class="campo-limpar" data-limpar-para="{{ $para }}" aria-label="{{ $rotulo }}" title="{{ $rotulo }}" hidden><x-icone nome="fechar" /></button>
@endif
