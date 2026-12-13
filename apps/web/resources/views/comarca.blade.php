@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$comarca['nome'])
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :foco="$focoIbge"
            :foco-ponto="$focoPonto"
            rotulo="Mapa do Espírito Santo com a comarca de {{ $comarca['nome'] }}"
            descricao="{{ $comarca['sede']
                ? ($focoPonto
                    ? 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com a Sede Administrativa em foco no ponto dela. O ponto é a sede do tribunal; as unidades e os contatos estão no painel.'
                    : 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. A estrutura central não tem polígono nem coordenada: o mapa fica no estado inteiro. As unidades e os contatos dela estão no painel.')
                : 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com o município de '.$comarca['nome'].' destacado. Os fóruns e os números da comarca estão no painel.' }}" />

    {{-- Painel da comarca (fatia 2, passo 4 da #75): cabeçalho, os três números
         e a lista de fóruns. O cartão do fórum abre a página do local
         (/local/{chave}, passo 1 da fatia 3); a Sede também desce para as
         unidades dela. O painel rola e na Sede só há links — o teclado alcança
         a rolagem pelos próprios links, então não precisa do `tabindex="0"`. --}}
    <aside class="painel-mapa painel-comarca" aria-labelledby="painel-titulo">
        <header class="cabeca-comarca">
            <p class="painel-olho">{{ $comarca['sede'] ? 'estrutura central' : 'comarca' }}</p>
            <h1 id="painel-titulo">{{ $comarca['nome'] }}</h1>
            <p class="comarca-chave">
                @if ($comarca['codigo_ibge'])
                    IBGE {{ $comarca['codigo_ibge'] }}
                @elseif ($focoPonto)
                    sem polígono no mapa · com ponto no mapa
                @else
                    sem polígono no mapa · contatos da administração central
                @endif
            </p>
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

        @if ($comarca['sede'])
            <section class="bloco-comarca" aria-labelledby="titulo-unidades">
                <h2 class="secao-titulo" id="titulo-unidades">unidades</h2>

                <ul class="lista-unidades">
                    @if ($comarca['contatos_sem_no'] > 0)
                        {{-- Contatos sem unidade não têm página própria: a linha leva
                             à seção deles na página do local — sem isso o painel
                             anuncia um número que não se abre em lugar nenhum. --}}
                        <li>
                            <a class="linha-comarca" href="{{ route('local', $comarca['chave']) }}#contatos">
                                <span class="linha-texto">
                                    <span class="linha-nome">Sem unidade</span>
                                    <span class="linha-meta">contatos do próprio local</span>
                                </span>
                                <span class="linha-contagem">
                                    <span class="sr-only">contatos: </span>{{ $comarca['contatos_sem_no'] }}
                                </span>
                                <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                    @endif

                    @foreach ($comarca['unidades'] as $unidade)
                        <li>
                            <a class="linha-comarca" href="{{ route('local', $unidade['chave']) }}">
                                <span class="linha-texto">
                                    <span class="linha-nome">{{ $unidade['nome'] }}</span>
                                </span>
                                <span class="linha-contagem">
                                    <span class="sr-only">contatos: </span>{{ $unidade['contatos'] }}
                                </span>
                                <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </aside>
@endsection
