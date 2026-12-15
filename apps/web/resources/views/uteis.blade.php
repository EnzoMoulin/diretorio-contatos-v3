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
         Comarcas (15/12/2026). O mesmo nome pode ter vários números (Escola de
         formação, Previdência (perícia)): as linhas são agrupadas por nome para
         o rótulo não se repetir, e cada número mantém a sua chave como âncora
         (a busca aponta para `/uteis#UTL...`). Número real é link `tel:` com a
         cópia fora do link; mascarado não disca, então o próprio valor é o
         botão de copiar, com aviso no toast (15/12/2026). --}}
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
                    @foreach ($grupos as $grupo)
                        <li class="linha-util">
                            <span class="contato-icone" aria-hidden="true"><x-icone nome="telefone" /></span>

                            <span class="linha-texto">
                                <span class="linha-nome" title="{{ $grupo['nome'] }}">{{ $grupo['nome'] }}</span>
                                <span class="util-tipo">{{ $grupo['tipo'] }}</span>
                            </span>

                            <span class="util-fim">
                                @foreach ($grupo['numeros'] as $numero)
                                    <span class="util-numero" id="{{ $numero['chave'] }}">
                                        @if ($numero['discavel'])
                                            <a class="util-valor util-valor-link"
                                               href="tel:{{ preg_replace('/[^0-9+]/', '', $numero['valor']) }}">{{ $numero['valor'] }}</a>

                                            <span class="util-acoes">
                                                <button class="botao-copiar" type="button"
                                                        data-copiar="{{ $numero['valor'] }}"
                                                        aria-label="Copiar {{ $grupo['nome'] }}: {{ $numero['valor'] }}">
                                                    <span class="rotulo-copiar">copiar</span>
                                                </button>
                                            </span>
                                        @else
                                            <button class="util-valor util-valor-link util-valor-copia" type="button"
                                                    data-copiar="{{ $numero['valor'] }}"
                                                    data-aviso="Número copiado"
                                                    aria-label="Copiar {{ $numero['valor'] }}"
                                                    title="Copiar número">{{ $numero['valor'] }}</button>
                                        @endif
                                    </span>

                                    @if ($numero['vigencia'])
                                        <span class="util-fonte">{{ $numero['vigencia']['fonte'] }} · desde {{ $numero['vigencia']['desde'] }}</span>
                                    @endif
                                @endforeach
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
