@props(['item', 'termo' => ''])

@php
    $tipo = (string) $item['tipo'];
    $valor = $item['valor'] !== null ? (string) $item['valor'] : null;
    $canal = $item['canal'] !== null ? (string) $item['canal'] : null;
    $contexto = $item['contexto'] !== null ? (string) $item['contexto'] : null;

    // O valor mascarado da demonstração nunca vira ação: o X não é número.
    $mascarado = $valor !== null && str_contains($valor, 'X');

    $icone = match ($tipo) {
        'comarca' => 'comarcas',
        'local' => 'local',
        'no' => 'setor',
        'util' => 'telefones',
        default => match (mb_strtolower((string) $canal)) {
            'ramal' => 'ramal',
            'e-mail', 'email' => 'email',
            'whatsapp' => 'whatsapp',
            default => 'telefone',
        },
    };

    // O destino é a tela que já existe: comarca, local (setor cai na unidade) e
    // ficha. Telefone útil com valor real continua acionando o canal — um toque
    // a menos; o mascarado, que não disca, abre a lista na âncora do número
    // (`/uteis`, fatia 3), onde estão o valor e a explicação.
    $destino = match ($tipo) {
        'comarca' => route('comarca', $item['chave']),
        'local', 'no' => route('local', $item['chave']),
        'contato' => route('contato', $item['chave']),
        'util' => match (true) {
            $mascarado => route('uteis').'#'.$item['chave'],
            mb_strtolower((string) $canal) === 'e-mail' => 'mailto:'.$valor,
            mb_strtolower((string) $canal) === 'whatsapp' && strlen(preg_replace('/\D/', '', (string) $valor)) >= 10 => 'https://wa.me/55'.preg_replace('/\D/', '', (string) $valor),
            strlen(preg_replace('/[^0-9+]/', '', (string) $valor)) >= 8 => 'tel:'.preg_replace('/[^0-9+]/', '', (string) $valor),
            default => route('uteis').'#'.$item['chave'],
        },
        default => null,
    };

    // Destino interno (a lista) usa chevron; canal externo usa o ícone de saída.
    $externo = $tipo === 'util' && $destino !== null && ! str_starts_with($destino, route('uteis').'#');

    // Contato e telefone útil mostram o número primeiro; comarca, local e nó
    // mostram o nome. O subtítulo é sempre a origem, nunca o nome repetido.
    $titulo = match ($tipo) {
        'contato' => $valor ?? $item['rotulo'],
        'util' => (string) $item['rotulo'],
        default => (string) $item['rotulo'],
    };

    $endereco = $item['endereco'] ?? null;
    $enderecoCasou = $tipo === 'local' && is_string($endereco) && $endereco !== ''
        && \App\Support\Realce::casa($endereco, (string) $termo);

    $meta = match ($tipo) {
        'contato' => trim(implode(' · ', array_filter([$canal, $contexto]))),
        'util' => trim(implode(' · ', array_filter([$canal, $valor]))),
        'local' => trim(implode(' · ', array_filter([(string) $contexto, $enderecoCasou ? (string) $endereco : '']))),
        default => (string) $contexto,
    };

    $mono = in_array($tipo, ['contato', 'util'], true);
@endphp

{{-- Linha da busca (item 5, passo 4): um componente porque os cinco tipos têm a
     mesma anatomia — ícone do que é, título e origem — e só o destino muda. --}}
<li>
    @if ($destino)
        <a class="linha-busca" href="{{ $destino }}">
    @else
        <span class="linha-busca">
    @endif

        <span class="busca-icone" aria-hidden="true"><x-icone :nome="$icone" /></span>

        <span class="linha-texto">
            <span class="busca-titulo {{ $mono ? 'busca-mono' : '' }}">{!! \App\Support\Realce::destacar((string) $titulo, (string) $termo) !!}</span>

            @if ($meta !== '')
                <span class="linha-meta">{!! \App\Support\Realce::destacar($meta, (string) $termo) !!}</span>
            @endif
        </span>

        @if ($destino)
            <span class="linha-seta" aria-hidden="true"><x-icone :nome="$externo ? 'externo' : 'chevron'" /></span>
        @endif

    @if ($destino)
        </a>
    @else
        </span>
    @endif
</li>
