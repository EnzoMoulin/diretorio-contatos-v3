@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$local['nome'])
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    @php
        // Voltar segue o dono do nível, não o histórico: unidade volta para o
        // local dela (fórum ou Sede), fórum volta para a comarca — ou para as
        // comarcas quando a comarca tem um só fórum e não tem tela própria
        // (14/12). A Sede não tem painel anterior — é órgão próprio, fora de
        // Comarcas.
        $voltar = null;

        if ($local['forum']) {
            $voltar = [
                'url' => route('local', $local['forum']['chave']),
                'para' => ($local['comarca'] ? 'fórum' : 'sede').' · '.$local['forum']['nome'],
            ];
        } elseif ($local['comarca']) {
            $temPainel = $local['comarca']['foruns'] > 1;

            $voltar = [
                'url' => $temPainel ? route('comarca', $local['comarca']['chave']) : route('inicio'),
                'para' => $temPainel ? 'comarca · '.$local['comarca']['nome'] : 'as comarcas',
            ];
        }

        // Rótulo do dono (skill): a Sede fala "sede", nunca "estrutura central" —
        // vale para a tela e para a ficha impressa (19/12/2026).
        $meta = $local['forum']
            ? $local['rotulo'].' · '.$local['forum']['nome']
            : ($local['comarca'] ? $local['rotulo'].' · '.$local['comarca']['nome'] : 'sede');
    @endphp

    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :foco="$focoIbge"
            :foco-ponto="$focoPonto"
            rotulo="Mapa do Espírito Santo com {{ $local['comarca'] ? 'a comarca de '.$local['comarca']['nome'] : 'a sede' }}"
            descricao="{{ $local['comarca']
                ? 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com a comarca de '.$local['comarca']['nome'].' em foco. Os contatos de '.$local['nome'].' estão no painel.'
                : ($focoPonto
                    ? 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com a sede em foco no ponto dela. Os contatos de '.$local['nome'].' estão no painel.'
                    : 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. A sede não tem polígono nem coordenada: o mapa fica no estado inteiro. Os contatos de '.$local['nome'].' estão no painel.') }}" />

    {{-- Página do local (fatia 3, passo 1 da #75): fórum, sede e unidade na mesma rota. O setor não tem tela — a chave dele chega aqui
         como 302 com âncora, e a seção abre destacada. O painel tem link dentro
         (trilha, unidades, cópia), então não precisa do `tabindex="0"` que o
         painel da comarca carrega para o teclado alcançar a rolagem. --}}
    <aside class="painel-mapa painel-local" id="painel-mapa" aria-labelledby="painel-titulo">
        @if ($voltar)
            <x-voltar :href="$voltar['url']" :para="$voltar['para']" />
        @endif

        {{-- A Sede não pertence a Comarcas: o primeiro elo só existe quando o
             local tem comarca. A Sede em si não tem trilha (só ela própria);
             a unidade da Sede mostra só o elo da Sede. --}}
        @if ($local['comarca'] || $local['forum'])
            <nav class="trilha" aria-label="Você está em">
                <ol>
                    @if ($local['comarca'])
                        <li><a href="{{ route('inicio') }}">Comarcas</a></li>
                        <li>
                            @if ($local['comarca']['foruns'] > 1)
                                <a href="{{ route('comarca', $local['comarca']['chave']) }}">{{ $local['comarca']['nome'] }}</a>
                            @else
                                <span class="trilha-texto">{{ $local['comarca']['nome'] }}</span>
                            @endif
                        </li>
                    @endif

                    @if ($local['forum'])
                        <li><a href="{{ route('local', $local['forum']['chave']) }}">{{ $local['forum']['nome'] }}</a></li>
                    @endif
                </ol>
            </nav>
        @endif

        <header class="cabeca-local{{ $voltar ? '' : ' cabeca-topo' }}">
            {{-- Ordem do dono (15/12, noite): título → rótulo do local → ações →
                 números. Título e rótulo ficam na coluna da esquerda; as ações
                 dividem a linha do título quando cabem ao lado (flex-wrap) e,
                 quando o nome é longo, descem para abaixo do rótulo,
                 alinhadas à direita. --}}
            <div class="cabeca-titulo">
                <h1 id="painel-titulo">{{ $local['nome'] }}</h1>

                <p class="local-meta">{{ $meta }}</p>
            </div>

            <div class="cabeca-acoes">
                <button type="button" class="botao-copiar botao-copia-link"
                        data-copiar="{{ route('local', $local['chave']) }}"
                        aria-label="Copiar link de {{ $local['nome'] }}"
                        title="Copiar link">
                    <x-icone nome="link" />
                    <span class="rotulo-copiar">copiar link</span>
                </button>

                {{-- A ficha A4 sai inteira para qualquer nível do local:
                     unidade com todos os setores abertos; fórum e Sede com
                     os contatos e todas as unidades e setores da árvore. --}}
                <button type="button" class="botao-ficha" onclick="window.print()"
                        aria-label="Imprimir/Salvar PDF de {{ $local['nome'] }}"
                        title="Imprimir/Salvar PDF">
                    <x-icone nome="impressora" />
                </button>

                <x-favorito :chave="$local['chave']" :nome="$local['nome']" />
            </div>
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
            {{-- Os contatos do próprio local recolhem como um setor: o cabeçalho
                 inteiro é o botão (44 px), a seta gira e a contagem fica à vista
                 (recolher esconde as linhas, nunca a seção nem a contagem). Sem
                 JS o bloco aparece aberto: o `x-show` é leitura, não regra. --}}
            <section class="bloco-contatos bloco-recolhivel" id="contatos" aria-labelledby="titulo-contatos"
                     x-data="{ aberto: true }">
                <h2 class="secao-titulo" id="titulo-contatos">
                    <button class="secao-botao" type="button"
                            aria-expanded="true"
                            :aria-expanded="aberto ? 'true' : 'false'"
                            aria-controls="contatos-lista"
                            @click="aberto = !aberto">
                        <span class="secao-nome">
                            {{ $local['tipo'] === 'unidade'
                                ? 'contatos da unidade'
                                : ($local['rotulo'] === 'fórum'
                                    ? 'contatos do fórum'
                                    : ($local['rotulo'] === 'sede' ? 'contatos da sede' : 'contatos do local')) }}
                        </span>
                        <span class="secao-conta">{{ count($local['contatos']) }}</span>
                        <span class="secao-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                    </button>
                </h2>

                <div class="secao-corpo" id="contatos-lista" x-show="aberto">
                    <ul class="lista-contatos">
                        @foreach ($local['contatos'] as $contato)
                            <x-linha-contato :contato="$contato" />
                        @endforeach
                    </ul>
                </div>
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

                            {{-- A estrela é do setor (nó), ao lado do cabeçalho
                                 recolhível e nunca dentro dele: recolher não
                                 pode esconder o favorito. --}}
                            <x-favorito :chave="$setor['chave']" :nome="$setor['nome']" />
                        </h3>

                        <div class="setor-corpo" id="setor-{{ $setor['chave'] }}" x-show="aberto('{{ $setor['chave'] }}')">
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

                @if ($muitos)
                    {{-- O corte (>8 setores) vira uma linha no formato das unidades,
                         depois dos três visíveis: diz quantos ficam de fora e gira a
                         seta. `x-cloak` esconde o controle sem JS — aí todos os
                         setores já aparecem e o botão não teria o que fazer. --}}
                    <div class="ver-todos-caixa" x-cloak>
                        <button class="ver-todos" type="button"
                                aria-expanded="false"
                                :aria-expanded="tudo ? 'true' : 'false'"
                                @click="tudo = !tudo">
                            <span class="ver-todos-texto"
                                  x-text="tudo ? 'mostrar os 3 primeiros' : 'ver os outros {{ count($local['setores']) - 3 }} setores'">ver os outros {{ count($local['setores']) - 3 }} setores</span>
                            <span class="ver-todos-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                        </button>
                    </div>
                @endif
            </section>
        @endif

        @if (! $local['contatos'] && ! $local['unidades'] && ! $local['setores'])
            <p class="local-vazio">
                Nenhum contato cadastrado {{ $local['tipo'] === 'unidade' ? 'nesta unidade' : 'neste local' }}.
            </p>
        @endif

        <x-folhas :params="$local['tipo'] === 'unidade' ? ['no' => $local['chave']] : ['local' => $local['chave']]" />

        {{-- Ficha A4 (fatia 3, passo 4 da #75; fórum e Sede em 14/12): peça
             própria, oculta na tela e impressa inteira — todos os setores
             abertos, inclusive os recolhidos e os sem canal. No papel o tipo
             vai à direita do valor, como no catálogo; na tela é o contrário.
             A moldura é a das folhas de /listas (19/12/2026): cabeçalho de
             marca com a data, olho em mono, título e contagem em Georgia, fio
             e rodapé com a nota — papel branco, sem cor. O corpo continua em
             blocos: a ficha não vira tabela. --}}
        <section class="ficha-impressao" aria-hidden="true">
            <header class="ficha-topo">
                <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
                <span>{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</span>
            </header>

            <header class="ficha-cabeca">
                <div class="ficha-identidade">
                    <p class="ficha-olho">
                        @if ($local['tipo'] === 'unidade')
                            Ficha A4 · Unidade
                        @elseif ($local['rotulo'] === 'fórum')
                            Ficha A4 · Fórum
                        @else
                            Ficha A4 · Sede
                        @endif
                    </p>
                    <h2 class="ficha-titulo">{{ $local['nome'] }}</h2>
                    <p class="ficha-meta">{{ $meta }}</p>
                    @if ($local['endereco'] !== '')
                        <p class="ficha-endereco">
                            {{ $local['endereco'] }}@if ($local['cep'] !== '') · CEP {{ $local['cep'] }}@endif
                        </p>
                    @endif
                </div>

                <dl class="ficha-numeros">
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
                        <dd>{{ $local['numeros']['contatos'] }}</dd>
                    </div>
                </dl>
            </header>

            @php
                // Setor homogêneo sobe o tipo para o título e não repete em
                // cada linha (plano §5.5); setor misto mantém o tipo ao lado
                // do valor. Bloco sem contato não tem tipo.
                $tipoUnico = static function (array $contatos): ?string {
                    $tipos = [];

                    foreach ($contatos as $contato) {
                        $tipos[$contato['tipo']] = true;
                    }

                    return count($tipos) === 1 ? (string) array_key_first($tipos) : null;
                };

                $blocos = [];

                if ($local['tipo'] === 'unidade') {
                    if ($local['contatos']) {
                        $blocos[] = [
                            'titulo' => 'Contatos da unidade',
                            'contatos' => $local['contatos'],
                            'tipo' => $tipoUnico($local['contatos']),
                        ];
                    }

                    foreach ($local['setores'] as $setor) {
                        $blocos[] = [
                            'titulo' => $setor['nome'],
                            'contatos' => $setor['contatos'],
                            'tipo' => $tipoUnico($setor['contatos']),
                        ];
                    }
                } else {
                    foreach ($local['ficha'] as $bloco) {
                        $blocos[] = [
                            'titulo' => $bloco['titulo'],
                            'contatos' => $bloco['contatos'],
                            'tipo' => $tipoUnico($bloco['contatos']),
                        ];
                    }
                }
            @endphp

            <div class="ficha-corpo @if (count($blocos) <= 4) ficha-corpo--curta @endif">
                @foreach ($blocos as $bloco)
                    <section class="ficha-bloco">
                        <h3 class="ficha-bloco-titulo">
                            <span class="ficha-bloco-nome">
                                {{ $bloco['titulo'] }}
                                @if ($bloco['tipo'] !== null)<em>{{ $bloco['tipo'] }}</em>@endif
                            </span>
                            <span class="ficha-bloco-conta">{{ count($bloco['contatos']) }}</span>
                        </h3>

                        @if ($bloco['contatos'])
                            <ul class="ficha-lista">
                                @foreach ($bloco['contatos'] as $contato)
                                    @php
                                        // E-mail e valor comprido ganham a linha
                                        // inteira: em duas colunas de 78 mm o
                                        // endereço não cabe ao lado do rótulo.
                                        $larga = $contato['tipo'] === 'E-mail' || mb_strlen($contato['valor']) > 32;
                                    @endphp
                                    <li class="ficha-linha @if ($larga) ficha-linha--larga @endif">
                                        <span class="ficha-valor">{{ $contato['valor'] }}</span>
                                        <span class="ficha-canal">
                                            @if ($bloco['tipo'] === null)
                                                {{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif
                                            @else
                                                {{ $contato['descricao'] }}
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="ficha-vazio">sem canal cadastrado</p>
                        @endif
                    </section>
                @endforeach
            </div>

            <footer class="ficha-pe">
                Ramal · Contatos do Judiciário do Espírito Santo · Demonstração — dados fictícios · {{ $local['nome'] }} · impresso em {{ now()->timezone('America/Sao_Paulo')->format('d/m/Y H:i') }}
            </footer>
        </section>

        <x-voltar-topo />
    </aside>
@endsection
