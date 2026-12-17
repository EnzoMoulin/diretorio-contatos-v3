@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$contato['tipo'].' · '.$contato['valor'])
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@php
    $tipo = mb_strtolower($contato['tipo']);
    $ehTelefone = in_array($tipo, ['telefone', 'ramal'], true);
    $ehEmail = $tipo === 'e-mail';
    $ehWhatsapp = $tipo === 'whatsapp';

    // Ligar só faz sentido no aparelho que disca: no desktop o gesto é copiar.
    $discavel = preg_replace('/[^0-9+]/', '', $contato['valor']);

    // wa.me abre o app no celular e o WhatsApp Web no desktop — só com número
    // completo. Na demonstração o número vem mascarado e o botão fica desligado.
    $zap = preg_replace('/\D/', '', $contato['valor']);
@endphp

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :foco="$focoIbge"
            rotulo="Mapa do Espírito Santo com {{ $contato['comarca'] ? 'a comarca de '.$contato['comarca']['nome'] : 'a estrutura central' }}"
            descricao="{{ $contato['comarca']
                ? 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE, com a comarca de '.$contato['comarca']['nome'].' em foco. A ficha do contato está no painel.'
                : 'Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. A estrutura central não tem polígono: o mapa fica no estado inteiro. A ficha do contato está no painel.' }}" />

    {{-- Ficha do contato (fatia 3, passo 2 da #75): a última tela da navegação.
         O título é o dono mais específico — o setor, a unidade ou o fórum/Sede —
         porque o valor é o que se copia, não quem é; a unidade do setor fica no
         fio da trilha. O "voltar" é link, nunca `history.back()`: link direto e
         favorito chegam sem histórico. --}}
    <aside class="painel-mapa painel-local painel-contato" id="painel-mapa" aria-labelledby="painel-titulo">
        <x-voltar :href="$contato['dono']['url']" :para="$contato['dono']['rotuloVoltar'].' · '.$contato['dono']['nome']" />

        {{-- A Sede não pertence a Comarcas: o elo "Comarcas" só entra quando o
             local tem comarca. O contato da Sede em si não tem trilha; o de uma
             unidade ou setor da Sede mostra a Sede e a unidade acima do título. --}}
        @if ($contato['trilha']['comarca'] || $contato['trilha']['forum'] || $contato['trilha']['unidade'])
            <nav class="trilha" aria-label="Você está em">
                <ol>
                    @if ($contato['trilha']['comarca'])
                        <li><a href="{{ route('inicio') }}">Comarcas</a></li>
                        <li>
                            @if ($contato['trilha']['comarca']['foruns'] > 1)
                                <a href="{{ route('comarca', $contato['trilha']['comarca']['chave']) }}">{{ $contato['trilha']['comarca']['nome'] }}</a>
                            @else
                                <span class="trilha-texto">{{ $contato['trilha']['comarca']['nome'] }}</span>
                            @endif
                        </li>
                    @endif

                    @if ($contato['trilha']['forum'])
                        <li><a href="{{ route('local', $contato['trilha']['forum']['chave']) }}">{{ $contato['trilha']['forum']['nome'] }}</a></li>
                    @endif

                    @if ($contato['trilha']['unidade'])
                        <li><a href="{{ route('local', $contato['trilha']['unidade']['chave']) }}">{{ $contato['trilha']['unidade']['nome'] }}</a></li>
                    @endif
                </ol>
            </nav>
        @endif

        <header class="cabeca-contato">
            <div class="cabeca-dono">
                {{-- O título é o nó mais específico (setor, unidade ou o próprio
                     local) e leva à âncora dele; a unidade do setor está no fio. --}}
                <h1 id="painel-titulo" class="contato-dono">
                    <a href="{{ $contato['foco']['url'] }}">{{ $contato['foco']['nome'] }}</a>
                </h1>

                {{-- A estrela guarda o mesmo dono do título: o setor, quando o
                     contato é de setor — favoritar a ficha é favoritar o lugar
                     que ela mostra. --}}
                <x-favorito :chave="$contato['foco']['chave']" :nome="$contato['foco']['nome']" />
            </div>

            <p class="contato-rotulo">
                {{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif
            </p>

            <p class="contato-grande {{ $ehEmail ? 'contato-grande-email' : '' }}">{!! str_replace('@', '<wbr>@', e($contato['valor'])) !!}</p>
        </header>

        <div class="acoes-contato">
            <button class="botao-copiar acao-principal" type="button"
                    data-copiar="{{ $contato['valor'] }}"
                    aria-label="Copiar {{ $tipo }} {{ $contato['valor'] }}">
                <span class="rotulo-copiar">copiar</span>
            </button>

            {{-- Número mascarado não disca: `tel:` vazio abriria o discador sem
                 número, então o botão só existe quando há dígitos suficientes. --}}
            @if ($ehTelefone && ! $contato['mascarado'] && strlen($discavel) >= 8)
                <a class="acao-local so-celular" href="tel:{{ $discavel }}">
                    <x-icone nome="telefone" />
                    ligar
                </a>
            @endif

            @if ($ehWhatsapp && ! $contato['mascarado'] && strlen($zap) >= 10)
                <a class="acao-local" href="https://wa.me/{{ $zap }}" target="_blank" rel="noopener">
                    <x-icone nome="whatsapp" />
                    whatsapp<span class="sr-only"> (abre em nova aba)</span>
                </a>
            @elseif ($ehWhatsapp)
                <span class="acao-local acao-desligada" aria-disabled="true"
                      title="Número mascarado na demonstração: na base real abre o WhatsApp">
                    <x-icone nome="whatsapp" />
                    whatsapp
                </span>
            @endif

            @if ($ehEmail)
                <a class="acao-local" href="mailto:{{ $contato['valor'] }}">
                    <x-icone nome="email" />
                    abrir e-mail
                </a>
            @endif

            <button class="acao-local" type="button"
                    data-compartilhar
                    data-url="{{ route('contato', $contato['chave']) }}"
                    data-titulo="{{ $contato['foco']['nome'] }} · {{ $contato['valor'] }}">
                <x-icone nome="compartilhar" />
                compartilhar
            </button>
        </div>

        @if ($contato['vigencia'])
            <p class="selo-procedencia">
                {{ $contato['vigencia']['fonte'] }} · desde {{ $contato['vigencia']['desde'] }}
            </p>
        @endif

        @if ($contato['endereco'] !== '')
            <section class="bloco-local" aria-labelledby="titulo-onde">
                <h2 class="secao-titulo" id="titulo-onde">onde fica</h2>

                <p class="local-endereco">
                    {{ $contato['endereco'] }}@if ($contato['cep'] !== '')<span class="local-cep">CEP {{ $contato['cep'] }}</span>@endif
                </p>

                <div class="acoes-local">
                    <a class="acao-local" href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode(trim($contato['endereco'].' '.$contato['cep'])) }}"
                       target="_blank" rel="noopener">
                        <x-icone nome="externo" />
                        Google Maps<span class="sr-only"> (abre em nova aba)</span>
                    </a>

                    <button class="botao-copiar" type="button"
                            data-copiar="{{ trim($contato['endereco'].' '.$contato['cep']) }}"
                            aria-label="Copiar endereço de {{ $contato['foco']['nome'] }}">
                        <span class="rotulo-copiar">copiar</span>
                    </button>
                </div>

                @if ($contato['comarca'])
                    <p class="local-comarca">
                        comarca de
                        @if ($contato['comarca']['foruns'] > 1)
                            <a href="{{ route('comarca', $contato['comarca']['chave']) }}">{{ $contato['comarca']['nome'] }}</a>
                        @else
                            {{ $contato['comarca']['nome'] }}
                        @endif
                    </p>
                @endif
            </section>
        @endif

        @if ($contato['irmaos'])
            {{-- Mesmo cabeçalho recolhível dos contatos do local e dos setores:
                 o botão esconde só as linhas; rótulo e contagem ficam. Sem JS a
                 lista aparece aberta (`x-show` é leitura, não regra). --}}
            <section class="bloco-contatos bloco-recolhivel" aria-labelledby="titulo-irmaos"
                     x-data="{ aberto: true }">
                <h2 class="secao-titulo" id="titulo-irmaos">
                    <button class="secao-botao" type="button"
                            aria-expanded="true"
                            :aria-expanded="aberto ? 'true' : 'false'"
                            aria-controls="irmaos-lista"
                            @click="aberto = !aberto">
                        <span class="secao-nome">{{ $contato['irmaosRotulo'] }}</span>
                        <span class="secao-conta">{{ count($contato['irmaos']) }}</span>
                        <span class="secao-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                    </button>
                </h2>

                <div class="secao-corpo" id="irmaos-lista" x-show="aberto">
                    <ul class="lista-contatos">
                        @foreach ($contato['irmaos'] as $irmao)
                            <x-linha-contato :contato="$irmao" />
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        <x-voltar-topo />
    </aside>
@endsection
