{{-- As folhas A4 do recorte onde se está (19/12/2026): uma folha por canal —
     telefones, WhatsApp, e-mails e ramais —, na ordem do catálogo, com o
     lugar à esquerda e o contato à direita. O recorte vai pela URL, como nas
     folhas de /listas; não há tela nem controle novo. A `params` é o eixo do
     recorte: `comarca` na página da comarca, `local` no fórum/Sede e `no` na
     unidade. --}}
@props(['params' => []])

<nav class="folhas-recorte" aria-labelledby="titulo-folhas-recorte">
    <h2 class="secao-titulo" id="titulo-folhas-recorte">folhas A4</h2>
    <ul class="folhas-recorte-lista">
        <li><a class="acao-local" href="{{ route('canal.telefones.impressao', $params) }}">Telefones</a></li>
        <li><a class="acao-local" href="{{ route('canal.whatsapp.impressao', $params) }}">WhatsApp</a></li>
        <li><a class="acao-local" href="{{ route('canal.emails.impressao', $params) }}">E-mails</a></li>
        <li><a class="acao-local" href="{{ route('ramais.impressao', $params) }}">Ramais</a></li>
    </ul>
</nav>
