@props(['comarcas', 'foco' => null, 'rotulo', 'descricao'])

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

{{-- Legenda: base direita, oposta ao recorte e com o mesmo pé. O conteúdo
     descreve o que o mapa desenha hoje; discos de densidade e a hachura dos 9
     sem comarca entram com os itens deles, no passo 5 — legenda e mapa dizendo
     coisas diferentes é pior do que legenda nenhuma. A nota vem do JS
     (window.__malha), não de constante escrita à mão. --}}
<div class="legenda" data-mapa="legenda" role="group" aria-labelledby="legenda-titulo">
    <span class="legenda-rotulo" id="legenda-titulo">Malha municipal</span>
    <div class="legenda-itens">
        <div class="legenda-item">
            {{-- Amostra com forma de município, não quadradinho: um quadrado
                 com rótulo ao lado lê como checkbox de filtro. --}}
            <svg class="legenda-amostra" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                <path d="M2.6 3.4 6.2 2l3.1 1.5 3.9-.4.8 3.5-1.8 3 .5 3.5-3.5 1.4-3-1.2-2.9.5-1.1-3.1 1.3-3.5z"/>
            </svg>
            <span>município</span>
        </div>
    </div>
    <p class="legenda-nota" data-legenda-nota hidden></p>
</div>

<p class="mapa-credito">Fonte: IBGE — malha municipal, UF 32</p>

{{-- Malha do mapa (fatia 2, passo 1): os códigos IBGE das comarcas vêm do banco
     e vão no render; o módulo conta os que não casam e enquadra o `foco` quando
     há comarca aberta. O GeoJSON chega pelo Vite, de resources/malha/. --}}
@push('scripts')
    <script type="application/json" id="malha-dados">@json(['comarcas' => $comarcas, 'foco' => $foco])</script>
    @vite('resources/js/mapa.js')
@endpush
