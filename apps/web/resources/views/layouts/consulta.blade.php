@php
    // Rail definitivo do v3.0 (decisão de 10/12/2026): Comarcas · Sede · Telefones ·
    // Ramais · Favoritos, com Gestão no pé. A Sede ganhou tela com a página do
    // local (/local/MUN0000); Favoritos tem tela própria desde a fatia 3, passo 4.
    // As três listagens por canal moram dentro de Telefones.
    $destinos = [
        ['rotulo' => 'Comarcas', 'icone' => 'comarcas', 'rota' => 'inicio', 'ativo' => request()->routeIs('inicio')],
        ['rotulo' => 'Sede', 'icone' => 'sede', 'rota' => 'local', 'chave' => 'MUN0000', 'ativo' => request()->route('chave') === 'MUN0000'],
        ['rotulo' => 'Telefones', 'icone' => 'telefones', 'rota' => 'canal.telefones', 'ativo' => request()->routeIs('canal.*', 'uteis')],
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
    <title>@yield('titulo', 'Ramal · diretório de contatos')</title>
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
<body class="app @yield('corpo-classe')" x-data="{ menu: false }">
    <a class="pular" href="#conteudo">Ir para o conteúdo</a>

    <header class="topbar">
        <button class="botao-menu" type="button" aria-label="Abrir navegação" aria-controls="gaveta"
                :aria-expanded="menu ? 'true' : 'false'" @click="menu = true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" aria-hidden="true">
                <path d="M4 7h16M4 12h16M4 17h16" />
            </svg>
        </button>

        <a class="marca-topo" href="{{ route('inicio') }}">
            <svg width="24" height="24" viewBox="0 0 30 30" fill="none" aria-hidden="true">
                <path d="M6 26V15a4 4 0 0 1 4-4h10a4 4 0 0 0 4-4V5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                <circle cx="6" cy="26" r="1.9" fill="currentColor" />
                <circle cx="24" cy="5" r="1.9" fill="currentColor" />
            </svg>
            <b>Ramal</b>
            <small>Diretório de contatos</small>
        </a>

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
        </form>

        <span class="selo-demo">Demonstração</span>

        {{-- Alternador de tema (fatia 4). `aria-pressed` diz qual tema está
             ligado: falso = escuro (o padrão), verdadeiro = claro. --}}
        <button class="botao-tema" type="button" data-tema-botao aria-pressed="false" aria-label="Tema claro">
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
    </header>

    <div class="moldura">
        <nav class="rail" aria-label="Navegação principal">
            @foreach ($destinos as $destino)
                @if ($destino['rota'])
                    <a class="rail-item" href="{{ route($destino['rota'], $destino['chave'] ?? []) }}"
                       @if ($destino['ativo']) aria-current="page" @endif>
                        <x-icone :nome="$destino['icone']" />
                        <span>{{ $destino['rotulo'] }}</span>
                    </a>
                @else
                    <span class="rail-item" aria-disabled="true">
                        <x-icone :nome="$destino['icone']" />
                        <span>{{ $destino['rotulo'] }}</span>
                        <span class="rail-em-breve">{{ $destino['nota'] }}</span>
                    </span>
                @endif
            @endforeach

            <span class="rail-item rail-pe" aria-disabled="true">
                <x-icone nome="gestao" />
                <span>Gestão</span>
                <span class="rail-em-breve">em breve</span>
            </span>
        </nav>

        <main id="conteudo" class="area @yield('area-classe')">
            @yield('conteudo')
        </main>
    </div>

    <template x-if="menu">
        <div class="gaveta" id="gaveta" role="dialog" aria-modal="true" aria-label="Navegação"
             @keydown.escape.window="menu = false">
            <div class="gaveta-painel">
                @foreach ($destinos as $destino)
                    @if ($destino['rota'])
                        <a class="rail-item" href="{{ route($destino['rota'], $destino['chave'] ?? []) }}" @click="menu = false"
                           @if ($destino['ativo']) aria-current="page" @endif>
                            <x-icone :nome="$destino['icone']" />
                            <span>{{ $destino['rotulo'] }}</span>
                        </a>
                    @else
                        <span class="rail-item" aria-disabled="true">
                            <x-icone :nome="$destino['icone']" />
                            <span>{{ $destino['rotulo'] }}</span>
                            <span class="rail-em-breve">{{ $destino['nota'] }}</span>
                        </span>
                    @endif
                @endforeach

                <span class="rail-item rail-pe" aria-disabled="true">
                    <x-icone nome="gestao" />
                    <span>Gestão</span>
                    <span class="rail-em-breve">em breve</span>
                </span>
            </div>

            <button class="gaveta-fechar" type="button" aria-label="Fechar navegação" @click="menu = false">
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
