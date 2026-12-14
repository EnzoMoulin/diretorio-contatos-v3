@props(['alvo' => 'painel-mapa'])

{{-- Fecha todo painel com rolagem própria (e a página de favoritos). O
     `href` é o alvo real — sem JavaScript o salto é o do navegador; o
     `voltar-topo.js` troca por rolagem suave e esconde o botão quando o
     conteúdo cabe inteiro, para não prometer um topo que já está à vista. --}}
<a class="voltar-topo" href="#{{ $alvo }}" data-voltar-topo>
    <span class="voltar-topo-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
    Voltar ao topo
</a>
