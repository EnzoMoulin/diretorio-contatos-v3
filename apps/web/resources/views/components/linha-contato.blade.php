@props(['contato'])

@php
    $tipo = mb_strtolower($contato['tipo']);
    $icone = match ($tipo) {
        'ramal' => 'ramal',
        'e-mail', 'email' => 'email',
        'whatsapp' => 'whatsapp',
        default => 'telefone',
    };
    // O valor mascarado da demonstração nunca vira ação: o X não é número.
    $mascarado = str_contains($contato['valor'], 'X');
@endphp

{{-- Linha de contato da página do local e da ficha: valor primeiro, tipo e
     descrição embaixo, cópia à direita. O alvo (ícone, texto e seta) é um link
     para /contato/{chave} — a ficha é a última tela da navegação; a cópia fica
     fora do link para o toque no botão não abrir a ficha. --}}
<li class="linha-contato">
    <a class="linha-contato-alvo" href="{{ route('contato', $contato['chave']) }}">
        <span class="contato-icone" aria-hidden="true"><x-icone :nome="$icone" /></span>

        <span class="contato-texto">
            <span class="contato-valor">{{ $contato['valor'] }}</span>
            <span class="contato-tipo">{{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif</span>
        </span>

        @if ($mascarado)
            <span class="sr-only">valor mascarado na demonstração</span>
        @endif

        <span class="linha-seta" aria-hidden="true"><x-icone nome="chevron" /></span>
    </a>

    <button class="botao-copiar" type="button" data-copiar="{{ $contato['valor'] }}"
            aria-label="Copiar {{ $tipo }} {{ $contato['valor'] }}">
        <span class="rotulo-copiar">copiar</span>
    </button>
</li>
