@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$comarca['nome'])
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :foco="$focoIbge"
            rotulo="Mapa do Espírito Santo com a comarca de {{ $comarca['nome'] }}"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com o município de {{ $comarca['nome'] }} destacado. Os fóruns e os números da comarca estão no painel." />

    {{-- Painel da comarca (fatia 2, passo 4 da #75): cabeçalho, os três números
         e a lista de fóruns. O cartão do fórum abre a página do local
         (/local/{chave}, passo 1 da fatia 3). A Sede não passa por aqui — ela é
         local e esta rota a manda para a página dela (13/12). --}}
    <aside class="painel-mapa painel-comarca" id="painel-mapa" aria-labelledby="painel-titulo">
        <x-voltar :href="route('inicio')" para="as comarcas" />

        <header class="cabeca-comarca">
            {{-- Mesmo cabeçalho do local (15/12, noite): título → rótulo →
                 ação. O botão divide a linha do título quando cabe e desce
                 para abaixo do rótulo quando o nome é longo. --}}
            <div class="cabeca-titulo">
                <h1 id="painel-titulo">{{ $comarca['nome'] }}</h1>

                <p class="comarca-chave">
                    comarca
                    <span aria-hidden="true">·</span>
                    @if ($comarca['codigo_ibge'])
                        IBGE {{ $comarca['codigo_ibge'] }}
                    @else
                        sem polígono no mapa
                    @endif
                </p>
            </div>

            <div class="cabeca-acoes">
                <button type="button" class="botao-copiar botao-copia-link"
                        data-copiar="{{ route('comarca', $comarca['chave']) }}"
                        aria-label="Copiar link da comarca de {{ $comarca['nome'] }}"
                        title="Copiar link">
                    <x-icone nome="link" />
                    <span class="rotulo-copiar">copiar link</span>
                </button>

                {{-- A folha A4 da comarca sai inteira em um clique ou só o
                     canal escolhido, o mesmo controle dividido do local
                     (22/12/2026): os fóruns, com as unidades e os contatos
                     agregados, na ordem do catálogo (21/12/2026). --}}
                <div class="imprimir-dividido">
                    <button type="button" class="botao-ficha" onclick="window.print()"
                            aria-label="Imprimir/Salvar PDF da comarca de {{ $comarca['nome'] }}"
                            title="Imprimir/Salvar PDF (todos os canais)">
                        <x-icone nome="impressora" />
                    </button>

                    <details class="menu-impressao" data-menu-impressao>
                        <summary class="botao-ficha"
                                 aria-label="Escolher canal para imprimir da comarca de {{ $comarca['nome'] }}"
                                 title="Imprimir só um canal">
                            <x-icone nome="chevron" />
                        </summary>

                        <div class="menu-impressao-painel">
                            <p class="menu-impressao-titulo">Imprimir/Salvar PDF</p>

                            <a class="menu-impressao-item" href="{{ route('comarca', $comarca['chave']) }}?imprimir=todos">
                                <span class="menu-impressao-icone" aria-hidden="true"><x-icone nome="listas" /></span>
                                <span class="menu-impressao-nome">Todos os canais</span>
                                <span class="menu-impressao-conta">{{ number_format($comarca['numeros']['contatos'], 0, ',', '.') }}</span>
                            </a>

                            @foreach ($canaisImpressao as $slug => $canal)
                                <a class="menu-impressao-item" href="{{ route('comarca', $comarca['chave']) }}?imprimir={{ $slug }}">
                                    <span class="menu-impressao-icone" aria-hidden="true"><x-icone :nome="$canal['icone']" /></span>
                                    <span class="menu-impressao-nome">{{ $canal['rotulo'] }}</span>
                                    <span class="menu-impressao-conta">{{ number_format($canal['total'], 0, ',', '.') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
                </div>
            </div>
        </header>

        <dl class="numeros-mapa numeros-tres">
            <div>
                <dt>fóruns</dt>
                <dd>{{ $comarca['numeros']['foruns'] ?: '—' }}</dd>
            </div>
            <div>
                <dt>unidades</dt>
                <dd>{{ $comarca['numeros']['unidades'] }}</dd>
            </div>
            <div>
                <dt>contatos</dt>
                <dd>{{ number_format($comarca['numeros']['contatos'], 0, ',', '.') }}</dd>
            </div>
        </dl>

        @if ($comarca['foruns'])
            <section class="bloco-comarca" aria-labelledby="titulo-foruns">
                <h2 class="secao-titulo" id="titulo-foruns">fóruns</h2>

                <ul class="lista-foruns">
                    @foreach ($comarca['foruns'] as $forum)
                        <li>
                            {{-- O mesmo fórum em dois lugares (§5.5): o losango no mapa
                                 acha o cartão por esta chave e os dois acendem juntos. --}}
                            <a class="cartao-forum" href="{{ route('local', $forum['chave']) }}" data-forum="{{ $forum['chave'] }}">
                                <span class="cartao-forum-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                                <h3 class="cartao-forum-nome">{{ $forum['nome'] }}</h3>

                                @if ($forum['endereco'])
                                    <p class="cartao-forum-end">{{ $forum['endereco'] }}</p>
                                @endif

                                <p class="cartao-forum-meta">
                                    {{ $forum['unidades'] }} {{ $forum['unidades'] === 1 ? 'unidade' : 'unidades' }}
                                    <span aria-hidden="true">·</span>
                                    {{ $forum['contatos'] }} {{ $forum['contatos'] === 1 ? 'contato' : 'contatos' }}
                                </p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Folha A4 da comarca (21/12/2026): peça própria, oculta na tela e
             impressa com a ficha de cada fórum na ordem do catálogo. Cada
             fórum abre um grupo que atravessa as duas colunas, com nome,
             endereço e os números do cartão; os blocos são os mesmos da ficha
             do local (inclusive os setores sem canal), em tabela, para o
             cabeçalho repetir na coluna em que o bloco continua. A moldura é a
             mesma do papel do app: cabeçalho de marca, olho em mono, título e
             números em Georgia, fios pretos e rodapé de página via @page. --}}
        <section class="ficha-impressao" aria-hidden="true">
            @php
                $blocos = $comarca['ficha'];
                $forunsComCanal = 0;
                $unidadesComCanal = 0;
                $contatosComCanal = 0;

                if ($canalImpressao !== null) {
                    // Recorte por canal na folha da comarca: mantém só os
                    // blocos e linhas do canal; o grupo de cada fórum fica no
                    // primeiro bloco que sobra, com as contas do recorte (as
                    // unidades com o canal e os contatos do canal). Fórum sem
                    // o canal não vira grupo vazio.
                    $porForum = [];

                    foreach ($comarca['ficha'] as $bloco) {
                        if ($bloco['grupo'] !== null) {
                            $porForum[] = ['grupo' => $bloco['grupo'], 'blocos' => []];
                        }

                        $contatos = array_values(array_filter(
                            $bloco['contatos'],
                            static fn (array $contato): bool => $contato['tipo'] === $canalImpressao['tipo'],
                        ));

                        if ($contatos === []) {
                            continue;
                        }

                        $porForum[array_key_last($porForum)]['blocos'][] = [
                            // O bloco direto do fórum deixa de ser "Contatos do
                            // fórum" e passa a nomear o canal, como na ficha
                            // do local ("Telefones do fórum").
                            'titulo' => $bloco['raiz'] === null
                                ? $canalImpressao['rotulo'].' do fórum'
                                : $bloco['titulo'],
                            'raiz' => $bloco['raiz'],
                            'contatos' => $contatos,
                        ];
                    }

                    $blocos = [];
                    $forunsComCanal = 0;
                    $unidadesComCanal = 0;
                    $contatosComCanal = 0;

                    foreach ($porForum as $forum) {
                        if ($forum['blocos'] === []) {
                            continue;
                        }

                        $raizes = array_unique(array_filter(array_column($forum['blocos'], 'raiz')));
                        $contatos = array_sum(array_map(
                            static fn (array $bloco): int => count($bloco['contatos']),
                            $forum['blocos'],
                        ));

                        $grupo = $forum['grupo'];
                        $grupo['unidades'] = count($raizes);
                        $grupo['contatos'] = $contatos;

                        foreach ($forum['blocos'] as $indice => $bloco) {
                            $bloco['grupo'] = $indice === 0 ? $grupo : null;
                            $blocos[] = $bloco;
                        }

                        $forunsComCanal++;
                        $unidadesComCanal += count($raizes);
                        $contatosComCanal += $contatos;
                    }
                }

                $totalFicha = 0;

                foreach ($blocos as $bloco) {
                    $totalFicha += count($bloco['contatos']);
                }

                $curta = count($blocos) <= 4 || ($totalFicha <= 14 && count($blocos) <= 8);

                $numerosFicha = [
                    [
                        'rotulo' => $canalImpressao !== null ? 'fóruns com '.$canalImpressao['plural'] : 'fóruns',
                        'valor' => $canalImpressao !== null ? $forunsComCanal : $comarca['numeros']['foruns'],
                    ],
                    [
                        'rotulo' => $canalImpressao !== null ? 'unidades com '.$canalImpressao['plural'] : 'unidades',
                        'valor' => $canalImpressao !== null ? $unidadesComCanal : $comarca['numeros']['unidades'],
                    ],
                    [
                        'rotulo' => $canalImpressao['plural'] ?? 'contatos',
                        'valor' => $canalImpressao !== null ? $contatosComCanal : $comarca['numeros']['contatos'],
                    ],
                ];
            @endphp

            <header class="ficha-topo">
                <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
                <span>{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</span>
            </header>

            <header class="ficha-cabeca">
                <div class="ficha-identidade">
                    <p class="ficha-olho">
                        Ficha A4 · Comarca{{ $canalImpressao !== null ? ' · '.$canalImpressao['rotulo'] : '' }}
                    </p>
                    <h2 class="ficha-titulo">{{ $comarca['nome'] }}</h2>
                    <p class="ficha-meta">
                        {{ $comarca['codigo_ibge'] ? 'comarca · IBGE '.$comarca['codigo_ibge'] : 'comarca' }}
                    </p>
                </div>

                <dl class="ficha-numeros">
                    @foreach ($numerosFicha as $numero)
                        <div>
                            <dt>{{ $numero['rotulo'] }}</dt>
                            <dd>{{ $numero['valor'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            </header>

            <div class="ficha-corpo{{ $curta ? ' ficha-corpo--curta' : '' }}">
                @include('partials.ficha-corpo', [
                    'blocos' => $blocos,
                    'canalImpressao' => $canalImpressao,
                    'vazio' => $canalImpressao !== null
                        ? 'Nenhum '.$canalImpressao['singular'].' nesta comarca.'
                        : 'Nenhum contato cadastrado nesta comarca.',
                ])
            </div>

            @include('partials.folha-margens', [
                'topo' => 'Ramal · '.$comarca['nome'].' · comarca'.($canalImpressao !== null ? ' · '.$canalImpressao['rotulo'] : ''),
            ])
        </section>

        <x-voltar-topo />
    </aside>
@endsection

@include('partials.pedido-impressao')
