@extends('layouts.consulta')

@section('titulo', 'Ramal · favoritos')
@section('area-classe', 'area-favoritos')

@section('conteudo')
    {{-- Favoritos de nó (fatia 3, passo 4 da #75). A lista mora no navegador:
         nada é gravado no banco, e o recurso continua valendo no demo somente
         leitura. A página chega vazia do servidor; `favoritos.js` lê
         `ramal:favoritos` e resolve os códigos em /favoritos/dados. --}}
    <div class="favoritos" x-data="listaFavoritos('{{ route('favoritos.dados') }}')" x-init="carregar()">
        <header class="favoritos-cabeca">
            <p class="painel-olho">guardados neste navegador</p>
            <h1>Favoritos</h1>
            <p class="favoritos-texto">
                O favorito é sempre de lugar — fórum/órgão, unidade, setor, serviço de Telefones úteis ou a
                página inteira —, nunca de um contato: o contato muda de número, o lugar permanece. A lista
                fica neste navegador, sem conta e sem gravar no banco.
            </p>
        </header>

        <noscript>
            <p class="favoritos-vazio">
                A lista de favoritos fica neste navegador e precisa de JavaScript para aparecer.
            </p>
        </noscript>

        <div x-show="! pronto" x-cloak aria-live="polite">
            <p class="favoritos-vazio">carregando favoritos…</p>
        </div>

        <div x-show="pronto && erro" x-cloak>
            <p class="favoritos-vazio">
                Não foi possível carregar a lista agora. Recarregue a página para tentar de novo.
            </p>
        </div>

        <div x-show="vazio" x-cloak>
            <div class="favoritos-cartao">
                <p class="favoritos-cartao-titulo">Nenhum favorito ainda.</p>
                <p class="favoritos-texto">
                    Abra um fórum/órgão, uma unidade, um setor ou Telefones úteis e toque na estrela do cabeçalho — em Úteis, cada serviço tem a sua ao lado do nome.
                </p>
                <div class="favoritos-acoes">
                    <a class="favoritos-acao" href="{{ route('inicio') }}">Ver comarcas</a>
                    <a class="favoritos-acao" href="{{ route('local', 'MUN0000') }}">Ver sede</a>
                    <a class="favoritos-acao" href="{{ route('uteis') }}">Ver telefones úteis</a>
                </div>
            </div>
        </div>

        <div x-show="itens.length > 0" x-cloak>
            <p class="favoritos-conta" x-text="itens.length + (itens.length === 1 ? ' favorito' : ' favoritos')"></p>

            <ul class="favoritos-lista">
                <template x-for="item in itens" :key="item.chave">
                    <li class="favorito-item">
                        <a class="favorito-link" :href="item.url">
                            <span class="favorito-marca" aria-hidden="true"><x-icone nome="favoritos" /></span>

                            <span class="favorito-texto">
                                <span class="favorito-nome" x-text="item.nome"></span>
                                {{-- Lista (Telefones úteis) não tem contagem: `contatos`
                                     vem nulo do servidor e o trecho conta só quando há número. --}}
                                <span class="favorito-meta"
                                      x-text="item.tipo + ' · ' + item.contexto + (item.contatos === null
                                          ? ''
                                          : ' · ' + item.contatos + (item.contatos === 1 ? '\u00a0contato' : '\u00a0contatos'))"></span>
                            </span>

                            <span class="favorito-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
                        </a>

                        <button type="button" class="favorito-remover" @click="remover(item.chave)"
                                :aria-label="'Remover ' + item.nome + ' dos favoritos'"
                                title="Remover dos favoritos">
                            <x-icone nome="fechar" />
                        </button>
                    </li>
                </template>
            </ul>

            <p class="favoritos-nota" x-show="naoExistem > 0" x-cloak
               x-text="naoExistem === 1
                    ? 'Um favorito não existe mais neste diretório e saiu da lista.'
                    : naoExistem + ' favoritos não existem mais neste diretório e saíram da lista.'"></p>

            {{-- Os mesmos três destinos do estado vazio, sempre à mão no fim
                 da lista: trocar de lista não exige voltar ao topo da página. --}}
            <div class="favoritos-atalhos">
                <a class="favoritos-acao" href="{{ route('inicio') }}">Ver comarcas</a>
                <a class="favoritos-acao" href="{{ route('local', 'MUN0000') }}">Ver sede</a>
                <a class="favoritos-acao" href="{{ route('uteis') }}">Ver telefones úteis</a>
            </div>
        </div>

        <x-voltar-topo />
    </div>
@endsection
