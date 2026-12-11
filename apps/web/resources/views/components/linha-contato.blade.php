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

{{-- Linha de contato da página do local: valor primeiro, tipo e descrição
     embaixo, cópia à direita — o chevron e o link para /contato/{chave} entram
     no passo seguinte do plano. Aqui o valor é texto: link que ainda não abre é
     pior do que texto legível. --}}
<li class="linha-contato">
    <span class="contato-icone" aria-hidden="true"><x-icone :nome="$icone" /></span>

    <span class="contato-texto">
        <span class="contato-valor">{{ $contato['valor'] }}</span>
        <span class="contato-tipo">{{ $contato['tipo'] }}@if ($contato['descricao'] !== '') · {{ $contato['descricao'] }}@endif</span>
    </span>

    @if ($mascarado)
        <span class="sr-only">valor mascarado na demonstração</span>
    @endif

    <button class="botao-copiar" type="button" data-copiar="{{ $contato['valor'] }}"
            aria-label="Copiar {{ $tipo }} {{ $contato['valor'] }}">
        <span class="rotulo-copiar">copiar</span>
    </button>
</li>
