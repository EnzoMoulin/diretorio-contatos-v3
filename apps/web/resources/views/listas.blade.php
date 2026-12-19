@extends('layouts.consulta')

@section('titulo', 'Ramal · listas')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            rotulo="Mapa do Espírito Santo com as comarcas e os contatos"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. As listas não pertencem a uma comarca e não aparecem no mapa: estão no painel." />

    {{-- Listas (19/12/2026): as folhas A4 moravam num bloco no fim de
         `/uteis`; com item próprio no rail, a página é só o índice. O painel
         segue o cabeçalho das outras telas de consulta — título, rótulo e
         ação (copiar link) — sem o "voltar": com "Listas" no rail, a página é
         destino. Cada cartão é uma folha: ícone do canal, nome, a linha do
         que ela traz e, à direita, a contagem do recorte inteiro que abre na
         folha. --}}
    <aside class="painel-mapa painel-listas" id="painel-mapa" aria-labelledby="painel-titulo">
        <header class="cabeca-listas cabeca-topo">
            <div class="cabeca-titulo">
                <h1 id="painel-titulo">Listas</h1>
                <p class="painel-linha">As listagens do diretório em folha A4 — abrem sem os controles da tela, prontas para imprimir ou salvar em PDF.</p>
            </div>

            <div class="cabeca-acoes">
                <button type="button" class="botao-copiar botao-copia-link"
                        data-copiar="{{ route('listas') }}"
                        aria-label="Copiar link de Listas"
                        title="Copiar link">
                    <x-icone nome="link" />
                    <span class="rotulo-copiar">copiar link</span>
                </button>
            </div>
        </header>

        <section aria-labelledby="titulo-folhas">
            <h2 class="secao-titulo" id="titulo-folhas">
                folhas para imprimir
                <span class="secao-conta">{{ count($folhas) }}</span>
            </h2>

            <ul class="lista-folhas">
                @foreach ($folhas as $folha)
                    <li>
                        <a class="folha-item" href="{{ route($folha['rota']) }}">
                            <span class="folha-icone" aria-hidden="true"><x-icone :nome="$folha['icone']" /></span>
                            <span class="folha-texto">
                                <span class="folha-nome">{{ $folha['nome'] }}</span>
                                <span class="folha-desc">{{ $folha['descricao'] }}</span>
                            </span>
                            <span class="folha-conta">
                                <span class="folha-total">{{ number_format($folha['total'], 0, ',', '.') }}</span>
                                <span class="folha-meta">folha A4</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <x-voltar-topo />
    </aside>
@endsection
