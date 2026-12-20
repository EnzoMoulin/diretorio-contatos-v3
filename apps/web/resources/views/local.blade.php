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

                {{-- A ficha A4 sai inteira ou só o canal escolhido, sempre no
                     escopo do local em que a pessoa está. O botão continua
                     imprimindo tudo em um clique (o caso comum, como antes);
                     a seta ao lado abre o menu de canais existentes, recortam
                     a mesma ficha e levam `?imprimir=` — a página abre a
                     impressão ao carregar, sem nova tela. "Todos os canais"
                     no menu faz o mesmo caminho do botão principal. --}}
                <div class="imprimir-dividido">
                    <button type="button" class="botao-ficha" onclick="window.print()"
                            aria-label="Imprimir/Salvar PDF de {{ $local['nome'] }}"
                            title="Imprimir/Salvar PDF (todos os canais)">
                        <x-icone nome="impressora" />
                    </button>

                    <details class="menu-impressao" data-menu-impressao>
                        <summary class="botao-ficha"
                                 aria-label="Escolher canal para imprimir de {{ $local['nome'] }}"
                                 title="Imprimir só um canal">
                            <x-icone nome="chevron" />
                        </summary>

                        <div class="menu-impressao-painel">
                            <p class="menu-impressao-titulo">Imprimir/Salvar PDF</p>

                            <a class="menu-impressao-item" href="{{ route('local', $local['chave']) }}?imprimir=todos">
                                <span class="menu-impressao-icone" aria-hidden="true"><x-icone nome="listas" /></span>
                                <span class="menu-impressao-nome">Todos os canais</span>
                                <span class="menu-impressao-conta">{{ number_format($local['numeros']['contatos'], 0, ',', '.') }}</span>
                            </a>

                            @foreach ($canaisImpressao as $slug => $canal)
                                <a class="menu-impressao-item" href="{{ route('local', $local['chave']) }}?imprimir={{ $slug }}">
                                    <span class="menu-impressao-icone" aria-hidden="true"><x-icone :nome="$canal['icone']" /></span>
                                    <span class="menu-impressao-nome">{{ $canal['rotulo'] }}</span>
                                    <span class="menu-impressao-conta">{{ number_format($canal['total'], 0, ',', '.') }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
                </div>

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

        {{-- Ficha A4 (fatia 3, passo 4 da #75; fórum e Sede em 14/12): peça
             própria, oculta na tela e impressa inteira — todos os setores
             abertos, inclusive os recolhidos e os sem canal. No papel o tipo
             vai à direita do valor, como no catálogo; na tela é o contrário.
             A moldura é a do papel do app (19/12/2026): cabeçalho de marca
             com a data, olho em mono, título e contagem em Georgia, fio e
             rodapé com a nota — papel branco, sem cor. O corpo continua em
             blocos: a ficha não vira tabela. Com `?imprimir=canal` a mesma
             ficha sai filtrada: só os blocos e linhas daquele canal, sem os
             vazios e com o canal no título e no rodapé; o primeiro número do
             cabeçalho conta os locais com o canal, não o total do local. Na
             ficha inteira ele também conta os locais: as unidades/setores mais
             o bloco direto do próprio local, quando existe, com o rótulo
             "locais". Se o recorte é de um canal e o local tem contatos
             diretos, esse bloco leva o nome do canal ("Telefones do fórum",
             "Ramais da unidade"). Todo bloco de ramal imprime o número à
             esquerda, como os demais valores. --}}
        <section class="ficha-impressao" aria-hidden="true">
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
                            'raiz' => null,
                            'contatos' => $local['contatos'],
                            'tipo' => $tipoUnico($local['contatos']),
                        ];
                    }

                    foreach ($local['setores'] as $setor) {
                        $blocos[] = [
                            'titulo' => $setor['nome'],
                            'raiz' => $setor['chave'],
                            'contatos' => $setor['contatos'],
                            'tipo' => $tipoUnico($setor['contatos']),
                        ];
                    }
                } else {
                    foreach ($local['ficha'] as $bloco) {
                        $blocos[] = [
                            'titulo' => $bloco['titulo'],
                            'raiz' => $bloco['raiz'] ?? null,
                            'contatos' => $bloco['contatos'],
                            'tipo' => $tipoUnico($bloco['contatos']),
                        ];
                    }
                }

                if ($canalImpressao !== null) {
                    $deLocal = $local['tipo'] === 'unidade'
                        ? 'da unidade'
                        : ($local['rotulo'] === 'fórum' ? 'do fórum' : 'da sede');

                    $blocos = array_values(array_filter(array_map(
                        static function (array $bloco) use ($canalImpressao, $tipoUnico, $deLocal): array {
                            $contatos = array_values(array_filter(
                                $bloco['contatos'],
                                static fn (array $contato): bool => $contato['tipo'] === $canalImpressao['tipo'],
                            ));

                            return [
                                // No recorte, o bloco direto do local deixa de
                                // ser "Contatos da(o) ..." e passa a nomear o
                                // canal ("Telefones do fórum", "Ramais da
                                // unidade"), porque é o canal que a folha toda
                                // imprime.
                                'titulo' => $bloco['raiz'] === null
                                    ? $canalImpressao['rotulo'].' '.$deLocal
                                    : $bloco['titulo'],
                                'raiz' => $bloco['raiz'],
                                'contatos' => $contatos,
                                'tipo' => $tipoUnico($contatos),
                            ];
                        },
                        $blocos,
                    ), static fn (array $bloco): bool => $bloco['contatos'] !== []));
                }

                $totalFicha = 0;

                foreach ($blocos as $bloco) {
                    $totalFicha += count($bloco['contatos']);
                }

                // A primeira conta do cabeçalho é sempre de locais: no recorte
                // por canal, os lugares que têm aquele canal; na ficha inteira,
                // as unidades/setores mais o bloco direto do próprio local,
                // quando existe. `raiz = null` é o bloco "Contatos do
                // fórum/sede/unidade" e cada unidade/setor tem a raiz da sua
                // árvore, então o `array_unique` conta um lugar por raiz.
                $locaisComCanal = count(array_unique(array_map(
                    static fn (?string $raiz): string => $raiz ?? "\0local",
                    array_column($blocos, 'raiz'),
                )));

                $locaisFicha = $locaisComCanal;

                $rotuloLocais = $canalImpressao !== null
                    ? 'locais com '.$canalImpressao['plural']
                    : 'locais';

                $olhoFicha = $local['tipo'] === 'unidade'
                    ? 'Unidade'
                    : ($local['rotulo'] === 'fórum' ? 'Fórum' : 'Sede');
            @endphp

            <header class="ficha-topo">
                <span><b>Ramal</b> · Contatos do Judiciário do Espírito Santo</span>
                <span>{{ now()->timezone('America/Sao_Paulo')->format('d/m/Y') }}</span>
            </header>

            <header class="ficha-cabeca">
                <div class="ficha-identidade">
                    <p class="ficha-olho">
                        Ficha A4 · {{ $olhoFicha }}@if ($canalImpressao !== null) · {{ $canalImpressao['rotulo'] }}@endif
                    </p>
                    <h2 class="ficha-titulo">{{ $local['nome'] }}</h2>
                    {{-- A Sede diz só "sede" no meta: na folha o título já é
                         "Sede Administrativa", então a linha sairia repetindo
                         a si mesma (20/12/2026). --}}
                    @if ($meta !== 'sede')
                        <p class="ficha-meta">{{ $meta }}</p>
                    @endif
                    @if ($local['endereco'] !== '')
                        <p class="ficha-endereco">
                            {{ $local['endereco'] }}@if ($local['cep'] !== '') · CEP {{ $local['cep'] }}@endif
                        </p>
                    @endif
                </div>

                <dl class="ficha-numeros">
                    <div>
                        <dt>{{ $rotuloLocais }}</dt>
                        <dd>{{ $locaisFicha }}</dd>
                    </div>
                    <div>
                        <dt>{{ $canalImpressao['plural'] ?? 'contatos' }}</dt>
                        <dd>{{ $totalFicha }}</dd>
                    </div>
                </dl>
            </header>

            <div class="ficha-corpo @if (count($blocos) <= 4 || ($totalFicha <= 14 && count($blocos) <= 8)) ficha-corpo--curta @endif">
                @forelse ($blocos as $bloco)
                    <section class="ficha-bloco">
                        <h3 class="ficha-bloco-titulo">
                            <span class="ficha-bloco-nome">
                                {{-- O espaço antes de "›" pode quebrar, mas o
                                     separador fica com o termo seguinte: nunca
                                     sobra um "›" pendurado no fim da linha. --}}
                                {{ str_replace(' › ', " ›\u{00A0}", $bloco['titulo']) }}
                            </span>
                            <span class="ficha-bloco-conta">
                                @if ($bloco['tipo'] !== null && $canalImpressao === null)<em>{{ $bloco['tipo'] }}</em> · @endif{{ count($bloco['contatos']) }}
                            </span>
                        </h3>

                        @if ($bloco['contatos'])
                            @php
                                // Bloco só de ramal: o número fica à esquerda,
                                // como todos os valores da ficha; o papel vai à
                                // direita e só quando não repete o nome do
                                // bloco (aí já está dito no título).
                                $ehRamal = $bloco['tipo'] === 'Ramal';
                                $ultimo = trim((string) preg_replace('/^.* › /u', '', $bloco['titulo']));
                            @endphp
                            <ul class="ficha-lista">
                                @foreach ($bloco['contatos'] as $contato)
                                    @php
                                        // E-mail e valor comprido ganham a linha
                                        // inteira: em duas colunas de 78 mm o
                                        // endereço não cabe ao lado do rótulo.
                                        $larga = $contato['tipo'] === 'E-mail' || mb_strlen($contato['valor']) > 32;
                                        $mostrarPapel = ! $ehRamal
                                            || ($contato['descricao'] !== ''
                                                && mb_strtolower($contato['descricao']) !== mb_strtolower($ultimo));
                                    @endphp
                                    <li class="ficha-linha{{ $larga ? ' ficha-linha--larga' : '' }}">
                                        @if ($ehRamal)
                                            <span class="ficha-valor">{{ $contato['valor'] }}</span>
                                            @if ($mostrarPapel)
                                                <span class="ficha-canal">{{ $contato['descricao'] }}</span>
                                            @endif
                                        @else
                                            <span class="ficha-valor">{{ $contato['valor'] }}</span>
                                            <span class="ficha-canal">
                                                @if ($bloco['tipo'] === null)
                                                    {{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif
                                                @else
                                                    {{ $contato['descricao'] }}
                                                @endif
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="ficha-vazio">sem canal cadastrado</p>
                        @endif
                    </section>
                @empty
                    @if ($canalImpressao !== null)
                        <p class="ficha-vazio">Nenhum {{ $canalImpressao['singular'] }} neste local.</p>
                    @endif
                @endforelse
            </div>

            @include('partials.folha-margens', [
                'topo' => 'Ramal · '.$local['nome'].($canalImpressao !== null ? ' · '.$canalImpressao['rotulo'] : ''),
            ])
        </section>

        <x-voltar-topo />
    </aside>
@endsection

@push('scripts')
    @if ($impressao !== null)
        <script>
            // Pedido de impressão vindo do menu da ficha: o navegador abre o
            // diálogo assim que a página carrega e o `?imprimir=` sai da URL
            // depois, para recarregar ou voltar não reimprimir sozinho.
            window.addEventListener('load', function () {
                window.print();
            });

            window.addEventListener('afterprint', function () {
                const url = new URL(window.location.href);
                url.searchParams.delete('imprimir');
                window.history.replaceState(window.history.state, '', url.pathname + url.search + url.hash);
            });
        </script>
    @endif
@endpush
