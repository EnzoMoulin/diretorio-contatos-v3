@props(['comarcas', 'legenda' => [], 'foco' => null, 'rotulo', 'descricao'])

{{-- Superfície do mapa (fatia 2). Vive num componente porque a capa e a comarca
     desenham a mesma malha: muda o rótulo, o texto alternativo e, quando há
     comarca aberta, o código IBGE que o JS enquadra e destaca. --}}
<div id="mapa" class="mapa" role="img"
     aria-label="{{ $rotulo }}"
     aria-describedby="mapa-descricao"></div>

<p id="mapa-descricao" class="sr-only">{{ $descricao }}</p>

<div id="inset" class="inset" data-mapa="inset" hidden role="img"
     aria-label="Grande Vitória — recorte do mapa">
    <span class="inset-titulo" aria-hidden="true">Grande Vitória</span>
    <div id="inset-mapa" aria-hidden="true"></div>
</div>

{{-- Legenda: base direita, oposta ao recorte e com o mesmo pé. O título é a
     pergunta que os discos respondem ("contatos por comarca"), como no
     protótipo; a hachura entra como o caso em que não há comarca. As amostras
     usam a mesma fórmula do JS (`ajustarLegenda`) e as contagens vêm do banco,
     não de constante. A nota vem do JS (window.__malha), não de texto escrito
     à mão. --}}
<div class="legenda" data-mapa="legenda" role="group" aria-labelledby="legenda-titulo">
    <span class="legenda-rotulo" id="legenda-titulo">Contatos por comarca</span>
    <div class="legenda-itens">
        @foreach ($legenda as $contatos)
            <div class="legenda-item">
                <i data-legenda-disco="{{ $contatos }}" aria-hidden="true"></i>
                <span>{{ $contatos }}</span>
            </div>
        @endforeach
        <div class="legenda-item">
            <i class="legenda-hachura" aria-hidden="true"></i>
            <span>sem comarca</span>
        </div>
    </div>
    <p class="legenda-nota" data-legenda-nota hidden></p>
</div>

<p class="mapa-credito">Fonte: IBGE — malha municipal, UF 32</p>

{{-- Malha do mapa (fatia 2): as comarcas com polígono vêm do banco e vão no
     render — o módulo cruza os `codarea` da malha com elas, conta os que não
     casam, desenha os discos de densidade e enquadra o `foco` quando há
     comarca aberta. O GeoJSON chega pelo Vite, de resources/malha/. --}}
@push('scripts')
    <script type="application/json" id="malha-dados">@json(['comarcas' => $comarcas, 'foco' => $foco, 'rotaComarca' => url('/comarca')])</script>
    @vite('resources/js/mapa.js')
@endpush
