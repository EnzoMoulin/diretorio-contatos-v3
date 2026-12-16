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

            @if ($semFonte)
                <p class="uteis-nota">
                    Nenhum destes números tem documento de origem — sem selo de procedência.
                </p>
            @endif

            @if ($mascarados > 0)
                <p class="uteis-nota">
                    {{ $mascarados }} {{ $mascarados === 1 ? 'número mascarado' : 'números mascarados' }}
                    na demonstração: o X não disca.
                </p>
            @endif
        @endif

        <x-voltar-topo />
    </aside>
@endsection
