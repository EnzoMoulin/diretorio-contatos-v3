@extends('layouts.consulta')

@php
    // Ideia 01 (#5): quando o CEP resolve, o painel muda de ordem. O mapa é o
    // mesmo — o estado inteiro —, mas ganha o ponto de partida do visitante.
    // A fatia 4 acrescenta o GPS: mesma ordem, mesma tela, só muda de onde a
    // distância foi medida — e a frase precisa dizer isso.
    $cidade = $origem['cidade'] ?? '';
    $uf = $origem['uf'] ?? '';
    $localidade = trim($cidade.($uf !== '' ? '/'.$uf : ''));
    $deOnde = $localidade !== ''
        ? $localidade
        : (($fonte ?? null) === 'gps' ? 'sua localização' : 'seu CEP');
@endphp

@section('titulo', 'Ramal · comarcas do Espírito Santo')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$lista['mapa']"
            :pinos="$lista['pinos']"
            :legenda="$lista['legenda']"
            :origem="$origem"
            rotulo="Mapa das comarcas do Espírito Santo"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. Cada município é um polígono; nove deles não têm comarca. A lista com as comarcas e a estrutura central fica no painel." />

    {{-- Perto de mim flutuando no mapa (fatia 4): um toque em vez de oito
         dígitos. Nasce escondido e só aparece quando `perto.js` liga o
         comportamento — sem JavaScript, o CEP no painel continua sendo o
         caminho. Com o GPS já aplicado, a pílula vira o estado e oferece
         "limpar", que volta à ordem do catálogo. --}}
    <div class="perto-mapa" data-perto-mapa hidden>
        @if (($fonte ?? null) === 'gps')
            <span class="perto-mapa-acao perto-mapa-ativo">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="3.2" />
                    <circle cx="12" cy="12" r="7.5" />
                    <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22" />
                </svg>
                <span>a partir de você</span>
            </span>
            <a class="perto-mapa-acao perto-mapa-limpar" href="{{ route('inicio') }}">limpar</a>
        @else
            <button class="perto-mapa-acao" type="button" data-perto>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="3.2" />
                    <circle cx="12" cy="12" r="7.5" />
                    <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22" />
                </svg>
                <span data-perto-rotulo>Perto de mim</span>
            </button>
        @endif
        <p class="perto-mapa-nota" data-perto-nota role="status" hidden></p>
    </div>

    {{-- A capa é a porta de entrada (fatia 2, passo 4 da #75): o mapa do estado
         e, no painel, a lista completa em ordem de catálogo — a estrutura
         central em seção própria (13/12: a Sede não é comarca, e na mesma
         lista ela lia como uma), depois Grande Vitória e Interior. Cada comarca
         abre /comarca/{chave}; a Sede abre a página do local dela.
         Com `?cep=`, a lista troca para ordem de distância (ideia 01). --}}
    <aside class="painel-mapa painel-comarcas" aria-labelledby="painel-titulo">
        <header class="cabeca-lista">
            <p class="painel-olho">Espírito Santo</p>
            <h1 id="painel-titulo">Comarcas</h1>
            <p class="painel-resumo">
                <span>{{ $lista['totais']['comarcas'] }} {{ $lista['totais']['comarcas'] === 1 ? 'comarca' : 'comarcas' }} e a Sede</span>
                <span aria-hidden="true">·</span>
                <span>{{ number_format($lista['totais']['contatos'], 0, ',', '.') }} contatos</span>
            </p>

            {{-- Perto de mim: um CEP, uma ordem. Sem JavaScript — é um GET, e o
                 resultado é a própria página —, e sem guardar o CEP em lugar
                 nenhum além do cache de coordenada (30 dias, por CEP). --}}
            <form class="perto" method="get" action="{{ route('inicio') }}" role="search">
                <label class="perto-rotulo" for="cep">Perto de mim</label>
                <div class="perto-campo">
                    <input id="cep" name="cep" type="text" inputmode="numeric" autocomplete="postal-code"
                           placeholder="00000-000" maxlength="9" value="{{ $cep }}"
                           aria-describedby="perto-dica">
                    <button type="submit">Ver distâncias</button>
                </div>
                <p class="perto-dica" id="perto-dica">Ordena as comarcas pela distância em linha reta até o seu CEP.</p>
            </form>

            @if ($aviso)
                <p class="perto-aviso" role="status">{{ $aviso }}</p>
            @endif
        </header>

        @if ($perto)
            <nav class="lista-comarcas lista-perto" aria-label="Comarcas por distância">
                <div class="secao-lista">
                    <span>Mais perto de {{ $deOnde }}</span>
                    <a class="secao-acao" href="{{ route('inicio') }}">ordem do catálogo</a>
                </div>

                @foreach ($perto['linhas'] as $linha)
                    <a class="linha-comarca" href="{{ route('comarca', $linha['chave']) }}"
                       data-comarca="{{ $linha['chave'] }}"
                       @if ($linha['ibge'] !== '') data-ibge="{{ $linha['ibge'] }}" @endif>
                        <span class="linha-texto">
                            <span class="linha-nome">{{ $linha['nome'] }}</span>
                            <span class="linha-meta">
                                {{ $linha['rotulo'] }}
                                <span aria-hidden="true">·</span>
                                {{ $linha['foruns'] }} {{ $linha['foruns'] === 1 ? 'fórum' : 'fóruns' }}
                            </span>
                        </span>
                        <span class="linha-km">
                            @if ($linha['km'] === null)
                                <span class="sr-only">sem coordenada</span>—
                            @else
                                <span class="sr-only">distância aproximada: </span>{{ $linha['km'] }} km
                            @endif
                        </span>
                        <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                    </a>
                @endforeach
            </nav>

            <p class="perto-nota">
                @if (($fonte ?? null) === 'gps')
                    Distância em linha reta a partir do ponto que o navegador informou (GPS ou rede, sem alta precisão) — não é rota, e o ponto não é guardado.
                @else
                    Distância em linha reta, a partir do centro de
                    {{ $localidade !== '' ? $localidade : 'seu município' }} — não é rota.
                @endif
                @if ($perto['sem_geo'] > 0)
                    {{ $perto['sem_geo'] }} {{ $perto['sem_geo'] === 1 ? 'local ficou' : 'locais ficaram' }}
                    sem coordenada e {{ $perto['sem_geo'] === 1 ? 'aparece' : 'aparecem' }} no fim da lista.
                @endif
            </p>
        @else
            <nav class="lista-comarcas" aria-label="Comarcas por região">
                {{-- O número da direita não dizia do que era: o rótulo nomeia a
                     coluna. `aria-hidden` porque cada linha já anuncia
                     "contatos: N" — repetir aqui dobraria a leitura. --}}
                <div class="lista-cabecalho" aria-hidden="true"><span>contatos</span></div>

                @if (count($lista['sede']) > 0)
                    <div class="secao-lista">
                        <span>Estrutura central</span>
                        <span class="secao-conta" aria-hidden="true">· {{ count($lista['sede']) }} {{ count($lista['sede']) === 1 ? 'local' : 'locais' }}</span>
                    </div>
                @endif

                @foreach ($lista['sede'] as $sede)
                    <a class="linha-comarca" href="{{ route('local', $sede['chave']) }}" data-comarca="{{ $sede['chave'] }}">
                        <span class="linha-texto">
                            <span class="linha-nome">{{ $sede['nome'] }}</span>
                            <span class="linha-meta">sem polígono no mapa</span>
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
                        <span class="secao-conta" aria-hidden="true">· {{ count($grupo['comarcas']) }} {{ count($grupo['comarcas']) === 1 ? 'comarca' : 'comarcas' }}</span>
                    </div>

                    @foreach ($grupo['comarcas'] as $comarca)
                        {{-- `data-ibge` é o que o mapa lê para acender esta linha
                             no hover do polígono (e o contrário): a chave da
                             comarca não serve para achar a malha. --}}
                        <a class="linha-comarca" href="{{ route('comarca', $comarca['chave']) }}"
                           data-comarca="{{ $comarca['chave'] }}"
                           @if ($comarca['codigo_ibge'] !== '') data-ibge="{{ $comarca['codigo_ibge'] }}" @endif>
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
        @endif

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
