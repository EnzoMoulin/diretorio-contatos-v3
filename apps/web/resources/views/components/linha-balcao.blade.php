@props(['item', 'termo' => ''])

@php
    $tipo = (string) $item['tipo'];
    $valor = $item['valor'] !== null ? (string) $item['valor'] : null;
    $canal = $item['canal'] !== null ? (string) $item['canal'] : null;
    $contexto = $item['contexto'] !== null ? (string) $item['contexto'] : null;

    // O valor mascarado da demonstração nunca disca, mas o botão de copiar
    // copia o que está na tela — o mesmo que a ficha do contato faz.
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

    // Mesmo destino de `linha-busca`: a tela que já existe, e o telefone útil
    // real aciona o canal em vez de abrir uma página intermediária.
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

    $externo = $tipo === 'util' && $destino !== null && ! str_starts_with($destino, route('uteis').'#');

    $titulo = match ($tipo) {
        'contato' => $valor ?? $item['rotulo'],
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
    $copiavel = $valor !== null && $valor !== '' && in_array($tipo, ['contato', 'util'], true);

    $rotuloCanal = match (mb_strtolower((string) $canal)) {
        'telefone' => 'telefone',
        'e-mail', 'email' => 'e-mail',
        'ramal' => 'ramal',
        'whatsapp' => 'WhatsApp',
        default => 'contato',
    };
@endphp

{{-- Linha do modo balcão (backlog 07): mesma anatomia de `linha-busca`, mas o
     valor copiável fica ao lado do alvo, num botão separado — o toque em
     "copiar telefone/e-mail" não abre a ficha. O ícone e o destino seguem a
     mesma regra de `linha-busca`; mude os dois juntos. --}}
<li class="balcao-item {{ $copiavel ? 'balcao-item--copia' : '' }}">
    @if ($destino)
        <a class="balcao-alvo" href="{{ $destino }}">
    @else
        <span class="balcao-alvo">
    @endif

        <span class="busca-icone" aria-hidden="true"><x-icone :nome="$icone" /></span>

        <span class="balcao-texto">
            <span class="balcao-titulo {{ $mono ? 'balcao-mono' : '' }}">{!! \App\Support\Realce::destacar((string) $titulo, (string) $termo) !!}</span>

            @if ($meta !== '')
                <span class="balcao-meta">{!! \App\Support\Realce::destacar($meta, (string) $termo) !!}</span>
            @endif
        </span>

        @if ($mascarado)
            <span class="sr-only">valor mascarado na demonstração</span>
        @endif

        {{-- Com botão de copiar, a seta sai: o valor já é o alvo da ficha e o
             espaço extra é o que faz o e-mail caber no celular. --}}
        @if ($destino && ! $copiavel)
            <span class="linha-seta" aria-hidden="true"><x-icone :nome="$externo ? 'externo' : 'chevron'" /></span>
        @endif

    @if ($destino)
        </a>
    @else
        </span>
    @endif

    @if ($copiavel)
        <button class="botao-copiar balcao-copiar" type="button" data-copiar="{{ $valor }}"
                aria-label="Copiar {{ $rotuloCanal }} {{ $valor }}">
            <span class="rotulo-copiar">copiar {{ $rotuloCanal }}</span>
        </button>
    @endif
</li>
