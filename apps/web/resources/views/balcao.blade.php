@extends('layouts.consulta')

@section('titulo', $termo === '' ? 'Ramal · modo balcão' : 'Ramal · modo balcão: “'.$termo.'”')
@section('corpo-classe', 'rota-mapa rota-balcao')
@section('area-classe', 'area-balcao')

@section('conteudo')
    {{-- Modo balcão (backlog 07, 23/12/2026): caminho de tela pensado para quem
         atende o telefone. O mapa sai da frente; o campo nasce focado (e com o
         teclado numérico quando `campo=ramal`), e cada contato ou telefone útil
         traz o botão de copiar ao lado do valor, fora do link da ficha. --}}
    <div class="balcao">
        <header class="balcao-cabeca">
            <div class="balcao-cabeca-texto">
                <p class="balcao-olho">atendimento telefônico</p>
                <h1>Modo balcão</h1>
                <p class="balcao-dica" id="balcao-dica">
                    Digite o nome, o setor, o telefone ou o e-mail. O cursor já está no campo:
                    <b>Enter</b> busca e cada resultado com valor traz o botão de copiar.
                </p>
            </div>
            <a class="balcao-voltar" href="{{ $termo !== '' ? route('busca', ['q' => $termo]) : route('busca') }}">
                busca completa <x-icone nome="chevron" />
            </a>
        </header>

        <form class="balcao-form" method="get" action="{{ route('balcao') }}" role="search">
            <div class="balcao-modos" role="group" aria-label="Atalho de busca">
                <a class="balcao-modo"
                   href="{{ $termo !== '' ? route('balcao', ['q' => $termo]) : route('balcao') }}"
                   @if ($campo !== 'ramal') aria-current="page" @endif>
                    Busca geral
                </a>
                <a class="balcao-modo"
                   href="{{ route('balcao', $termo !== '' ? ['q' => $termo, 'campo' => 'ramal'] : ['campo' => 'ramal']) }}"
                   @if ($campo === 'ramal') aria-current="page" @endif>
                    Ramal
                </a>
            </div>

            @if ($campo === 'ramal')
                <input type="hidden" name="campo" value="ramal">
            @endif

            <label class="balcao-rotulo" for="balcao-q">
                {{ $campo === 'ramal' ? 'Buscar ramal' : 'Buscar no diretório' }}
            </label>

            <div class="balcao-campo">
                <x-icone nome="busca" />
                <input id="balcao-q" name="q" type="search" value="{{ $termo }}" maxlength="80"
                       autocomplete="off" autofocus spellcheck="false" enterkeyhint="search"
                       inputmode="{{ $campo === 'ramal' ? 'numeric' : 'search' }}"
                       placeholder="{{ $campo === 'ramal' ? 'Digite o número do ramal' : 'Nome, setor, telefone ou e-mail…' }}"
                       aria-describedby="balcao-dica" data-balcao-campo>

                <x-limpar-campo para="balcao-q" rotulo="Limpar busca"
                                :href="$termo !== ''
                                    ? route('balcao', $campo === 'ramal' ? ['campo' => 'ramal'] : [])
                                    : null" />

                <button type="submit">Buscar</button>
            </div>

            @if ($campo === 'ramal')
                <p class="balcao-nota-campo">
                    Só os dígitos: no celular, o teclado numérico abre ao tocar no campo.
                </p>
            @endif

            @if ($termo === '' && ! $falhou)
                <div class="balcao-sugestoes">
                    <p class="busca-sugestoes-rotulo">tente por</p>
                    <ul class="balcao-exemplos">
                        <li><a href="{{ route('balcao', ['q' => 'cartório']) }}">cartório</a></li>
                        <li><a href="{{ route('balcao', ['q' => 'vara cível']) }}">vara cível</a></li>
                        <li><a href="{{ route('balcao', ['q' => 'editais']) }}">editais</a></li>
                        <li><a href="{{ route('balcao', ['campo' => 'ramal']) }}">ramal</a></li>
                    </ul>
                </div>
            @endif
        </form>

        @if ($falhou)
            <p class="busca-aviso" role="status">
                A consulta não respondeu agora. Tente de novo em instantes.
            </p>
        @elseif ($termo === '')
            <section class="balcao-vazio" aria-labelledby="balcao-vazio-titulo">
                <h2 id="balcao-vazio-titulo">Pronto para atender</h2>

                <ol class="balcao-passos">
                    <li>
                        <span class="balcao-passo-num">01</span>
                        <b>Digite</b>
                        <span>nome, setor, telefone ou e-mail</span>
                    </li>
                    <li>
                        <span class="balcao-passo-num">02</span>
                        <b>Busque</b>
                        <span>Enter ou o botão Buscar</span>
                    </li>
                    <li>
                        <span class="balcao-passo-num">03</span>
                        <b>Copie</b>
                        <span>telefone ou e-mail em um toque</span>
                    </li>
                </ol>

                <p class="busca-nota">
                    A busca ignora acento e maiúscula e entende o vocabulário do cidadão.
                    “Reconhecimento de firma” leva a cartório.
                </p>
            </section>
        @else
            @php
                $grupos = [
                    'contato' => ['um' => 'contato', 'muitos' => 'contatos'],
                    'util' => ['um' => 'telefone útil', 'muitos' => 'telefones úteis'],
                    'no' => ['um' => 'unidade ou setor', 'muitos' => 'unidades e setores'],
                    'local' => ['um' => 'local', 'muitos' => 'locais'],
                    'comarca' => ['um' => 'comarca', 'muitos' => 'comarcas'],
                ];
                $achados = collect($resultado['resultados'])->groupBy('tipo');
                $visiveis = count($resultado['resultados']);
                $primeiro = $visiveis > 0 ? ($pagina - 1) * $porPagina + 1 : 0;
                $ultimo = $primeiro + $visiveis - 1;

                $link = function (array $extra = []) use ($termo, $campo): string {
                    return route('balcao', array_filter(
                        array_merge(['q' => $termo, 'campo' => $campo], $extra),
                        fn ($valor) => $valor !== null && $valor !== '',
                    ));
                };
            @endphp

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
                <div class="balcao-resumo">
                    <p>
                        <span class="balcao-total">{{ number_format($resultado['total'], 0, ',', '.') }}</span>
                        {{ $resultado['total'] === 1 ? 'resultado' : 'resultados' }}
                        para <b>“{{ $termo }}”</b>
                    </p>
                    @if ($paginas > 1)
                        <p class="busca-nota busca-conta">
                            Mostrando {{ $primeiro }}–{{ $ultimo }} de {{ number_format($totalFiltrado, 0, ',', '.') }} resultados
                        </p>
                    @endif
                </div>

                @if ($resultado['expansao'] !== [])
                    <p class="busca-nota">
                        Também buscando: <b>{{ implode(' · ', $resultado['expansao']) }}</b>
                    </p>
                @endif

                <div class="balcao-grupos">
                    @foreach ($grupos as $chaveTipo => $nomes)
                        @php $itens = $achados->get($chaveTipo, collect()); @endphp
                        @continue($itens->isEmpty())

                        <section class="balcao-grupo" aria-labelledby="balcao-grupo-{{ $chaveTipo }}">
                            <h2 class="titulo-grupo" id="balcao-grupo-{{ $chaveTipo }}">
                                <span class="titulo-num">{{ $itens->count() }}</span>
                                {{ $itens->count() === 1 ? $nomes['um'] : $nomes['muitos'] }}
                            </h2>

                            <ul class="balcao-lista">
                                @foreach ($itens as $item)
                                    <x-linha-balcao :item="$item" :termo="$termo" />
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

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
                        Números com X estão mascarados na demonstração: o botão copia o valor
                        exibido e o número não disca.
                    </p>
                @endif
            @endif
        @endif
    </div>
@endsection
