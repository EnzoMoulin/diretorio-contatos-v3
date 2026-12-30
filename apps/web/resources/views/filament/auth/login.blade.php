@php
    $erroGeral = $errors->first('credenciais');
    $erroEmail = $errors->first('data.email');
    $erroSenha = $errors->first('data.password');
    $lembrar = (bool) ($data['remember'] ?? false);
@endphp

<div class="ramal-login">
    {{-- O tema do site (`ramal:tema`) vale também na entrada do painel. O
         atributo mora no <html> para o morph do Livewire não desfazê-lo a cada
         erro de login; o alternador desta tela grava a mesma chave. --}}
    <script>
        try {
            var temaSalvo = localStorage.getItem('ramal:tema');
            if (temaSalvo === 'light' || temaSalvo === 'dark') {
                document.documentElement.dataset.ramalTema = temaSalvo;
            }
        } catch (erro) {}
    </script>

    <a class="rl-pular" href="#rl-form">Ir para o formulário</a>

    <div class="rl-moldura">
        <section class="rl-marca" aria-label="Ramal · gestão">
            <header class="rl-marca-topo">
                <span class="rl-simbolo" aria-hidden="true">
                    {{-- Mesmo glifo do topbar do site: o R com o ponto do ramal. --}}
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6.4 19V4.2h4.4a4.35 4.35 0 0 1 0 8.7H6.4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M10.7 12.9 17 19" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                        <circle cx="17.5" cy="19.5" r="2.1" fill="currentColor" />
                    </svg>
                </span>
                <span class="rl-marca-nome">
                    <b>Ramal</b>
                    <span class="selo rl-selo">gestão</span>
                </span>
            </header>

            <div class="rl-marca-corpo">
                <p class="rl-olho">Diretório de contatos · Espírito Santo</p>
                <p class="rl-chamada">O contato certo,<br><span>na comarca certa.</span></p>
                <p class="rl-linha">Comarcas, locais, contatos, telefones úteis e a fila de conferência num só painel.</p>
            </div>

            <figure class="rl-mapa">
                <img src="{{ asset('malha-es.svg') }}" alt="" width="1000" height="288" loading="lazy" decoding="async">
                <figcaption>Fonte: IBGE — malha municipal do Espírito Santo (ES)</figcaption>
            </figure>
        </section>

        <section class="rl-acesso" aria-labelledby="rl-titulo">
            <button type="button" class="rl-tema" id="rl-tema-botao" wire:ignore aria-pressed="false"
                    aria-label="Mudar para o tema claro" title="Mudar para o tema claro">
                <svg class="rl-icone-sol" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="4.2" />
                    <path d="M12 2.5v2.4M12 19.1v2.4M2.5 12h2.4M19.1 12h2.4M5.3 5.3l1.7 1.7M17 17l1.7 1.7M18.7 5.3 17 7M7 17l-1.7 1.7" />
                </svg>
                <svg class="rl-icone-lua" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M20 14.2A8.2 8.2 0 0 1 9.8 4a8.4 8.4 0 1 0 10.2 10.2Z" />
                </svg>
            </button>

            <div class="rl-form-caixa">
                <header class="rl-cabeca">
                    <p class="rl-olho">Acesso à gestão</p>
                    <h1 id="rl-titulo">Entrar no painel</h1>
                    <p class="rl-sub">Use o e-mail e a senha da sua conta de gestão.</p>
                </header>

                <form class="rl-form" id="rl-form" method="post" wire:submit="authenticate" novalidate>
                    @if ($erroGeral)
                        <p class="rl-erro rl-erro-geral" id="rl-erro-geral" role="alert">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 7.8v5M12 16.2h.01" />
                            </svg>
                            <span>{{ $erroGeral }}</span>
                        </p>
                    @endif

                    <div @class(['rl-campo', 'rl-campo-erro' => (bool) $erroEmail])>
                        <label class="rl-rotulo" for="rl-email">E-mail</label>
                        <div class="rl-entrada">
                            <svg class="rl-entrada-icone" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="3" />
                                <path d="m4.5 7.5 7.5 5.5 7.5-5.5" />
                            </svg>
                            <input class="rl-input" id="rl-email" name="email" type="email" wire:model="data.email"
                                   placeholder="seu e-mail" autocomplete="username" autocapitalize="off"
                                   spellcheck="false" inputmode="email"
                                   @if ($erroEmail) aria-invalid="true" aria-describedby="rl-erro-email" @endif
                                   required autofocus>
                        </div>
                        @if ($erroEmail)
                            <p class="rl-erro" id="rl-erro-email" role="alert">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7.8v5M12 16.2h.01" />
                                </svg>
                                <span>{{ $erroEmail }}</span>
                            </p>
                        @endif
                    </div>

                    <div @class(['rl-campo', 'rl-campo-erro' => (bool) $erroSenha])>
                        <label class="rl-rotulo" for="rl-senha">Senha</label>
                        {{-- `wire:ignore` protege o `type` alternado pelo Alpine e o
                             estado do botão de mostrar/ocultar do morph do Livewire;
                             o `wire:model` continua sincronizando normalmente. --}}
                        <div class="rl-entrada" x-data="{ ver: false }" wire:ignore>
                            <svg class="rl-entrada-icone" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                 stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                 aria-hidden="true">
                                <rect x="4.5" y="10.5" width="15" height="10" rx="2.5" />
                                <path d="M8 10.5V8a4 4 0 0 1 8 0v2.5" />
                            </svg>
                            <input class="rl-input rl-input-senha" id="rl-senha" name="password" type="password"
                                   wire:model="data.password" placeholder="sua senha" autocomplete="current-password"
                                   x-bind:type="ver ? 'text' : 'password'"
                                   aria-describedby="rl-dica-senha" required>
                            <button type="button" class="rl-ver" title="Mostrar senha"
                                    @click="ver = !ver" :aria-pressed="ver ? 'true' : 'false'"
                                    :aria-label="ver ? 'Ocultar senha' : 'Mostrar senha'"
                                    :title="ver ? 'Ocultar senha' : 'Mostrar senha'"
                                    aria-pressed="false" aria-label="Mostrar senha">
                                <svg class="rl-olho-aberto" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z" />
                                    <circle cx="12" cy="12" r="2.8" />
                                </svg>
                                <svg class="rl-olho-fechado" width="20" height="20" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"
                                     aria-hidden="true">
                                    <path d="m4 4 16 16" />
                                    <path d="M9.9 5.8A9.6 9.6 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a16.7 16.7 0 0 1-3.2 4.2M6.6 7.2A16 16 0 0 0 2.5 12S6 18.5 12 18.5c1.6 0 3-.4 4.2-1" />
                                </svg>
                            </button>
                        </div>
                        @if ($erroSenha)
                            <p class="rl-erro" id="rl-erro-senha" role="alert">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" />
                                    <path d="M12 7.8v5M12 16.2h.01" />
                                </svg>
                                <span>{{ $erroSenha }}</span>
                            </p>
                        @endif
                        <p class="rl-dica" id="rl-dica-senha">Sem acesso? Fale com um administrador.</p>
                    </div>

                    <label class="rl-caixa" for="rl-lembrar">
                        <input class="rl-check" id="rl-lembrar" name="remember" type="checkbox"
                               wire:model="data.remember" @checked($lembrar)>
                        <span class="rl-caixa-marca" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                 stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m5 12.5 4.5 4.5L19 7.5" />
                            </svg>
                        </span>
                        <span>Lembrar de mim</span>
                    </label>

                    <button type="submit" class="rl-enviar" wire:loading.attr="disabled" wire:target="authenticate">
                        <svg class="rl-girando" wire:loading wire:target="authenticate" width="18" height="18"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                             stroke-linecap="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" opacity="0.3" />
                            <path d="M21 12a9 9 0 0 0-9-9" />
                        </svg>
                        <span wire:loading.remove wire:target="authenticate">Entrar</span>
                        <span wire:loading wire:target="authenticate">Entrando…</span>
                        <svg class="rl-seta" wire:loading.remove wire:target="authenticate" width="18" height="18"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14M13 6l6 6-6 6" />
                        </svg>
                    </button>
                </form>
            </div>

            <footer class="rl-pe">
                <a class="rl-voltar" href="{{ url('/') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"
                         stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5M11 6l-6 6 6 6" />
                    </svg>
                    Voltar para a consulta
                </a>
                <p class="rl-demo">Acesso restrito · dados fictícios de demonstração</p>
            </footer>
        </section>
    </div>

    <script>
        (function () {
            var raiz = document.documentElement;
            var botao = document.getElementById('rl-tema-botao');
            if (!botao) return;
            var atual = function () { return raiz.dataset.ramalTema === 'light' ? 'light' : 'dark'; };
            var rotular = function (tema) {
                var texto = tema === 'light' ? 'Mudar para o tema escuro' : 'Mudar para o tema claro';
                botao.setAttribute('aria-label', texto);
                botao.setAttribute('title', texto);
                botao.setAttribute('aria-pressed', tema === 'light' ? 'true' : 'false');
            };
            rotular(atual());
            if (botao.dataset.rlPronto) return;
            botao.dataset.rlPronto = '1';
            botao.addEventListener('click', function () {
                var novo = atual() === 'light' ? 'dark' : 'light';
                raiz.dataset.ramalTema = novo;
                rotular(novo);
                try { localStorage.setItem('ramal:tema', novo); } catch (erro) {}
            });
        })();
    </script>
</div>
