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

                {{-- A folha A4 da comarca sai inteira em um clique, como a do
                     local e a de Úteis: os fóruns, com as unidades e os
                     contatos agregados, na ordem do catálogo (21/12/2026). --}}
                <button type="button" class="botao-ficha" onclick="window.print()"
                        aria-label="Imprimir/Salvar PDF da comarca de {{ $comarca['nome'] }}"
                        title="Imprimir/Salvar PDF">
                    <x-icone nome="impressora" />
                </button>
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
                $totalFicha = 0;

                foreach ($blocos as $bloco) {
                    $totalFicha += count($bloco['contatos']);
                }

                $curta = count($blocos) <= 4 || ($totalFicha <= 14 && count($blocos) <= 8);
            @endphp

            <header class="ficha-topo">
                <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
                <span>{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</span>
            </header>

            <header class="ficha-cabeca">
                <div class="ficha-identidade">
                    <p class="ficha-olho">Ficha A4 · Comarca</p>
                    <h2 class="ficha-titulo">{{ $comarca['nome'] }}</h2>
                    <p class="ficha-meta">
                        {{ $comarca['codigo_ibge'] ? 'comarca · IBGE '.$comarca['codigo_ibge'] : 'comarca' }}
                    </p>
                </div>

                <dl class="ficha-numeros">
                    <div>
                        <dt>fóruns</dt>
                        <dd>{{ $comarca['numeros']['foruns'] }}</dd>
                    </div>
                    <div>
                        <dt>unidades</dt>
                        <dd>{{ $comarca['numeros']['unidades'] }}</dd>
                    </div>
                    <div>
                        <dt>contatos</dt>
                        <dd>{{ $comarca['numeros']['contatos'] }}</dd>
                    </div>
                </dl>
            </header>

            <div class="ficha-corpo{{ $curta ? ' ficha-corpo--curta' : '' }}">
                @include('partials.ficha-corpo', [
                    'blocos' => $blocos,
                    'canalImpressao' => null,
                    'vazio' => 'Nenhum contato cadastrado nesta comarca.',
                ])
            </div>

            @include('partials.folha-margens', ['topo' => 'Ramal · '.$comarca['nome'].' · comarca'])
        </section>

        <x-voltar-topo />
    </aside>
@endsection
