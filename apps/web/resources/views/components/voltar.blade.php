@props(['href', 'para' => null])

{{-- Botão de voltar dos painéis: pílula única, mesmo alvo de toque e mesmo
     lugar em todas as telas que têm um painel anterior. O destino é sempre um
     link (nunca `history.back()`): página aberta por link direto não tem
     histórico. --}}
<a class="botao-voltar" href="{{ $href }}"
   @if ($para) title="Voltar para {{ $para }}" aria-label="Voltar para {{ $para }}" @endif>
    <x-icone nome="voltar" />
    voltar
</a>
