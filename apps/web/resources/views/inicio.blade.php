@extends('layouts.consulta')

@section('titulo', 'Ramal · comarcas do Espírito Santo')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <div id="mapa" class="mapa" role="img"
         aria-label="Mapa das comarcas do Espírito Santo"
         aria-describedby="mapa-descricao"></div>

    {{-- Alternativa textual do mapa (fatia 2): a régua de acessibilidade cobra a
         descrição, e ela também diz o que ainda não está desenhado. --}}
    <p id="mapa-descricao" class="sr-only">
        Mapa vetorial dos 78 municípios do Espírito Santo. Cada município é um polígono;
        a malha vem do IBGE e o nome da comarca vem do banco. Pontos de contato e a
        lista de comarcas entram nas próximas telas.
    </p>

    <div id="inset" class="inset" data-mapa="inset" hidden role="img"
         aria-label="Grande Vitória — recorte do mapa">
        <span class="inset-titulo" aria-hidden="true">Grande Vitória</span>
        <div id="inset-mapa" aria-hidden="true"></div>
    </div>

    {{-- Legenda (fatia 2, passo 3): base direita, oposta ao recorte e com o
         mesmo pé. O conteúdo descreve o que o mapa desenha hoje; discos de
         densidade e a hachura dos 9 sem comarca entram com os itens deles, no
         passo 5 — legenda e mapa dizendo coisas diferentes é pior do que
         legenda nenhuma. A nota vem do JS (window.__malha), não de constante
         escrita à mão. --}}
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

    <aside class="painel-mapa" aria-labelledby="painel-titulo">
        <header>
            <p class="painel-olho">Espírito Santo</p>
            <h1 id="painel-titulo">O diretório do tribunal, em uma árvore só.</h1>
            <p class="painel-linha">
                Comarca, local, unidade e contato no mesmo caminho — do jeito que a pessoa
                que procura um telefone pensa.
            </p>
        </header>

        <dl class="numeros-mapa">
            @foreach ([
                ['comarcas e Sede', $hierarquia['locais']],
                ['fóruns', $hierarquia['foruns_total']],
                ['unidades e setores', $hierarquia['nos_total']],
                ['telefones úteis', $hierarquia['uteis']],
            ] as [$rotulo, $valor])
                <div>
                    <dt>{{ $rotulo }}</dt>
                    <dd>{{ number_format($valor, 0, ',', '.') }}</dd>
                </div>
            @endforeach
        </dl>

        <nav class="atalhos-mapa" aria-label="Atalhos">
            <a href="{{ route('ramais') }}">
                <span>Índice de ramais</span>
                <small>Consultar →</small>
            </a>
            <a href="{{ route('canal.telefones') }}">
                <span>Telefones, WhatsApp e e-mails</span>
                <small>Consultar →</small>
            </a>
        </nav>

        <p class="painel-fonte">
            78 municípios na malha do IBGE · dados de demonstração mascarados.
        </p>
    </aside>

    {{-- Malha do mapa (fatia 2, passo 1): os códigos IBGE das comarcas vêm do
         banco e vão no render; o módulo conta os que não casam. O GeoJSON chega
         pelo Vite, de resources/malha/, e o mapa é montado em resources/js/mapa.js. --}}
    @push('scripts')
        <script type="application/json" id="malha-dados">@json(['comarcas' => $codigosIbge])</script>
        @vite('resources/js/mapa.js')
    @endpush
@endsection
