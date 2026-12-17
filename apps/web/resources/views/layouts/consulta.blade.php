@php
    // Rail definitivo do v3.0 (decisão de 10/12/2026, revista em 15/12/2026):
    // Comarcas · Sede · Telefones · Úteis · Ramais · Favoritos. O item "Gestão
    // · em breve" saiu em 16/12/2026: era o único que não levava a lugar nenhum
    // (a Gestão de verdade é o Filament, com casca própria).
    // As três listagens por canal moram dentro de Telefones. "Úteis" ganhou item
    // próprio logo abaixo de "Telefones" (antes `/uteis` acendia Telefones): o
    // rótulo "Telefones" não anunciava a aba Úteis, e a lista de números de apoio
    // só aparecia no atalho do fim do painel. A Sede abre a página do local
    // (`/local/MUN0000`), a mesma do pino no mapa — setores, contatos e ficha.
    // Até 13/12 o rail e o painel mandavam para `/comarca/MUN0000`, que montava
    // outra tela para o mesmo nome; a rota da comarca ficou só como atalho para
    // links antigos (302).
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
        ['rotulo' => 'Telefones', 'icone' => 'telefones', 'rota' => 'canal.telefones', 'ativo' => request()->routeIs('canal.*')],
        ['rotulo' => 'Úteis', 'icone' => 'uteis', 'rota' => 'uteis', 'ativo' => request()->routeIs('uteis')],
        ['rotulo' => 'Ramais', 'icone' => 'ramais', 'rota' => 'ramais', 'ativo' => request()->routeIs('ramais')],
        ['rotulo' => 'Favoritos', 'icone' => 'favoritos', 'rota' => 'favoritos', 'ativo' => request()->routeIs('favoritos')],
    ];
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
    <title>@yield('titulo', 'Ramal · contatos do Judiciário do Espírito Santo')</title>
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
                    <small>Contatos do Judiciário do Espírito Santo</small>
                </span>
            </a>
        </div>

        {{-- A busca global (`/busca`, #64) é a mesma em todas as telas: nome,
             número e o léxico de sinônimos. O campo do topo leva para ela e
             guarda o termo quando a página aberta é a da busca. --}}
        <form class="busca-topo" method="get" action="{{ route('busca') }}" role="search">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.5" />
                <path d="m15.4 15.4 4.1 4.1" />
            </svg>
            <label class="sr-only" for="busca-topo">Buscar no diretório</label>
            <input id="busca-topo" name="q" type="search" autocomplete="off" data-busca-campo
                   placeholder="Buscar no diretório" value="{{ request()->routeIs('busca') ? request('q') : '' }}">
            {{-- Atalho do protótipo: o campo já responde a Ctrl/Cmd+K (`atalho.js`),
                 mas nada na tela dizia isso. --}}
            <kbd class="atalho-busca" aria-hidden="true">Ctrl K</kbd>
        </form>

        <div class="topo-acoes">
            <span class="selo-demo">Demonstração</span>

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
        </nav>

        <main id="conteudo" class="area @yield('area-classe')">
            @yield('conteudo')
        </main>
    </div>

    <template x-if="menu">
        <div class="gaveta" id="gaveta" role="dialog" aria-modal="true" aria-label="Navegação"
             tabindex="-1" @keydown.escape.window="fechar()" @keydown.tab="prender($event)">
            <div class="gaveta-painel">
                {{-- No celular a topbar do mapa esconde a busca (fica em uma linha
                     só); este campo é a porta da busca global em todas as telas. --}}
                <form class="gaveta-busca" method="get" action="{{ route('busca') }}" role="search">
                    <label class="sr-only" for="busca-gaveta">Buscar no diretório</label>
                    <input id="busca-gaveta" name="q" type="search" autocomplete="off"
                           placeholder="Buscar no diretório">
                    <button type="submit" aria-label="Buscar">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.2" />
                            <path d="m15.2 15.2 4.6 4.6" />
                        </svg>
                    </button>
                </form>

                @foreach ($destinos as $destino)
                    <a class="rail-item" href="{{ route($destino['rota'], $destino['chave'] ?? []) }}" @click="menu = false"
                       @if ($destino['ativo']) aria-current="page" @endif>
                        <x-icone :nome="$destino['icone']" />
                        <span>{{ $destino['rotulo'] }}</span>
                    </a>
                @endforeach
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
