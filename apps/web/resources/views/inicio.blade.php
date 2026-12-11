@extends('layouts.consulta')

@section('titulo', 'Ramal · comarcas do Espírito Santo')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$lista['mapa']"
            :legenda="$lista['legenda']"
            rotulo="Mapa das comarcas do Espírito Santo"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. Cada município é um polígono; nove deles não têm comarca. A lista com as comarcas e a estrutura central fica no painel." />

    {{-- A capa é a porta de entrada (fatia 2, passo 4 da #75): o mapa do estado
         e, no painel, a lista completa em ordem de catálogo — Sede primeiro,
         depois Grande Vitória e Interior. Cada linha abre /comarca/{chave}. --}}
    <aside class="painel-mapa painel-comarcas" aria-labelledby="painel-titulo">
        <header class="cabeca-lista">
            <p class="painel-olho">Espírito Santo</p>
            <h1 id="painel-titulo">Comarcas</h1>
            <p class="painel-resumo">
                <span>{{ $lista['totais']['comarcas'] }} {{ $lista['totais']['comarcas'] === 1 ? 'comarca' : 'comarcas' }} e a estrutura central</span>
                <span aria-hidden="true">·</span>
                <span>{{ number_format($lista['totais']['contatos'], 0, ',', '.') }} contatos</span>
            </p>
        </header>

        <nav class="lista-comarcas" aria-label="Comarcas por região">
            @foreach ($lista['sede'] as $sede)
                <a class="linha-comarca" href="{{ route('comarca', $sede['chave']) }}" data-comarca="{{ $sede['chave'] }}">
                    <span class="linha-texto">
                        <span class="linha-nome">{{ $sede['nome'] }}</span>
                        <span class="linha-meta">estrutura central · sem polígono no mapa</span>
                    </span>
                    <span class="linha-contagem">
                        <span class="sr-only">contatos: </span>{{ $sede['contatos'] }}
                    </span>
                    <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                </a>
            @endforeach

            @foreach ($lista['grupos'] as $grupo)
                <div class="secao-lista">
                    <span>{{ $grupo['rotulo'] }}</span>
                    <span class="secao-conta" aria-hidden="true">· {{ count($grupo['comarcas']) }}</span>
                </div>

                @foreach ($grupo['comarcas'] as $comarca)
                    <a class="linha-comarca" href="{{ route('comarca', $comarca['chave']) }}" data-comarca="{{ $comarca['chave'] }}">
                        <span class="linha-texto">
                            <span class="linha-nome">{{ $comarca['nome'] }}</span>
                            <span class="linha-meta">
                                {{ $comarca['foruns'] }} {{ $comarca['foruns'] === 1 ? 'fórum' : 'fóruns' }}
                                <span aria-hidden="true">·</span>
                                {{ $comarca['unidades'] }} {{ $comarca['unidades'] === 1 ? 'unidade' : 'unidades' }}
                            </span>
                        </span>
                        <span class="linha-contagem">
                            <span class="sr-only">contatos: </span>{{ $comarca['contatos'] }}
                        </span>
                        <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="atalhos-mapa">
            <a href="{{ route('ramais') }}">
                <span>Índice de ramais</span>
                <small>Consultar →</small>
            </a>
            <a href="{{ route('canal.telefones') }}">
                <span>Telefones, WhatsApp e e-mails</span>
                <small>Consultar →</small>
            </a>
            <a href="{{ route('uteis') }}">
                <span>Telefones úteis</span>
                <small>Consultar →</small>
            </a>
        </div>
    </aside>
@endsection
