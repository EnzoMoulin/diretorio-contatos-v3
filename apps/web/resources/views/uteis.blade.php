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
         Comarcas (15/12/2026). A lista é a mesma do local da Sede: ícone em
         quadrado, valor em mono como título, o **nome do serviço** embaixo —
         sozinho, sem o prefixo "Telefone ·", que se repetia nas 11 linhas — e
         a pílula "copiar" à direita (15/12/2026). O número real é link `tel:`, com a
         cópia na pílula fora do link; o mascarado não disca, então o próprio
         valor é botão de copiar (aviso no toast) e a pílula repete a ação.
         Cada linha mantém a sua chave como âncora (`/uteis#UTL...`), que é
         para onde a busca aponta. --}}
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
                    @foreach ($itens as $item)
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

                                <span class="util-sub">
                                    <span class="contato-tipo util-nome">{{ $item['nome'] }}</span>

                                    {{-- A estrela é do serviço (o local), não do
                                         número: o mesmo nome em duas ou três linhas
                                         aponta para a mesma chave de grupo, e o
                                         `favoritos.js` sincroniza todas (15/12/2026). --}}
                                    <x-favorito :chave="$item['grupo']" :nome="$item['nome']" />
                                </span>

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
