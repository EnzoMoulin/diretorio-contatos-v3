{{--
    Seletor de tema do painel com dois estados (28/12/2026): o Filament oferece
    claro, escuro e sistema, mas "sistema" só repetia o claro num SO em modo
    claro e reabria a porta para o `prefers-color-scheme`, que a consulta não
    usa — lá o escuro é o padrão e o claro é escolha gravada. A view copia a do
    vendor (filament-panels::components.theme-switcher.index) sem o terceiro
    botão; o `admin.js` continua levando a escolha para `ramal:tema`.
--}}
@php
    use Filament\Support\Icons\Heroicon;
@endphp

<div
    x-data="{ theme: null }"
    x-init="
        $watch('theme', () => {
            $dispatch('theme-changed', theme)
        })

        theme = (() => {
            const salvo = localStorage.getItem('filament:theme:mode')

            return salvo === 'light' || salvo === 'dark'
                ? salvo
                : @js(filament()->getDefaultThemeMode()->value)
        })()
    "
    role="group"
    aria-label="{{ __('filament-panels::layout.actions.theme_switcher.label') }}"
    class="fi-theme-switcher"
>
    <x-filament-panels::theme-switcher.button
        :icon="Heroicon::Sun"
        theme="light"
    />

    <x-filament-panels::theme-switcher.button
        :icon="Heroicon::Moon"
        theme="dark"
    />
</div>
