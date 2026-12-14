@extends('layouts.consulta')

@section('titulo', 'Ramal · '.$municipio['nome'].' · sem comarca')
@section('corpo-classe', 'rota-mapa')
@section('area-classe', 'area-mapa')

@section('conteudo')
    <x-mapa :comarcas="$mapa"
            :pinos="$pinos"
            :legenda="$legenda"
            :destaque="$municipio['ibge']"
            rotulo="Mapa do Espírito Santo com o município de {{ $municipio['nome'] }} destacado"
            descricao="Mapa vetorial dos 78 municípios do Espírito Santo, pela malha do IBGE. O município de {{ $municipio['nome'] }} está hachurado e contornado porque a base não registra comarca que o atenda. As comarcas vizinhas continuam no mapa e no painel." />

    {{-- Município sem comarca (fatia 3, passo 5 da #75): o estado vazio é uma
         afirmação sobre o dado, não uma página de erro. O mapa fica no estado
         inteiro e o polígono mantém a hachura, com contorno tracejado — a
         ausência é local, e a vizinhança continua visível. --}}
    <aside class="painel-mapa painel-municipio" id="painel-mapa" aria-labelledby="painel-titulo">
        <x-voltar :href="route('inicio')" para="as comarcas" />

        <header class="cabeca-municipio">
            <p class="painel-olho">Espírito Santo</p>
            <h1 id="painel-titulo">
                {{ $municipio['nome'] }} <span class="municipio-uf">· ES</span>
            </h1>
            <p class="comarca-chave">
                município
                <span aria-hidden="true">·</span>
                IBGE {{ $municipio['ibge'] }}
            </p>
        </header>

        <h2 class="municipio-titulo">Sem comarca declarada nesta base</h2>

        <div class="municipio-aviso" role="note">
            <x-icone nome="alerta" />
            <p>
                O município tem polígono no mapa, mas a base não registra qual comarca o atende.
                O diretório não preenche esse vínculo por conta própria — é melhor não responder do que responder errado.
            </p>
        </div>

        <p class="municipio-nota">
            O Espírito Santo tem {{ $municipio['municipios'] }} municípios.
            @if ($municipio['comComarca'] === 0)
                Esta base não registra comarca para nenhum deles; os {{ $municipio['semComarca'] }} não têm comarca própria no registro.
            @elseif ($municipio['semComarca'] === 1)
                Esta base registra comarca para {{ $municipio['comComarca'] }} deles; este é o único sem comarca própria no registro.
            @else
                Esta base registra comarca para {{ $municipio['comComarca'] }} deles; os outros {{ $municipio['semComarca'] }} não têm comarca própria no registro.
            @endif
            O vínculo com uma comarca vizinha pode existir, mas não está declarado — e o diretório não o inventa.
        </p>

        <a class="acao-local voltar-municipio" href="{{ route('inicio') }}">
            <x-icone nome="voltar" />
            Ver todas as comarcas
        </a>

        <x-voltar-topo />
    </aside>
@endsection
