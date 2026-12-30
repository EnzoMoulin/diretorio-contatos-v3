{{-- Fecha a gaveta do painel no celular (30/12/2026). Espelha o `.gaveta-fechar`
     da consulta: 44×44, o mesmo X de 20 px e o rótulo "Fechar navegação". Só
     aparece abaixo de 1024 px, quando a sidebar vira gaveta; no desktop o
     CSS a deixa em display:none. O `$store.sidebar` é o store do Alpine que
     os próprios botões da sidebar do Filament usam. --}}
<button
    type="button"
    class="ramal-fechar-gaveta"
    aria-label="Fechar navegação"
    x-on:click="$store.sidebar.close()"
>
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
         stroke-linecap="round" aria-hidden="true">
        <path d="m6 6 12 12M18 6 6 18" />
    </svg>
</button>
