@php
    // Rail do v3.0: Comarcas · Sede · Úteis · Favoritos. "Telefones" e
    // "Ramais" saíram em 18/12/2026 — eram tabela densa fora do wireframe e,
    // no seed de demonstração, só mostravam XXXX. As folhas globais por canal
    // e o destino "Listas" que as abrigava saíram em 19/12/2026: imprimir um
    // canal agora é uma opção do botão "Imprimir/Salvar PDF" de cada local,
    // na ficha A4. O item "Gestão · em breve" já tinha saído em 16/12/2026
    // (a Gestão é o Filament, com casca própria). "Úteis" mantém o item
    // próprio que ganhou em 15/12/2026. A Sede abre a página do local
    // (`/local/MUN0000`), a mesma do pino no mapa — setores, contatos e
    // ficha. Até 13/12 o rail e o painel mandavam para `/comarca/MUN0000`,
    // que montava outra tela para o mesmo nome; a rota da comarca ficou só
    // como atalho para links antigos (302).
    // Tudo o que pertence à Sede mantém "Sede" aceso: a página do local
    // MUN0000, a página de uma unidade da Sede (local/{chave} de um nó) e a
    // ficha de contato cujo local não tem comarca — inclusive contato de
    // setor. `comarca` nulo é o que distingue a estrutura central de um fórum.
    $semComarca = static fn (mixed $dono): bool => is_array($dono)
        && array_key_exists('comarca', $dono) && $dono['comarca'] === null;

    $naSede = request()->routeIs('local', 'contato')
        && ($semComarca($local ?? null) || $semComarca($contato ?? null));

    $destinos = [
        ['rotulo' => 'Comarcas', 'icone' => 'comarcas', 'rota' => 'inicio',
            // O rail marca a seção, não a tela: toda a descida do painel
            // (comarca → local → contato) e o município seguem sob Comarcas,
            // menos o que é da Sede, que tem item próprio.
            'ativo' => request()->routeIs('inicio', 'comarca', 'contato', 'municipio', 'local') && ! $naSede],
        ['rotulo' => 'Sede', 'icone' => 'sede', 'rota' => 'local', 'chave' => 'MUN0000',
            'ativo' => $naSede],
        ['rotulo' => 'Úteis', 'icone' => 'uteis', 'rota' => 'uteis', 'ativo' => request()->routeIs('uteis')],
        ['rotulo' => 'Favoritos', 'icone' => 'favoritos', 'rota' => 'favoritos', 'ativo' => request()->routeIs('favoritos')],
    ];

    // Volta ao painel (28/12/2026): quem está autenticado no `/admin` usa a
    // mesma guarda `web` e, ao clicar em "Voltar para a consulta", não tinha
    // caminho de volta. O atalho vive no pé do rail e da gaveta — é modo, não
    // destino de consulta —, depois de um fio, e aparece só para conta ativa
    // com acesso ao painel; visitante e conta inativa continuam vendo a
    // consulta sem ele. Na topbar o link (`a.link-gestao`, 28/12/2026) foi
    // aposentado no mesmo dia: em 1024–1107 px o cluster de ações estourava
    // a coluna de 1fr e a busca cobria o rótulo (42 px em 1024), e no
    // celular ele expulsava o selo "Demonstração".
    $usuario = auth()->user();
    $podeGestao = $usuario instanceof \App\Models\Usuario
        && $usuario->canAccessPanel(\Filament\Facades\Filament::getPanel('admin'));
@endphp
<!DOCTYPE html>
<html lang="pt-BR" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B1220">
    {{-- O visitante pode chegar com coordenadas na URL (`/?lat=&lon=`, do botão
         "Perto de mim"); o Referer não leva caminho para fora. --}}
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <title>@yield('titulo', 'Ramal · Diretório de contatos · Espírito Santo')</title>
    @php
        $ramalBase = rtrim((string) config('app.url'), '/');
        $ramalDescricao = 'Ramal — Diretório de contatos · Espírito Santo: 69 comarcas e 1.802 contatos (1.516 nas comarcas e 286 na Sede), com busca por nome, CEP e mapa vetorial. Demo somente leitura, com dados fictícios.';
    @endphp
    <meta name="description" content="{{ $ramalDescricao }}">
    {{-- Cartão de link (LinkedIn, WhatsApp, X): o crawler não resolve caminho
         relativo, então og:image sai absoluto a partir de APP_URL (em produção,
         https://diretorio-contatos-v3.onrender.com). O PNG é 1200×630, servido
         de /og.png; o cartão de 22/12/2026 traz a home de verdade no mockup. --}}
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Ramal">
    <meta property="og:title" content="@yield('titulo', 'Ramal · Diretório de contatos · Espírito Santo')">
    <meta property="og:description" content="{{ $ramalDescricao }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ramalBase }}/og.png">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Ramal: o mapa do Espírito Santo com as comarcas e a lista de contatos">
    <meta property="og:locale" content="pt_BR">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('titulo', 'Ramal · Diretório de contatos · Espírito Santo')">
    <meta name="twitter:description" content="{{ $ramalDescricao }}">
    <meta name="twitter:image" content="{{ $ramalBase }}/og.png">
    {{-- Ícone da aba (16/12/2026): a marca da topbar (o R com o ponto do ramal)
         em tinta escura sobre o bloco teal do acento, o mesmo par `--on-accent`
         / `--accent`. O SVG é o preferido dos browsers (e não herda
         `currentColor`, por isso as cores são fixas); o ICO de 16/32/48 é o
         fallback que o browser pede sozinho em `/favicon.ico`; o PNG de 180 é
         o ícone de tela inicial do iOS, que não lê SVG. --}}
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="/favicon.ico" sizes="32x32">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    {{-- Tema: o escuro é o padrão mesmo com `prefers-color-scheme: light`; só
         uma escolha gravada troca. Roda antes da folha de estilo para o
         primeiro quadro já nascer no tema certo. --}}
    <script>
        try {
            var escolhido = localStorage.getItem('ramal:tema');
            if (escolhido === 'light' || escolhido === 'dark') {
                document.documentElement.dataset.theme = escolhido;
            }
        } catch (erro) { /* navegador sem storage: fica no escuro */ }
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('estilos')
</head>
<body class="app @yield('corpo-classe')" x-data="navegacao">
    <a class="pular" href="#conteudo">Ir para o conteúdo</a>

    <header class="topbar">
        <div class="topo-marca">
            <button class="botao-menu" type="button" aria-label="Abrir navegação" aria-controls="gaveta"
                    :aria-expanded="menu ? 'true' : 'false'" @click="abrir($event)">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" aria-hidden="true">
                    <path d="M4 7h16M4 12h16M4 17h16" />
                </svg>
            </button>

            <a class="marca-topo" href="{{ route('inicio') }}">
                {{-- Marca do protótipo (o "R" com o ponto do ramal): o glifo anterior,
                     um coto de curva com dois pontos, lia como um desenho solto ao lado
                     do nome. Este diz a inicial e o ponto fecha o sentido de extensão. --}}
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M6.4 19V4.2h4.4a4.35 4.35 0 0 1 0 8.7H6.4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M10.7 12.9 17 19" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                    <circle cx="17.5" cy="19.5" r="2.1" fill="currentColor" />
                </svg>
                {{-- A linha da marca diz o conteúdo, não a categoria (13/12): "ramais
                     e contatos" é o que o produto entrega — o ramal é o nome, e a
                     busca cobre os dois. "Diretório de contatos" repetia o título da
                     página e não dizia do que o diretório era feito. Desde 14/12 a
                     linha e o nome ficam no mesmo bloco com baseline comum: caixas de
                     linha centradas deixavam o texto pequeno 3 px alto. --}}
                <span class="marca-texto">
                    <b>Ramal</b>
                    <small>Diretório de contatos · Espírito Santo</small>
                </span>
            </a>
        </div>

        @php
            $termoTopo = request()->routeIs('busca') && is_string(request('q')) ? request('q') : '';
            $temTermoTopo = trim((string) $termoTopo) !== '';
        @endphp

        {{-- A busca global (`/busca`, #64) é a mesma em todas as telas: nome,
             número e o léxico de sinônimos. O campo do topo leva para ela e
             guarda o termo quando a página aberta é a da busca. --}}
        <form class="busca-topo" method="get" action="{{ route('busca') }}" role="search"
              data-sugestoes-busca data-sugestoes-url="{{ route('busca') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.5" />
                <path d="m15.4 15.4 4.1 4.1" />
            </svg>
            <label class="sr-only" for="busca-topo">Buscar no diretório</label>
            <input id="busca-topo" name="q" type="search" autocomplete="off" data-busca-campo
                   placeholder="Buscar no diretório" value="{{ $termoTopo }}"
                   role="combobox" aria-expanded="false" aria-controls="busca-topo-sugestoes"
                   aria-autocomplete="list" aria-haspopup="listbox">
            <x-limpar-campo para="busca-topo" rotulo="Limpar busca" :href="$temTermoTopo ? route('busca') : null" />
            <div class="sugestoes" id="busca-topo-sugestoes" data-sugestoes-lista
                 role="listbox" aria-label="Sugestões de busca" hidden></div>
            <p class="sr-only" data-sugestoes-aviso role="status" aria-live="polite"></p>
            {{-- O campo do topo continua sendo o caminho sem atalho; Ctrl/⌘ K
                 abre a paleta de busca rápida (`paleta.js`), que também leva a
                 ele. As sugestões ao vivo usam a mesma API pública da paleta. --}}
            <kbd class="atalho-busca" aria-hidden="true">Ctrl K</kbd>
        </form>

        <div class="topo-acoes">
            <span class="selo selo-demo">Demonstração · dados fictícios</span>

            {{-- Alternador de tema (fatia 4). `aria-pressed` diz qual tema está
                 ligado: falso = escuro (o padrão), verdadeiro = claro. --}}
            <button class="botao-tema" type="button" data-tema-botao aria-pressed="false"
                    aria-label="Tema claro"
                    data-dica="Tema escuro&#10;Clique para mudar para o tema claro">
                <svg class="glifo-sol" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.2" />
                    <path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M18.7 5.3 17 7M7 17l-1.7 1.7" />
                </svg>
                <svg class="glifo-lua" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.4 8.4 0 1 0 10.2 10.2Z" />
                </svg>
            </button>
        </div>
    </header>

    <div class="moldura">
        <nav class="rail" aria-label="Navegação principal">
            @foreach ($destinos as $destino)
                <a class="rail-item" href="{{ route($destino['rota'], $destino['chave'] ?? []) }}"
                   @if ($destino['ativo']) aria-current="page" @endif>
                    <x-icone :nome="$destino['icone']" />
                    <span>{{ $destino['rotulo'] }}</span>
                </a>
            @endforeach
            @if ($podeGestao)
                <a class="rail-item rail-pe" href="{{ url('/admin') }}" title="Abrir o painel de gestão">
                    <x-icone nome="gestao" />
                    <span>Gestão</span>
                </a>
            @endif
        </nav>

        <main id="conteudo" class="area @yield('area-classe')">
            @yield('conteudo')
        </main>
    </div>

    {{-- Paleta de busca rápida (item 10 do backlog, 22/12/2026): Ctrl/⌘ K abre
         este `<dialog>` nativo em qualquer página. O campo do topo e a busca
         completa continuam sendo os caminhos sem atalho. Os resultados vêm da
         mesma API pública de `/api/v1/busca`, agrupados por tipo no JS; os
         atalhos abaixo são o estado inicial com o campo vazio. --}}
    <dialog class="paleta" id="paleta" data-paleta aria-labelledby="paleta-titulo"
            data-url-busca="{{ route('api.v1.busca') }}"
            data-url-busca-tela="{{ route('busca') }}"
            data-url-comarca="{{ url('/comarca') }}"
            data-url-local="{{ url('/local') }}"
            data-url-contato="{{ url('/contato') }}"
            data-url-uteis="{{ route('uteis') }}">
        <form class="paleta-form" method="get" action="{{ route('busca') }}" role="search" data-paleta-form>
            <h2 class="sr-only" id="paleta-titulo">Busca rápida</h2>

            <header class="paleta-cabeca">
                <x-icone nome="busca" />
                <label class="sr-only" for="paleta-campo">Buscar comarca, unidade, setor ou contato</label>
                <input class="paleta-campo" id="paleta-campo" name="q" type="search" maxlength="80"
                       placeholder="Buscar comarca, unidade, setor…" autocomplete="off"
                       spellcheck="false" autofocus data-paleta-campo aria-controls="paleta-resultados">
                <button class="paleta-fechar" type="button" data-paleta-fechar
                        aria-label="Fechar busca rápida" title="Fechar (Esc)">
                    <x-icone nome="fechar" />
                </button>
            </header>

            <p class="sr-only" data-paleta-aviso role="status" aria-live="polite"></p>

            <div class="paleta-resultados" id="paleta-resultados" data-paleta-resultados>
                <section class="paleta-grupo" aria-labelledby="paleta-grupo-atalhos">
                    <h3 class="paleta-grupo-titulo" id="paleta-grupo-atalhos">atalhos</h3>
                    <ul class="paleta-lista">
                        <li>
                            <a class="paleta-item" href="{{ route('inicio') }}">
                                <span class="paleta-item-icone" aria-hidden="true"><x-icone nome="comarcas" /></span>
                                <span class="paleta-item-texto">
                                    <span class="paleta-item-titulo">Comarcas</span>
                                    <span class="paleta-item-meta">mapa e lista de comarcas</span>
                                </span>
                                <span class="paleta-item-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                        <li>
                            <a class="paleta-item" href="{{ route('local', ['chave' => 'MUN0000']) }}">
                                <span class="paleta-item-icone" aria-hidden="true"><x-icone nome="sede" /></span>
                                <span class="paleta-item-texto">
                                    <span class="paleta-item-titulo">Sede Administrativa</span>
                                    <span class="paleta-item-meta">contatos da sede</span>
                                </span>
                                <span class="paleta-item-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                        <li>
                            <a class="paleta-item" href="{{ route('uteis') }}">
                                <span class="paleta-item-icone" aria-hidden="true"><x-icone nome="telefones" /></span>
                                <span class="paleta-item-texto">
                                    <span class="paleta-item-titulo">Telefones úteis</span>
                                    <span class="paleta-item-meta">números úteis do Judiciário</span>
                                </span>
                                <span class="paleta-item-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                        <li>
                            <a class="paleta-item" href="{{ route('favoritos') }}">
                                <span class="paleta-item-icone" aria-hidden="true"><x-icone nome="favoritos" /></span>
                                <span class="paleta-item-texto">
                                    <span class="paleta-item-titulo">Favoritos</span>
                                    <span class="paleta-item-meta">o que você salvou</span>
                                </span>
                                <span class="paleta-item-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                            </a>
                        </li>
                    </ul>
                </section>
            </div>

            <footer class="paleta-pe">
                <span class="paleta-dicas" aria-hidden="true">
                    <span><kbd>↑</kbd><kbd>↓</kbd> navegar</span>
                    <span><kbd>Enter</kbd> abrir</span>
                    <span><kbd>Esc</kbd> fechar</span>
                </span>
                <a class="paleta-completa" href="{{ route('busca') }}" data-paleta-completa>busca completa</a>
            </footer>
        </form>

        <template data-paleta-icone="comarca"><x-icone nome="comarcas" /></template>
        <template data-paleta-icone="local"><x-icone nome="local" /></template>
        <template data-paleta-icone="no"><x-icone nome="setor" /></template>
        <template data-paleta-icone="util"><x-icone nome="telefones" /></template>
        <template data-paleta-icone="ramal"><x-icone nome="ramal" /></template>
        <template data-paleta-icone="email"><x-icone nome="email" /></template>
        <template data-paleta-icone="whatsapp"><x-icone nome="whatsapp" /></template>
        <template data-paleta-icone="telefone"><x-icone nome="telefone" /></template>
        <template data-paleta-icone="busca"><x-icone nome="busca" /></template>
        <template data-paleta-icone="chevron"><x-icone nome="chevron" /></template>
        <template data-paleta-icone="externo"><x-icone nome="externo" /></template>
    </dialog>

    <template x-if="menu">
        <div class="gaveta" id="gaveta" role="dialog" aria-modal="true" aria-label="Navegação"
             tabindex="-1" @keydown.escape.window="fechar()" @keydown.tab="prender($event)">
            <div class="gaveta-painel">
                {{-- No celular a topbar do mapa esconde a busca (fica em uma linha
                     só); este campo é a porta da busca global em todas as telas. --}}
                <div class="gaveta-busca-bloco" data-sugestoes-busca
                     data-sugestoes-url="{{ route('busca') }}">
                    <form class="gaveta-busca" method="get" action="{{ route('busca') }}" role="search">
                        <label class="sr-only" for="busca-gaveta">Buscar no diretório</label>
                        <div class="gaveta-campo">
                            <input id="busca-gaveta" name="q" type="search" autocomplete="off"
                                   placeholder="Buscar no diretório" data-busca-campo
                                   role="combobox" aria-expanded="false" aria-controls="busca-gaveta-sugestoes"
                                   aria-autocomplete="list" aria-haspopup="listbox">
                            <x-limpar-campo para="busca-gaveta" rotulo="Limpar busca" />
                        </div>
                        <button type="submit" aria-label="Buscar">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <circle cx="10.5" cy="10.5" r="6.2" />
                                <path d="m15.2 15.2 4.6 4.6" />
                            </svg>
                        </button>
                    </form>
                    <div class="sugestoes sugestoes--gaveta" id="busca-gaveta-sugestoes" data-sugestoes-lista
                         role="listbox" aria-label="Sugestões de busca" hidden></div>
                    <p class="sr-only" data-sugestoes-aviso role="status" aria-live="polite"></p>
                </div>

                @foreach ($destinos as $destino)
                    <a class="rail-item" href="{{ route($destino['rota'], $destino['chave'] ?? []) }}" @click="menu = false"
                       @if ($destino['ativo']) aria-current="page" @endif>
                        <x-icone :nome="$destino['icone']" />
                        <span>{{ $destino['rotulo'] }}</span>
                    </a>
                @endforeach
                @if ($podeGestao)
                    <a class="rail-item rail-pe" href="{{ url('/admin') }}" title="Abrir o painel de gestão" @click="menu = false">
                        <x-icone nome="gestao" />
                        <span>Gestão</span>
                    </a>
                @endif
            </div>

            <button class="gaveta-fechar" type="button" aria-label="Fechar navegação" @click="fechar()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" aria-hidden="true">
                    <path d="m6 6 12 12M18 6 6 18" />
                </svg>
            </button>
        </div>
    </template>

    @stack('scripts')
</body>
</html>
