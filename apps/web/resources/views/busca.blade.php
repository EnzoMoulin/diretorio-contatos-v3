@extends('layouts.consulta')

@section('titulo', $termo === '' ? 'Ramal · busca' : 'Ramal · busca por “'.$termo.'”')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :destaques="$destaques"
            :destaque-sede="$destaqueSede"
            :foco-ponto="$focoPonto"
            rotulo="Mapa do Espírito Santo com os contatos por comarca"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com um disco por comarca proporcional ao número de contatos. As comarcas com resultado na busca estão acesas; os resultados em si estão no painel." />

    {{-- Faixa da Sede (item 2 da #97, fallback desde a #104). A Sede é local
         (`MUN0000`) e não tem polígono: se o resultado inteiro cai nela e não há
         coordenada em `locais_geo`, o mapa aceso fica vazio e o cidadão conclui
         que a busca não achou nada. A faixa diz onde o resultado está e leva
         para a página da Sede. Com coordenada, o mapa enquadra o pino da Sede e
         a faixa não aparece — o desenho já respondeu. Só existe quando nenhuma
         comarca acendeu: com comarca acesa, o mapa já respondeu. --}}
    @if ($faixaSede)
        <a class="aviso-sede" href="{{ route('local', 'MUN0000') }}">
            <span>Resultado na Sede Administrativa · sem posição no mapa</span>
            <x-icone nome="chevron" />
        </a>
    @endif


    {{-- Busca global (item 5, passo 4 da #75). A tela é o painel sobre o mapa,
         como as outras: o mapa orienta (cada comarca abre o painel dela) e o
         resultado nunca é página nova — cada linha leva à tela que já existe.
         O número de destaque é `total`, não o recorte; a lista pagina de 20 em
         20 e os chips filtram por tipo (16/12/2026) — antes o corte em 20
         deixava resultados fora do alcance (ver BuscaController). --}}
    <aside class="painel-mapa painel-busca" id="painel-mapa" aria-labelledby="painel-titulo">
        <header class="cabeca-busca cabeca-topo">
            <h1 id="painel-titulo">
                @if ($termo === '')
                    O que você procura?
                @else
                    “{{ $termo }}”
                @endif
            </h1>
        </header>

        {{-- O campo tem rótulo visível e botão: Enter resolve, mas o botão não
             depende de saber que Enter funciona. Ctrl/⌘ K abre a paleta de busca
             rápida (`paleta.js`) em qualquer página; este campo e o do topo
             continuam sendo o caminho sem atalho. --}}
        <form class="busca-form" method="get" action="{{ route('busca') }}" role="search">
            <label for="busca-q">Buscar no diretório</label>

            <div class="busca-campo">
                <x-icone nome="busca" />
                <input id="busca-q" name="q" type="search" value="{{ $termo }}" maxlength="80"
                       autocomplete="off" placeholder="Unidade, setor, comarca, telefone…"
                       data-busca-campo>
                <x-limpar-campo para="busca-q" rotulo="Limpar busca" :href="$termo !== '' ? route('busca') : null" />
                <button type="submit">Buscar</button>
            </div>
            {{-- O modo balcão é outro caminho de tela, não um filtro: fica
                 logo abaixo do campo, para quem chega pela busca completa.
                 Com termo, o link leva a mesma consulta (`/balcao?q=...`), e
                 não uma tela vazia à frente de quem já digitou (31/12/2026). --}}
            <p class="busca-modo">
                <a href="{{ route('balcao', $termo !== '' ? ['q' => $termo] : []) }}">
                    <span class="busca-modo-nome">modo balcão</span>
                    <span>buscar e copiar telefone ou e-mail em um toque</span>
                    <x-icone nome="chevron" />
                </a>
            </p>
        </form>

        @if ($falhou)
            <p class="busca-aviso" role="status">
                A consulta não respondeu agora. O mapa e o menu continuam funcionando —
                tente de novo em instantes.
            </p>
        @elseif ($termo === '')
            <p class="painel-linha">
                Nome de comarca, fórum, vara, setor, telefone — ou o que o cidadão
                chama a coisa.
            </p>

            <div class="busca-sugestoes">
                <p class="busca-sugestoes-rotulo">tente por</p>
                <ul>
                    @foreach (['cartório', 'reconhecimento de firma', 'vara cível', 'protocolo', 'herança'] as $sugestao)
                        <li><a href="{{ route('busca', ['q' => $sugestao]) }}">{{ $sugestao }}</a></li>
                    @endforeach
                </ul>
            </div>

            <p class="busca-nota">
                A busca ignora acento e maiúscula e entende o vocabulário do cidadão:
                “reconhecimento de firma” leva a cartório. Número funciona com ou sem máscara.
            </p>
        @else
            @if ($resultado['total'] === 0)
                <p class="painel-linha">Nada encontrado para “{{ $termo }}”.</p>

                @if ($resultado['expansao'] !== [])
                    <p class="busca-nota">
                        A busca foi expandida para <b>{{ implode(' · ', $resultado['expansao']) }}</b>
                        e não achou nada.
                    </p>
                @else
                    <p class="busca-nota">
                        Tente uma palavra só, sem acento: cartório, vara, protocolo.
                        Números funcionam com ou sem máscara.
                    </p>
                @endif
            @else
                @php
                    $grupos = [
                        'comarca' => ['um' => 'comarca', 'muitos' => 'comarcas'],
                        'local' => ['um' => 'local', 'muitos' => 'locais'],
                        'no' => ['um' => 'unidade ou setor', 'muitos' => 'unidades e setores'],
                        'contato' => ['um' => 'contato', 'muitos' => 'contatos'],
                        'util' => ['um' => 'telefone útil', 'muitos' => 'telefones úteis'],
                    ];
                    $achados = collect($resultado['resultados'])->groupBy('tipo');
                    $visiveis = count($resultado['resultados']);
                    $primeiro = $visiveis > 0 ? ($pagina - 1) * $porPagina + 1 : 0;
                    $ultimo = $primeiro + $visiveis - 1;

                    $link = function (array $extra = []) use ($termo, $tipo): string {
                        return route('busca', array_filter(
                            array_merge(['q' => $termo, 'tipo' => $tipo], $extra),
                            fn ($valor) => $valor !== null && $valor !== '',
                        ));
                    };
                    $rotuloFiltro = $tipo === null
                        ? ($resultado['total'] === 1 ? 'resultado' : 'resultados')
                        : $grupos[$tipo][$totalFiltrado === 1 ? 'um' : 'muitos'];
                @endphp

                <dl class="numeros-mapa busca-numeros">
                    <div>
                        <dt>{{ $resultado['total'] === 1 ? 'resultado' : 'resultados' }}</dt>
                        <dd>{{ number_format($resultado['total'], 0, ',', '.') }}</dd>
                    </div>
                </dl>

                {{-- Filtro por tipo: a contagem é do conjunto inteiro, não do
                     recorte. No termo "cartorio" (154 = 86 unidades/setores +
                     68 contatos) os 20 primeiros são todos do mesmo tipo; com
                     os chips, cada grupo fica a um toque. --}}
                @if (count($totais) > 1 || $tipo !== null)
                    <nav class="busca-tipos" aria-label="Filtrar por tipo">
                        <a class="busca-tipo" href="{{ $link(['tipo' => null]) }}"
                           @if ($tipo === null) aria-current="page" @endif>
                            todos <span class="busca-tipo-num">{{ $resultado['total'] }}</span>
                        </a>
                        @foreach ($grupos as $chaveTipo => $nomes)
                            @continue(($totais[$chaveTipo] ?? 0) === 0)
                            <a class="busca-tipo" href="{{ $link(['tipo' => $chaveTipo]) }}"
                               @if ($tipo === $chaveTipo) aria-current="page" @endif>
                                {{ $totais[$chaveTipo] === 1 ? $nomes['um'] : $nomes['muitos'] }}
                                <span class="busca-tipo-num">{{ $totais[$chaveTipo] }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif

                @if ($totalFiltrado === 0 && $tipo !== null)
                    <p class="painel-linha">
                        Nenhum resultado deste tipo para “{{ $termo }}”.
                    </p>
                    <p class="busca-nota">
                        Os {{ number_format($resultado['total'], 0, ',', '.') }} resultados estão em outros tipos —
                        <a class="busca-limpar" href="{{ $link(['tipo' => null]) }}">ver todos</a>.
                    </p>
                @else
                    @if ($paginas > 1)
                        <p class="busca-nota busca-conta">Mostrando {{ $primeiro }}–{{ $ultimo }} de {{ number_format($totalFiltrado, 0, ',', '.') }} {{ $rotuloFiltro }}@if ($tipo !== null) · <a class="busca-limpar" href="{{ $link(['tipo' => null]) }}">ver todos</a>@endif</p>
                    @endif

                    <p class="busca-atalhos">↑ ↓ percorrem os resultados · Esc limpa a busca</p>

                    @if ($resultado['expansao'] !== [])
                        <p class="busca-nota">
                            Também buscando: <b>{{ implode(' · ', $resultado['expansao']) }}</b>
                        </p>
                    @endif

                    @foreach ($grupos as $chaveTipo => $nomes)
                        @php $itens = $achados->get($chaveTipo, collect()); @endphp
                        @continue($itens->isEmpty())

                        <section class="busca-grupo" aria-labelledby="busca-grupo-{{ $chaveTipo }}">
                            <h2 class="titulo-grupo" id="busca-grupo-{{ $chaveTipo }}">
                                <span class="titulo-num">{{ $itens->count() }}</span>
                                {{ $itens->count() === 1 ? $nomes['um'] : $nomes['muitos'] }}
                            </h2>

                            <ul class="lista-busca">
                                @foreach ($itens as $item)
                                    <x-linha-busca :item="$item" :termo="$termo" />
                                @endforeach
                            </ul>
                        </section>
                    @endforeach

                    @if ($paginas > 1)
                        <nav class="busca-paginas" aria-label="Páginas de resultados">
                            @if ($pagina > 1)
                                <a class="busca-pagina" href="{{ $link(['pagina' => $pagina - 1]) }}" rel="prev">← Anterior</a>
                            @else
                                <span class="busca-pagina busca-pagina-morta">← Anterior</span>
                            @endif

                            <span class="busca-pagina-onde">Página {{ $pagina }} de {{ $paginas }}</span>

                            @if ($pagina < $paginas)
                                <a class="busca-pagina" href="{{ $link(['pagina' => $pagina + 1]) }}" rel="next">Próxima →</a>
                            @else
                                <span class="busca-pagina busca-pagina-morta">Próxima →</span>
                            @endif
                        </nav>
                    @endif

                    @if (collect($resultado['resultados'])->contains(fn (array $item): bool => $item['valor'] !== null && str_contains($item['valor'], 'X')))
                        <p class="busca-nota">
                            Números com X estão mascarados na demonstração: o valor aparece como
                            está no seed e não disca.
                        </p>
                    @endif
                @endif
            @endif
        @endif

        <x-voltar-topo />
    </aside>
@endsection
