{{--
    Corpo da ficha A4: blocos em duas colunas (ou uma, no `--curta`).
    Recebe `$blocos` (titulo, contatos e, quando há, grupo),
    `$canalImpressao` (null na ficha inteira e na folha da comarca),
    `$vazio` (texto quando não há bloco).

    Segmentação (21/12/2026): cada bloco é uma tabela e o cabeçalho mora no
    `<thead>`. O Chromium repete o `thead` no alto de cada folha em que a
    tabela continua (em quebra de coluna dentro da mesma folha ele não
    repete) e só quebra a tabela quando falta espaço — o bloco de 10 ramais da
    Sede não pula mais inteiro para a coluna seguinte deixando meia folha em
    branco, e um bloco que cabe inteiro nunca é partido em dois pedaços com
    "continua" um embaixo do outro. Bloco com até 2 linhas ganha
    `ficha-bloco--breve` e não parte (`break-inside: avoid`): senão o título
    fica no pé de uma coluna e a linha órfã abre a coluna seguinte sem
    cabeçalho (medido na comarca de Vila Velha, pág. 4, em 21/12/2026). No
    `--curta` (uma coluna, folha quase vazia) o cabeçalho não precisa repetir,
    mas a tabela é a mesma: o corte só acontece se o bloco não couber.
--}}
@php
    // Setor homogêneo sobe o tipo para o título e não repete em cada linha
    // (plano §5.5); setor misto mantém o tipo ao lado do valor. Bloco sem
    // contato não tem tipo.
    $tipoUnico = static function (array $contatos): ?string {
        $tipos = [];

        foreach ($contatos as $contato) {
            $tipos[$contato['tipo']] = true;
        }

        return count($tipos) === 1 ? (string) array_key_first($tipos) : null;
    };
@endphp

@forelse ($blocos as $bloco)
    @php
        $tipo = $tipoUnico($bloco['contatos']);
        $grupo = $bloco['grupo'] ?? null;
    @endphp

    @if ($grupo !== null)
        {{-- O grupo do fórum (folha da comarca) abre a seção atravessando as
             duas colunas: é o que diz que os blocos seguintes, nas duas
             colunas, são do mesmo fórum. --}}
        <header class="ficha-grupo">
            <div class="ficha-grupo-identidade">
                <h3 class="ficha-grupo-nome">{{ $grupo['nome'] }}</h3>

                @if ($grupo['endereco'] !== null && $grupo['endereco'] !== '')
                    <p class="ficha-grupo-end">{{ $grupo['endereco'] }}</p>
                @endif
            </div>

            <p class="ficha-grupo-conta">
                @if ($grupo['unidades'] === 0)
                    {{-- O grupo é do fórum; sem unidade no recorte (contatos
                         pendurados direto no fórum), "0 unidades" só atrapalha
                         a leitura. --}}
                    {{ $grupo['contatos'] }} {{ $canalImpressao === null
                        ? ($grupo['contatos'] === 1 ? 'contato' : 'contatos')
                        : ($grupo['contatos'] === 1 ? $canalImpressao['singular'] : $canalImpressao['plural']) }} do fórum
                @elseif ($canalImpressao === null)
                    {{ $grupo['unidades'] }} {{ $grupo['unidades'] === 1 ? 'unidade' : 'unidades' }}
                    · {{ $grupo['contatos'] }} {{ $grupo['contatos'] === 1 ? 'contato' : 'contatos' }}
                @else
                    {{-- No recorte, as duas contas são as do canal (o grupo
                         só existe se alguma coisa dele sobrou); a segunda fala
                         o nome do canal, não "contatos". --}}
                    {{ $grupo['unidades'] }} {{ $grupo['unidades'] === 1 ? 'unidade' : 'unidades' }}
                    · {{ $grupo['contatos'] }} {{ $grupo['contatos'] === 1 ? $canalImpressao['singular'] : $canalImpressao['plural'] }}
                @endif
            </p>
        </header>
    @endif

    <table class="ficha-bloco{{ count($bloco['contatos']) <= 2 ? ' ficha-bloco--breve' : '' }}">
        <thead>
            <tr>
                <th colspan="2" class="ficha-bloco-cabeca">
                    <h3 class="ficha-bloco-titulo">
                        <span class="ficha-bloco-nome">
                            {{-- O espaço antes de "›" pode quebrar, mas o separador fica
                                 com o termo seguinte: nunca sobra um "›" pendurado no fim
                                 da linha. --}}
                            {{ str_replace(' › ', " ›\u{00A0}", $bloco['titulo']) }}
                        </span>
                        <span class="ficha-bloco-conta">
                            @if ($tipo !== null && $canalImpressao === null)<em>{{ $tipo }}</em> · @endif{{ count($bloco['contatos']) }}
                        </span>
                    </h3>
                </th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bloco['contatos'] as $contato)
                @php
                    // Bloco só de ramal: o número fica à esquerda, como todos os
                    // valores da ficha; o papel vai à direita e só quando não
                    // repete o nome do bloco (aí já está dito no título).
                    $ehRamal = $tipo === 'Ramal';
                    $ultimo = trim((string) preg_replace('/^.* › /u', '', $bloco['titulo']));

                    // E-mail e valor comprido ganham a linha inteira: em
                    // duas colunas de 78 mm o endereço não cabe ao lado do
                    // rótulo.
                    $larga = $contato['tipo'] === 'E-mail' || mb_strlen($contato['valor']) > 32;
                    $mostrarPapel = ! $ehRamal
                        || ($contato['descricao'] !== ''
                            && mb_strtolower($contato['descricao']) !== mb_strtolower($ultimo));
                @endphp
                <tr class="ficha-linha{{ $larga ? ' ficha-linha--larga' : '' }}">
                    <td colspan="2" class="ficha-celula">
                        <div class="ficha-linha-conteudo">
                            @if ($ehRamal)
                                <span class="ficha-valor">{{ $contato['valor'] }}</span>
                                @if ($mostrarPapel)
                                    <span class="ficha-canal">{{ $contato['descricao'] }}</span>
                                @endif
                            @else
                                <span class="ficha-valor">{{ $contato['valor'] }}</span>
                                <span class="ficha-canal">
                                    @if ($tipo === null)
                                        {{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif
                                    @else
                                        {{ $contato['descricao'] }}
                                    @endif
                                </span>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="2" class="ficha-celula">
                        <p class="ficha-vazio">sem canal cadastrado</p>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@empty
    @if (! empty($vazio))
        <p class="ficha-vazio">{{ $vazio }}</p>
    @endif
@endforelse
