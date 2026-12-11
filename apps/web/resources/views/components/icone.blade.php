@props(['nome' => 'comarcas'])

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($nome)
        @case('comarcas')
            <path d="M3 6.6 9 4.2l6 2.4 6-2.4v13.2l-6 2.4-6-2.4-6 2.4V6.6Z" />
            <path d="M9 4.2v13.2M15 6.6v13.2" />
            @break

        @case('sede')
            <path d="M4 20.5V9.5h9v11" />
            <path d="M13 13.5h6.5v7" />
            <path d="M2.5 20.5h19" />
            <path d="M7 12.5h3M7 16h3M15.5 16.5h1.5" />
            @break

        @case('telefones')
            <path d="M6.2 3.6h3l1.5 4-2 1.4a12.6 12.6 0 0 0 6.3 6.3l1.4-2 4 1.5v3a2 2 0 0 1-2.2 2A17.4 17.4 0 0 1 4.2 5.8a2 2 0 0 1 2-2.2Z" />
            @break

        @case('ramais')
            <path d="M9.5 3.5 7.5 20.5M16.5 3.5l-2 17M3.8 8.8h16.4M3 15.2h16.4" />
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

        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>
