@extends('layouts.consulta')

@section('titulo', 'Ramal · telefones úteis')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            rotulo="Mapa do Espírito Santo com as comarcas e os contatos"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. Os telefones úteis não pertencem a comarca e não aparecem no mapa: estão na lista do painel." />

    {{-- Telefones úteis (fatia 3, passo 5 da #75): lista curta, fora da
         hierarquia de comarcas. O painel segue o cabeçalho das outras telas de
         consulta — título, rótulo e ações (copiar link, imprimir, favoritar) —
         sem o "voltar": com "Úteis" no rail, a página é destino, não filha de
         Comarcas (15/12/2026). Os números ficam agrupados pelo serviço — o
         setor/local do número —, com o nome no cabeçalho do grupo e uma única
         estrela de favorito ao lado; cada número é a linha de contato do local
         da Sede: ícone em quadrado, valor em mono como título e a pílula
         "copiar" à direita. O número real é link `tel:`, com a cópia na pílula
         fora do link; o mascarado não disca, então o próprio valor é botão de
         copiar (aviso no toast) e a pílula repete a ação. Cada linha mantém a
         sua chave como âncora (`/uteis#UTL...`), que é para onde a busca
         aponta. --}}
    <aside class="painel-mapa painel-uteis" id="painel-mapa" aria-labelledby="painel-titulo">
        <header class="cabeca-uteis cabeca-topo">
            <div class="cabeca-titulo">
                <h1 id="painel-titulo">Telefones úteis</h1>
                <p class="painel-linha">Números de apoio ao atendimento. Não pertencem a uma comarca, por isso não têm disco no mapa.</p>
            </div>

            <div class="cabeca-acoes">
                <button type="button" class="botao-copiar botao-copia-link"
                        data-copiar="{{ route('uteis') }}"
                        aria-label="Copiar link de Telefones úteis"
                        title="Copiar link">
                    <x-icone nome="link" />
                    <span class="rotulo-copiar">copiar link</span>
                </button>

                <button type="button" class="botao-ficha" onclick="window.print()"
                        aria-label="Imprimir/Salvar PDF de Telefones úteis"
                        title="Imprimir/Salvar PDF">
                    <x-icone nome="impressora" />
                </button>

                <x-favorito chave="UTEIS" nome="Telefones úteis" />
            </div>
        </header>

        @if ($total === 0)
            <p class="local-vazio">Nenhum telefone útil cadastrado nesta base.</p>
        @else
            <section aria-labelledby="titulo-uteis">
                <h2 class="secao-titulo" id="titulo-uteis">
                    números
                    <span class="secao-conta">{{ $total }}</span>
                </h2>

                <ul class="lista-uteis">
                    @foreach ($grupos as $grupo)
                        {{-- O serviço é o local do número (um setor): o nome
                             vem uma vez no cabeçalho do grupo, com uma única
                             estrela, e os números ficam embaixo, cada um com
                             a sua pílula de copiar (15/12/2026, nona
                             rodada). Antes a estrela se repetia em cada linha
                             do mesmo serviço e lia como favorito do contato. --}}
                        <li class="grupo-util">
                            <div class="util-grupo-cabeca">
                                <h3 class="util-nome">{{ $grupo['nome'] }}</h3>
                                @if (count($grupo['itens']) > 1)
                                    <span class="util-grupo-conta">{{ count($grupo['itens']) }}</span>
                                @endif
                                <x-favorito :chave="$grupo['chave']" :nome="$grupo['nome']" />
                            </div>

                            <ul class="lista-uteis-itens">
                                @foreach ($grupo['itens'] as $item)
                                    <li class="linha-util" id="{{ $item['chave'] }}">
                                        <span class="contato-icone" aria-hidden="true"><x-icone nome="telefone" /></span>

                                        <span class="contato-texto">
                                            @if ($item['discavel'])
                                                <a class="contato-valor util-valor-link"
                                                   href="tel:{{ preg_replace('/[^0-9+]/', '', $item['valor']) }}">{{ $item['valor'] }}</a>
                                            @else
                                                <button class="contato-valor util-valor-copia" type="button"
                                                        data-copiar="{{ $item['valor'] }}"
                                                        data-aviso="Número copiado"
                                                        aria-label="Copiar {{ $item['valor'] }}"
                                                        title="Copiar número">{{ $item['valor'] }}</button>
                                            @endif

                                            @if ($item['vigencia'])
                                                <span class="util-fonte">{{ $item['vigencia']['fonte'] }} · desde {{ $item['vigencia']['desde'] }}</span>
                                            @endif
                                        </span>

                                        <button class="botao-copiar" type="button"
                                                data-copiar="{{ $item['valor'] }}"
                                                aria-label="Copiar {{ $item['nome'] }}: {{ $item['valor'] }}">
                                            <span class="rotulo-copiar">copiar</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Folha A4 de Telefones úteis (19/12/2026): peça própria, oculta na
             tela e impressa no lugar do painel — a mesma moldura das folhas
             de /listas (cabeçalho de marca com a data, olho em mono, título e
             contagem em Georgia, fio e rodapé com a nota), em papel branco e
             sem cor. O corpo mantém o agrupamento por serviço: um bloco por
             serviço, uma linha por número, a fonte à direita quando existe. --}}
        <section class="ficha-impressao ficha-uteis" aria-hidden="true">
            <header class="ficha-topo">
                <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
                <span>{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</span>
            </header>

            <header class="ficha-cabeca">
                <div class="ficha-identidade">
                    <p class="ficha-olho">Folha A4 · Telefones úteis</p>
                    <h2 class="ficha-titulo">Telefones úteis</h2>
                    <p class="ficha-meta">Números de apoio ao atendimento, fora da hierarquia de comarcas.</p>
                </div>

                <dl class="ficha-numeros">
                    <div>
                        <dt>serviços</dt>
                        <dd>{{ count($grupos) }}</dd>
                    </div>
                    <div>
                        <dt>números</dt>
                        <dd>{{ $total }}</dd>
                    </div>
                </dl>
            </header>

            @if ($total === 0)
                <p class="ficha-vazio">Nenhum telefone útil cadastrado nesta base.</p>
            @else
                <div class="ficha-corpo @if ($total <= 14 && count($grupos) <= 8) ficha-corpo--curta @endif">
                    @foreach ($grupos as $grupo)
                        <section class="ficha-bloco">
                            <h3 class="ficha-bloco-titulo">
                                <span class="ficha-bloco-nome">{{ $grupo['nome'] }}</span>
                                <span class="ficha-bloco-conta">{{ count($grupo['itens']) }}</span>
                            </h3>

                            <ul class="ficha-lista">
                                @foreach ($grupo['itens'] as $item)
                                    <li class="ficha-linha">
                                        <span class="ficha-valor">{{ $item['valor'] }}</span>
                                        @if ($item['vigencia'])
                                            <span class="ficha-canal">{{ $item['vigencia']['fonte'] }} · desde {{ $item['vigencia']['desde'] }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif

            @include('partials.folha-margens', ['topo' => 'Ramal · Telefones úteis'])
        </section>

        {{-- As folhas para imprimir saíram deste painel em 19/12/2026: viraram
             o destino "Listas" no rail (`/listas`), com a contagem de cada
             folha à vista. --}}
        <x-voltar-topo />
    </aside>
@endsection
