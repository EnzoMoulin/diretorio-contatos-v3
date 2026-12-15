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
         hierarquia de comarcas. O painel segue o cabeçalho das outras telas de
         consulta — título, rótulo e ações (copiar link, imprimir, favoritar) —
         sem o "voltar": com "Úteis" no rail, a página é destino, não filha de
         Comarcas (15/12/2026). Cada número real é link `tel:` como nas listas
         por canal; a cópia fica fora do link para o toque não copiar quando
         quer ligar. --}}
    <aside class="painel-mapa painel-uteis" id="painel-mapa" aria-labelledby="painel-titulo">
        <header class="cabeca-uteis">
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
                                @if ($util['discavel'])
                                    <a class="util-valor util-valor-link"
                                       href="tel:{{ preg_replace('/[^0-9+]/', '', $util['valor']) }}">{{ $util['valor'] }}</a>
                                @else
                                    <span class="util-valor">{{ $util['valor'] }}</span>
                                @endif

                                <span class="util-acoes">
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
