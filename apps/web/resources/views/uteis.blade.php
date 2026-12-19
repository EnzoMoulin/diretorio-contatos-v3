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

        {{-- Folhas para imprimir (18/12/2026): as telas de Telefones/WhatsApp/
             E-mails e do índice de ramais saíram do rail, mas as folhas A4
             ficaram — é o formato em que esse conteúdo sempre serviu. O bloco
             mora aqui porque /uteis é a página de apoio das listas impressas;
             some na impressão da própria página. --}}
        <section class="folhas-impressas" id="folhas" aria-labelledby="titulo-folhas">
            <h2 class="secao-titulo" id="titulo-folhas">
                folhas para imprimir
                <span class="secao-conta">4</span>
            </h2>
            <p class="folhas-nota">A folha A4 de cada listagem — abre sem os controles da tela, pronta para imprimir ou salvar em PDF.</p>
            <ul class="lista-folhas">
                <li>
                    <a class="folha-item" href="{{ route('canal.telefones.impressao') }}">
                        <span class="folha-icone" aria-hidden="true"><x-icone nome="telefone" /></span>
                        <span class="folha-nome">Telefones</span>
                        <span class="folha-meta">folha A4</span>
                    </a>
                </li>
                <li>
                    <a class="folha-item" href="{{ route('canal.whatsapp.impressao') }}">
                        <span class="folha-icone" aria-hidden="true"><x-icone nome="whatsapp" /></span>
                        <span class="folha-nome">WhatsApp</span>
                        <span class="folha-meta">folha A4</span>
                    </a>
                </li>
                <li>
                    <a class="folha-item" href="{{ route('canal.emails.impressao') }}">
                        <span class="folha-icone" aria-hidden="true"><x-icone nome="email" /></span>
                        <span class="folha-nome">E-mails</span>
                        <span class="folha-meta">folha A4</span>
                    </a>
                </li>
                <li>
                    <a class="folha-item" href="{{ route('ramais.impressao') }}">
                        <span class="folha-icone" aria-hidden="true"><x-icone nome="ramais" /></span>
                        <span class="folha-nome">Índice de ramais</span>
                        <span class="folha-meta">folha A4</span>
                    </a>
                </li>
            </ul>
        </section>

        <x-voltar-topo />
    </aside>
@endsection

@push('estilos')
<style>
    .folhas-impressas {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-top: 4px;
        padding-top: 14px;
        border-top: 1px solid var(--rule);
    }

    .folhas-nota {
        margin: 0 0 2px;
        font-size: 12px;
        line-height: 1.45;
        color: var(--text-muted);
    }

    .lista-folhas {
        display: flex;
        flex-direction: column;
        gap: 6px;
        margin: 0;
        padding: 0;
        list-style: none;
    }

    .folha-item {
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 44px;
        padding: 8px 10px;
        border: 1px solid var(--rule);
        border-radius: 10px;
        background: var(--bg);
        color: var(--text);
        text-decoration: none;
    }

    .folha-item:hover {
        border-color: var(--control-border);
        background: var(--surface);
    }

    .folha-icone {
        display: grid;
        flex: none;
        place-items: center;
        width: 28px;
        height: 28px;
        border: 1px solid color-mix(in srgb, var(--accent) 18%, transparent);
        border-radius: 8px;
        background: color-mix(in srgb, var(--accent) 6%, transparent);
        color: var(--accent);
    }

    .folha-icone svg { width: 14px; height: 14px; }

    .folha-nome { flex: 1; font-size: 13.5px; }

    .folha-meta {
        font-family: var(--fonte-mono);
        font-size: 9.5px;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--text-muted);
        white-space: nowrap;
    }

    @media print {
        .folhas-impressas { display: none !important; }
    }
</style>
@endpush
