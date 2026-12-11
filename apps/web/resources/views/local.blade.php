@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$local['nome'])
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :legenda="$legenda"
            :foco="$focoIbge"
            rotulo="Mapa do Espírito Santo com {{ $local['comarca'] ? 'a comarca de '.$local['comarca']['nome'] : 'a estrutura central' }}"
            descricao="{{ $local['comarca']
                ? 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com a comarca de '.$local['comarca']['nome'].' em foco. Os contatos de '.$local['nome'].' estão no painel.'
                : 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. A estrutura central não tem polígono: o mapa fica no estado inteiro. Os contatos de '.$local['nome'].' estão no painel.' }}" />

    {{-- Página do local (fatia 3, passo 1 da #75): fórum, estrutura central e
         unidade na mesma rota. O setor não tem tela — a chave dele chega aqui
         como 302 com âncora, e a seção abre destacada. O painel tem link dentro
         (trilha, unidades, cópia), então não precisa do `tabindex="0"` que o
         painel da comarca carrega para o teclado alcançar a rolagem. --}}
    <aside class="painel-mapa painel-local" aria-labelledby="painel-titulo">
        <nav class="trilha" aria-label="Você está em">
            <ol>
                <li><a href="{{ route('inicio') }}">Comarcas</a></li>

                @if ($local['comarca'])
                    <li><a href="{{ route('comarca', $local['comarca']['chave']) }}">{{ $local['comarca']['nome'] }}</a></li>
                @endif

                @if ($local['forum'])
                    <li><a href="{{ route('local', $local['forum']['chave']) }}">{{ $local['forum']['nome'] }}</a></li>
                @endif
            </ol>
        </nav>

        <header class="cabeca-local">
            <p class="painel-olho">
                {{ $local['rotulo'] }}@if ($local['comarca']) · {{ $local['comarca']['nome'] }}@endif
            </p>
            <h1 id="painel-titulo">{{ $local['nome'] }}</h1>
            <p class="local-meta">
                {{ $local['chave'] }}@if ($local['forum'])<span aria-hidden="true"> · </span>{{ $local['forum']['nome'] }}@endif
            </p>
        </header>

        <dl class="numeros-mapa">
            @if ($local['tipo'] === 'unidade')
                <div>
                    <dt>setores</dt>
                    <dd>{{ $local['numeros']['setores'] }}</dd>
                </div>
            @else
                <div>
                    <dt>unidades</dt>
                    <dd>{{ $local['numeros']['unidades'] }}</dd>
                </div>
            @endif

            <div>
                <dt>contatos</dt>
                <dd>{{ number_format($local['numeros']['contatos'], 0, ',', '.') }}</dd>
            </div>
        </dl>

        @if ($local['endereco'] !== '' || $local['email'] !== '')
            <div class="bloco-local">
                @if ($local['endereco'] !== '')
                    <p class="local-endereco">
                        {{ $local['endereco'] }}@if ($local['cep'] !== '')<span class="local-cep">CEP {{ $local['cep'] }}</span>@endif
                    </p>

                    <div class="acoes-local">
                        <a class="acao-local" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode(trim($local['endereco'].' '.$local['cep'])) }}"
                           target="_blank" rel="noopener">
                            <x-icone nome="externo" />
                            Google Maps<span class="sr-only"> (abre em nova aba)</span>
                        </a>

                        <button class="botao-copiar" type="button"
                                data-copiar="{{ trim($local['endereco'].' '.$local['cep']) }}"
                                aria-label="Copiar endereço de {{ $local['nome'] }}">
                            <span class="rotulo-copiar">copiar</span>
                        </button>
                    </div>
                @endif

                @if ($local['email'] !== '')
                    <p class="local-email">
                        <a href="mailto:{{ $local['email'] }}">{{ $local['email'] }}</a>
                        <button class="botao-copiar" type="button" data-copiar="{{ $local['email'] }}"
                                aria-label="Copiar e-mail de {{ $local['nome'] }}">
                            <span class="rotulo-copiar">copiar</span>
                        </button>
                    </p>
                @endif
            </div>
        @endif

        @if ($local['contatos'])
            <section class="bloco-contatos" aria-labelledby="titulo-contatos">
                <h2 class="secao-titulo" id="titulo-contatos">
                    {{ $local['tipo'] === 'unidade' ? 'contatos da unidade' : 'contatos do local' }}
                    <span class="secao-conta">{{ count($local['contatos']) }}</span>
                </h2>

                <ul class="lista-contatos">
                    @foreach ($local['contatos'] as $contato)
                        <x-linha-contato :contato="$contato" />
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($local['unidades'])
            <section class="bloco-comarca" aria-labelledby="titulo-unidades">
                <h2 class="secao-titulo" id="titulo-unidades">
                    unidades
                    <span class="secao-conta">{{ count($local['unidades']) }}</span>
                </h2>

                <ul class="lista-unidades">
                    @foreach ($local['unidades'] as $unidade)
                        <li>
                            <a class="linha-comarca" href="{{ route('local', $unidade['chave']) }}">
                                <span class="linha-texto">
                                    <span class="linha-nome">{{ $unidade['nome'] }}</span>
                                    <span class="linha-meta">
                                        {{ $unidade['nos'] }} {{ $unidade['nos'] === 1 ? 'setor' : 'setores' }}
                                    </span>
                                </span>
                                <span class="linha-contagem"><span class="sr-only">contatos: </span>{{ $unidade['contatos'] }}</span>
                                <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($local['setores'])
            @php $muitos = count($local['setores']) > 8; @endphp

            {{-- >8 setores abre com os três primeiros (plano §5.6). Sem JS todos
                 aparecem: o `x-show` é enfeite de leitura, não regra de dado. --}}
            <section class="bloco-setores" aria-labelledby="titulo-setores"
                     x-data="{
                        tudo: false,
                        fechados: [],
                        visivel(indice) { return this.tudo || indice < 3; },
                        aberto(chave) { return !this.fechados.includes(chave); },
                        alternar(chave) {
                            this.aberto(chave)
                                ? this.fechados.push(chave)
                                : this.fechados = this.fechados.filter((c) => c !== chave);
                        },
                     }"
                     x-init="const alvo = location.hash.length > 1 ? document.getElementById(location.hash.slice(1)) : null;
                        if (alvo) {
                            tudo = true;
                            $nextTick(() => alvo.scrollIntoView({ block: 'start' }));
                        }">
                <h2 class="secao-titulo" id="titulo-setores">
                    setores
                    <span class="secao-conta">{{ count($local['setores']) }}</span>
                </h2>

                @if ($muitos)
                    <button class="ver-todos" type="button" @click="tudo = !tudo"
                            :aria-expanded="tudo ? 'true' : 'false'"
                            x-text="tudo ? 'ver os três primeiros' : 'ver os {{ count($local['setores']) }} setores'">ver os {{ count($local['setores']) }} setores</button>
                @endif

                @foreach ($local['setores'] as $indice => $setor)
                    <section class="setor" id="{{ $setor['chave'] }}" @if ($muitos) x-show="visivel({{ $indice }})" @endif>
                        <h3 class="setor-titulo">
                            <button class="setor-botao" type="button"
                                    @click="alternar('{{ $setor['chave'] }}')"
                                    :aria-expanded="aberto('{{ $setor['chave'] }}') ? 'true' : 'false'"
                                    aria-controls="setor-{{ $setor['chave'] }}">
                                <span class="setor-nome">{{ $setor['nome'] }}</span>
                                <span class="setor-conta">{{ count($setor['contatos']) }}</span>
                                <span class="setor-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </button>
                        </h3>

                        <div class="setor-corpo" id="setor-{{ $setor['chave'] }}">
                            @if ($setor['contatos'])
                                <ul class="lista-contatos">
                                    @foreach ($setor['contatos'] as $contato)
                                        <x-linha-contato :contato="$contato" />
                                    @endforeach
                                </ul>
                            @else
                                <p class="setor-vazio">sem canal cadastrado</p>
                            @endif
                        </div>
                    </section>
                @endforeach
            </section>
        @endif

        @if (! $local['contatos'] && ! $local['unidades'] && ! $local['setores'])
            <p class="local-vazio">
                Nenhum contato cadastrado {{ $local['tipo'] === 'unidade' ? 'nesta unidade' : 'neste local' }}.
            </p>
        @endif
    </aside>
@endsection
