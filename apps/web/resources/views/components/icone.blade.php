@props(['nome' => 'comarcas'])

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($nome)
        @case('comarcas')
            {{-- Pino do protótipo: a aba é o mapa das comarcas, e o pino diz
                 "lugar" mais rápido que o mapa dobrado, que a 20 px virava três
                 losangos sem leitura. --}}
            <path d="M12 20.6c0 0-6.4-6-6.4-10.4a6.4 6.4 0 1 1 12.8 0c0 4.4-6.4 10.4-6.4 10.4Z" />
            <circle cx="12" cy="10" r="2.4" />
            @break

        @case('sede')
            {{-- O Palácio da Justiça: frontão, arquitrave, três colunas e o
                 embasamento. Substitui o prédio de dois volumes, que a 20 px
                 lia como duas caixas e não dizia "tribunal". --}}
            <path d="M3.4 9.2 12 4.1l8.6 5.1" />
            <path d="M2.2 9.2h19.6" />
            <path d="M6 12.2v5.5M12 12.2v5.5M18 12.2v5.5" />
            <path d="M3.4 20.1h17.2" />
            @break

        @case('telefones')
            <path d="M6.2 3.6h3l1.5 4-2 1.4a12.6 12.6 0 0 0 6.3 6.3l1.4-2 4 1.5v3a2 2 0 0 1-2.2 2A17.4 17.4 0 0 1 4.2 5.8a2 2 0 0 1 2-2.2Z" />
            @break

        @case('uteis')
            {{-- Fone com ondas de chamada (15/12/2026, décima rodada): o
                 telefone de disco das rodadas anteriores saiu porque o dono
                 não gostou do desenho; o bocal com as duas ondas diz "ligar /
                 atendimento" e se separa do bocal solto de Telefones pela
                 silhueta aberta das ondas no canto superior direito.
                 Em 16/12/2026 o glifo encolheu 0,81 em torno do centro para a
                 tinta (16,2 × 16,2) ficar do tamanho do bocal de Telefones
                 (16,2 × 16,2): sem a escala ele media 20 × 20 e lia maior que
                 a aba de cima. `non-scaling-stroke` mantém o traço 1,7. --}}
            <g transform="translate(12 12) scale(0.81) translate(-12 -12)">
                <path vector-effect="non-scaling-stroke" d="M13.832 16.568a1 1 0 0 0 1.213-.303l.355-.465A2 2 0 0 1 17 15h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2A18 18 0 0 1 2 4a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-.8 1.6l-.468.351a1 1 0 0 0-.292 1.233 14 14 0 0 0 6.392 6.384" />
                <path vector-effect="non-scaling-stroke" d="M14.05 2a9 9 0 0 1 8 7.94" />
                <path vector-effect="non-scaling-stroke" d="M14.05 6A5 5 0 0 1 18 10" />
            </g>
            @break

        @case('listas')
            {{-- Lista em três linhas: o traço curto é o marcador e o longo, o
                 item. Lê como listagem impressa e não repete o "#" de ramais
                 (19/12/2026). Tinta 16 × 14 unidades, a mesma altura do
                 envelope de E-mails. --}}
            <path d="M4 5h2M4 12h2M4 19h2" />
            <path d="M9.5 5h10.5M9.5 12h10.5M9.5 19h10.5" />
            @break

        @case('ramais')
            <path d="M9.5 3.5 7.5 20.5M16.5 3.5l-2 17M3.8 8.8h16.4M3 15.2h16.4" />
            @break

        @case('busca')
            <circle cx="10.5" cy="10.5" r="6.5" />
            <path d="m15.4 15.4 4.1 4.1" />
            @break

        @case('local')
            <path d="M4 20.5V8l8-4 8 4v12.5" />
            <path d="M2.5 20.5h19" />
            <path d="M9.5 20.5v-6h5v6" />
            @break

        @case('setor')
            <path d="m12 3.2 8 4.4-8 4.4-8-4.4 8-4.4Z" />
            <path d="m4 12 8 4.4 8-4.4" />
            <path d="m4 16.4 8 4.4 8-4.4" />
            @break

        @case('favoritos')
            <path d="m12 3.9 2.5 5.2 5.6.8-4 4 1 5.6-5.1-2.7-5.1 2.7 1-5.6-4-4 5.6-.8L12 3.9Z" />
            @break

        @case('gestao')
            <path d="M5 20.5V13M5 9.5V3.5M12 20.5v-9M12 7.5v-4M19 20.5v-4M19 12.5v-9" />
            <path d="M2.8 13h4.4M9.8 9.5h4.4M16.8 14.5h4.4" />
            @break

        @case('chevron')
            <path d="m9.5 5.5 6.5 6.5-6.5 6.5" />
            @break

        @case('voltar')
            <path d="M19 12H5" />
            <path d="m11 6-6 6 6 6" />
            @break

        @case('compartilhar')
            <circle cx="18" cy="5.5" r="2.5" />
            <circle cx="6" cy="12" r="2.5" />
            <circle cx="18" cy="18.5" r="2.5" />
            <path d="m8.3 10.7 7.4-4M8.3 13.3l7.4 4" />
            @break

        @case('link')
            <path d="M10.2 13.8a3.6 3.6 0 0 0 5.1 0l2.8-2.8a3.6 3.6 0 0 0-5.1-5.1l-1 1" />
            <path d="M13.8 10.2a3.6 3.6 0 0 0-5.1 0l-2.8 2.8a3.6 3.6 0 0 0 5.1 5.1l1-1" />
            @break

        @case('telefone')
            <path d="M6.2 3.5h3l1.3 3.6-2 1.4a11.5 11.5 0 0 0 5 5l1.4-2 3.6 1.3v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 4.2 5.7a2 2 0 0 1 2-2.2Z" />
            @break

        @case('ramal')
            <path d="M6 9h12M6 15h12" />
            <path d="M9 4 7 20M17 4l-2 16" />
            @break

        @case('email')
            <rect x="3" y="5" width="18" height="14" rx="2.5" />
            <path d="m4.5 7.5 7.1 5.2a1 1 0 0 0 1.2 0l7.1-5.2" />
            @break

        @case('whatsapp')
            <path d="M20 11.7A8 8 0 0 1 8.4 19L4 20l1-4.3A8 8 0 1 1 20 11.7Z" />
            <path d="M9.2 9.4c.4-.5.9-.4 1.2.1l.6 1a.8.8 0 0 1-.2 1l-.5.4a5.4 5.4 0 0 0 2.4 2.4l.4-.5a.8.8 0 0 1 1-.2l1 .6c.5.3.6.8.1 1.2a2.4 2.4 0 0 1-2.6.3 8 8 0 0 1-3.7-3.7 2.4 2.4 0 0 1 .3-2.6Z" />
            @break

        @case('externo')
            <path d="M14 4h6v6" />
            <path d="M20 4 11 13" />
            <path d="M19 14v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5" />
            @break

        @case('fechar')
            <path d="M6 6l12 12M18 6 6 18" />
            @break

        @case('impressora')
            <path d="M7 8V3.5h10V8" />
            <rect x="3.5" y="8" width="17" height="8.5" rx="2" />
            <path d="M7 13h10v7.5H7z" />
            <path d="M17.5 11h.01" />
            @break

        @case('alerta')
            <path d="M12 3.6 21 20H3L12 3.6Z" />
            <path d="M12 9.4v4.8M12 17.4h.01" />
            @break

        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>
