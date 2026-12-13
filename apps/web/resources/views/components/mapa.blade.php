@props(['comarcas', 'pinos' => [], 'legenda' => [], 'foco' => null, 'destaque' => null, 'origem' => null, 'rotulo', 'descricao'])

@php
    // `foco` enquadra e destaca um polígono (comarca aberta). `destaque`
    // destaca sem enquadrar — é o município sem comarca, que fica no estado
    // inteiro para o visitante ver a vizinhança. Os nomes vêm da lista do IBGE
    // porque o GeoJSON só traz `codarea`; o mapa usa os dois para a dica.
    $municipios = \App\Support\Municipios::todos();
@endphp

{{-- Superfície do mapa (fatia 2). Vive num componente porque a capa e a comarca
     desenham a mesma malha: muda o rótulo, o texto alternativo e, quando há
     comarca aberta, o código IBGE que o JS enquadra e destaca. A fatia 3,
     passo 5, acrescenta `destaque`: polígono sem comarca com contorno tracejado
     e a dica com o nome, sem mudar o enquadramento. --}}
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
        @if ($destaque)
            <div class="legenda-item">
                <i class="legenda-foco" aria-hidden="true"></i>
                <span>município encontrado</span>
            </div>
        @endif
    </div>
    <p class="legenda-nota" data-legenda-nota hidden></p>
</div>

{{-- Zoom do mapa: dois botões de 44 px no canto alto direito, a mesma borda da
     legenda e o topo do painel. O mapa responde a roda, pinça e duplo toque
     desde o primeiro quadro, mas sem alvo na tela o recurso não se descobre; o
     canto oposto é da pílula "Perto de mim". `mapa.js` liga o clique, o passo
     de 0,5 (encaixado em 0,25) e o desabilitado nos limites 6 e 13. --}}
<div class="mapa-zoom" data-mapa="zoom" role="group" aria-label="Zoom do mapa">
    <button class="mapa-zoom-botao" type="button" data-zoom="mais" aria-label="Aproximar o mapa">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
        </svg>
    </button>
    <button class="mapa-zoom-botao" type="button" data-zoom="menos" aria-label="Afastar o mapa">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
             stroke-width="2" stroke-linecap="round" aria-hidden="true">
            <path d="M5 12h14" />
        </svg>
    </button>
</div>

<p class="mapa-credito">Fonte: IBGE — malha municipal, UF 32</p>

{{-- Malha do mapa (fatia 2): as comarcas com polígono vêm do banco e vão no
     render — o módulo cruza os `codarea` da malha com elas, conta os que não
     casam, desenha os discos de densidade e enquadra o `foco` quando há
     comarca aberta. O GeoJSON chega pelo Vite, de resources/malha/. --}}
@push('scripts')
    <script type="application/json" id="malha-dados">{!! json_encode([
        'comarcas' => $comarcas,
        'pinos' => $pinos,
        'foco' => $foco,
        'destaque' => $destaque,
        'origem' => $origem,
        'municipios' => $municipios,
        'rotaComarca' => url('/comarca'),
        'rotaLocal' => url('/local'),
        'rotaMunicipio' => url('/municipio'),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
    @vite('resources/js/mapa.js')
@endpush
