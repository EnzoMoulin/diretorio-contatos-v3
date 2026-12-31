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

@section('titulo', 'Ramal · Diretório de contatos · Espírito Santo')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$lista['mapa']"
            :pinos="$lista['pinos']"
            :legenda="$lista['legenda']"
            :origem="$origem"
            rotulo="Mapa das comarcas do Espírito Santo"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. Cada município é um polígono; nove deles não têm comarca. A lista de comarcas fica no painel." />

    {{-- "Perto de mim" saiu do mapa em 14/12: era uma pílula no canto de baixo
         que competia com o recorte e parecia controle dele. A ação — GPS do
         navegador — foi para a linha do CEP, onde é a alternativa a digitar
         oito dígitos, e o `perto.js` passou a procurar `[data-perto-gps]`. --}}

    {{-- A capa é a porta de entrada (fatia 2, passo 4 da #75): o mapa do estado
         e, no painel, a lista completa em ordem de catálogo — Grande Vitória e
         Interior. A Sede saiu da lista em 14/12: não é comarca, o resumo diz
         "69 comarcas" e ela tem entrada própria na sidebar. Com `?cep=` (ou
         GPS), a lista vira os cinco fóruns mais próximos (ideia 20). --}}
    <aside class="painel-mapa painel-comarcas" id="painel-mapa" aria-labelledby="painel-titulo">
        @php
            // O resumo da lista conta só as comarcas: a Sede tem entrada
            // própria no rail. A linha do total mostra as duas parcelas para
            // o número de contatos não ler como a base inteira (31/12/2026).
            $contatosDasComarcas = $lista['totais']['contatos'];
            $contatosDaSede = array_sum(array_column($lista['sede'], 'contatos'));
            $contatosTotal = $contatosDasComarcas + $contatosDaSede;
        @endphp
        <header class="cabeca-lista cabeca-topo">
            <h1 id="painel-titulo">Comarcas</h1>
            <p class="painel-resumo">
                <span>{{ $lista['totais']['comarcas'] }} {{ $lista['totais']['comarcas'] === 1 ? 'comarca' : 'comarcas' }}</span>
                <span aria-hidden="true">·</span>
                {{-- Só comarcas: a Sede é órgão próprio e tem a própria entrada
                     no rail — o número não soma os contatos dela. --}}
                <span>{{ number_format($lista['totais']['contatos'], 0, ',', '.') }} contatos</span>
            </p>
            @if ($contatosTotal > 0)
                <p class="painel-total">
                    {{ number_format($contatosTotal, 0, ',', '.') }} contatos: {{ number_format($contatosDasComarcas, 0, ',', '.') }} nas comarcas e {{ number_format($contatosDaSede, 0, ',', '.') }} na Sede
                </p>
            @endif

            {{-- Perto de mim: um CEP, uma ordem. Sem JavaScript — é um GET, e o
                 resultado é a própria página —, e sem guardar o CEP em lugar
                 nenhum além do cache de coordenada (30 dias, por CEP). --}}
            <form class="perto" method="get" action="{{ route('inicio') }}" role="search">
                <label class="perto-rotulo" for="cep">Perto de mim</label>
                <div class="perto-campo">
                    <div class="perto-campo-texto">
                        <input id="cep" name="cep" type="text" inputmode="numeric" autocomplete="postal-code"
                               placeholder="00000-000" maxlength="9" value="{{ $cep }}"
                               aria-describedby="perto-dica">
                        <x-limpar-campo para="cep" rotulo="Limpar CEP" :href="$cep !== '' ? route('inicio') : null" />
                    </div>
                    <button type="submit">Ver distâncias</button>
                    @if (($fonte ?? null) !== 'gps')
                        <button class="perto-gps-acao" type="button" data-perto-gps hidden
                                aria-label="Usar minha localização" title="Usar minha localização">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="3.2" />
                                <circle cx="12" cy="12" r="7.5" />
                                <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22" />
                            </svg>
                        </button>
                    @endif
                </div>

                {{-- GPS do navegador (fatia 4, 14/12): o alvo ao lado do campo, na
                     mesma linha do CEP — era uma linha própria ("usar minha
                     localização") que comia a terceira linha do cabeçalho. Nasce
                     `hidden` e só aparece quando `perto.js` confirma que o
                     navegador tem geolocalização; sem JavaScript, o CEP continua
                     sendo o caminho. Com o GPS aplicado, o botão dá lugar à
                     linha de estado + "limpar", que volta à ordem do catálogo. --}}
                @if (($fonte ?? null) === 'gps')
                    <div class="perto-gps">
                        <span class="perto-gps-estado">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="3.2" />
                                <circle cx="12" cy="12" r="7.5" />
                                <path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22" />
                            </svg>
                            distâncias a partir de você
                        </span>
                        <a class="perto-gps-limpar" href="{{ route('inicio') }}">limpar</a>
                    </div>
                @endif
                <p class="perto-gps-nota" data-perto-nota role="status" hidden></p>
                <p class="perto-dica" id="perto-dica">Ordena os fóruns pela distância em linha reta a partir do seu CEP ou da sua localização.</p>
            </form>

            @if ($aviso)
                <p class="perto-aviso" role="status">{{ $aviso }}</p>
            @endif
        </header>

        @if ($foruns && count($foruns['linhas']) > 0)
            @php
                $secoes = [];
                if (count($foruns['da_comarca']) > 0) {
                    $secoes[] = ['titulo' => 'Fóruns da comarca de ' . $foruns['comarca'], 'linhas' => $foruns['da_comarca']];
                }
                if (count($foruns['outros']) > 0) {
                    $secoes[] = [
                        'titulo' => $foruns['comarca'] === null ? 'Mais perto de ' . $deOnde : 'Outros fóruns próximos · em linha reta',
                        'linhas' => $foruns['outros'],
                    ];
                }
            @endphp
            <nav class="lista-comarcas lista-perto" aria-label="Fóruns por distância" data-perto-foruns>
                @foreach ($secoes as $secao)
                    <div class="secao-lista">
                        <span>{{ $secao['titulo'] }}</span>
                        @if ($loop->first)
                            <a class="secao-acao" href="{{ route('inicio') }}">ordem do catálogo</a>
                        @endif
                    </div>

                    @foreach ($secao['linhas'] as $linha)
                        {{-- Ideia 20 (14/12): a linha é o FÓRUM, não a comarca. O
                             `data-local` é o que o mapa lê para numerar o pino
                             (1..5) e acender os dois no hover; o número é
                             decorativo — quem lê por leitor de tela recebe a
                             posição em texto. --}}
                        <a class="linha-comarca linha-forum" href="{{ route('local', $linha['chave']) }}"
                           data-local="{{ $linha['chave'] }}" data-numero="{{ $linha['numero'] }}">
                            <span class="linha-numero" aria-hidden="true">{{ $linha['numero'] }}</span>
                            <span class="linha-texto">
                                <span class="sr-only">posição {{ $linha['numero'] }}: </span>
                                <span class="linha-nome">{{ $linha['nome'] }}</span>
                                <span class="linha-meta">
                                    Comarca de {{ $linha['comarca'] }}
                                    <span aria-hidden="true">·</span>
                                    {{ $linha['km'] }} km
                                    @if ($linha['aprox'])
                                        <span aria-hidden="true">·</span>
                                        posição aproximada
                                    @endif
                                </span>
                            </span>
                            <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                        </a>
                    @endforeach
                @endforeach
            </nav>

            <p class="perto-nota">
                @if (($fonte ?? null) === 'gps')
                    Distância em linha reta a partir do ponto que o navegador informou (GPS ou rede, sem alta precisão) — não é rota, e o ponto não é guardado.
                @else
                    Distância em linha reta, a partir do centro de
                    {{ $localidade !== '' ? $localidade : 'seu município' }} — não é rota.
                @endif
                Cinco fóruns, no máximo; o mapa numera os mesmos cinco.
            </p>
        @else
            <nav class="lista-comarcas" aria-label="Comarcas por região">
                {{-- O número da direita não dizia do que era: o rótulo nomeia a
                     coluna. `aria-hidden` porque cada linha já anuncia
                     "contatos: N" — repetir aqui dobraria a leitura. --}}
                <div class="lista-cabecalho" aria-hidden="true"><span>contatos</span></div>

                {{-- A Sede saiu daqui (14/12): a lista é de comarca judiciária e
                     o resumo diz "69 comarcas". Ela continua alcançável pela
                     entrada própria na sidebar e pelo brasão no mapa. --}}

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
                                @if ($comarca['foruns'] > 0 || $comarca['unidades'] > 0)
                                    {{-- Zero some do resumo (25/12): "1 fórum · 0 unidades"
                                         lia como comarca vazia ao lado de 9 contatos, e a
                                         ficha já conta os contatos do fórum quando não há
                                         unidade. Zero só se escreve quando é a resposta
                                         (busca sem resultado, lista vazia). --}}
                                    <span class="linha-meta">
                                        @if ($comarca['foruns'] > 0)
                                            {{ $comarca['foruns'] }} {{ $comarca['foruns'] === 1 ? 'fórum' : 'fóruns' }}
                                        @endif
                                        @if ($comarca['foruns'] > 0 && $comarca['unidades'] > 0)
                                            <span aria-hidden="true">·</span>
                                        @endif
                                        @if ($comarca['unidades'] > 0)
                                            {{ $comarca['unidades'] }} {{ $comarca['unidades'] === 1 ? 'unidade' : 'unidades' }}
                                        @endif
                                    </span>
                                @endif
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

        <x-voltar-topo />
    </aside>
@endsection
