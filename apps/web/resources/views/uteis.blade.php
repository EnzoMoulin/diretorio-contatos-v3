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

    {{-- Telefones úteis (fatia 3, passo 5 da #75): lista curta e plana, fora da
         hierarquia de comarcas. Não é uma tela de detalhe: cada linha tem o
         valor, a cópia e, no celular, o discador — o resto é o mesmo painel das
         outras telas de consulta. --}}
    <aside class="painel-mapa painel-uteis" id="painel-mapa" aria-labelledby="painel-titulo">
        <x-voltar :href="route('inicio')" para="as comarcas" />

        <header class="cabeca-uteis">
            <p class="painel-olho">Espírito Santo</p>
            <h1 id="painel-titulo">Telefones úteis</h1>
            <p class="painel-linha">Números de apoio ao atendimento. Não pertencem a uma comarca, por isso não têm disco no mapa.</p>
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
                    @foreach ($uteis as $util)
                        <li class="linha-util" id="{{ $util['chave'] }}">
                            <span class="contato-icone" aria-hidden="true"><x-icone nome="telefone" /></span>

                            <span class="linha-texto">
                                <span class="linha-nome" title="{{ $util['nome'] }}">{{ $util['nome'] }}</span>
                                <span class="util-tipo">{{ $util['tipo'] }}</span>

                                @if ($util['vigencia'])
                                    <span class="util-fonte">{{ $util['vigencia']['fonte'] }} · desde {{ $util['vigencia']['desde'] }}</span>
                                @endif
                            </span>

                            <span class="util-fim">
                                <span class="util-valor">{{ $util['valor'] }}</span>

                                <span class="util-acoes">
                                    @if ($util['discavel'])
                                        <a class="botao-copiar so-celular"
                                           href="tel:{{ preg_replace('/[^0-9+]/', '', $util['valor']) }}"
                                           aria-label="Discar para {{ $util['nome'] }}">
                                            discar
                                        </a>
                                    @endif

                                    <button class="botao-copiar" type="button"
                                            data-copiar="{{ $util['valor'] }}"
                                            aria-label="Copiar {{ $util['nome'] }}">
                                        <span class="rotulo-copiar">copiar</span>
                                    </button>
                                </span>
                            </span>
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
