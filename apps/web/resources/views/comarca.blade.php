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

        <x-folhas :params="['comarca' => $comarca['chave']]" />

        <x-voltar-topo />
    </aside>
@endsection
