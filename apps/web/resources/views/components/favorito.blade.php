@props(['chave', 'nome'])

{{-- Estrela de favorito do nó (fórum, unidade ou setor). O estado mora no
     navegador, na chave `ramal:favoritos`; o botão nasce desligado e o módulo
     `favoritos.js` sincroniza no load. O nome vai num data-attribute para o
     rótulo acompanhar o estado sem recarregar a página. --}}
<button type="button" class="favorito-botao" data-favorito="{{ $chave }}"
        data-favorito-nome="{{ $nome }}"
        aria-pressed="false"
        aria-label="Guardar {{ $nome }} nos favoritos"
        title="Guardar nos favoritos">
    <span class="favorito-icone" aria-hidden="true"><x-icone nome="favoritos" /></span>
</button>
