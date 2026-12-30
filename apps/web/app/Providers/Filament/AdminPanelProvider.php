<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login;
use App\Filament\Pages\Conferencia;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\Historico;
use App\Filament\Pages\Pedidos;
use App\Filament\Resources\Comarcas\Pages\ListComarcas;
use App\Filament\Resources\Contatos\Pages\ListContatos;
use App\Filament\Resources\Locais\Pages\ListLocais;
use App\Filament\Resources\Nos\Pages\ListNos;
use App\Filament\Resources\Uteis\Pages\ListUteis;
use App\Filament\Resources\Usuarios\Pages\ListUsuarios;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('Ramal · gestão')
            // O bloco visível é o mesmo da consulta (glifo R de 26 px, "Ramal"
            // de 17 px, 9 px de vão e o descritor oficial a partir de 1320 px);
            // o selo "gestão" saiu do lockup e mora no canto direito, antes do
            // avatar, no slot em que a consulta põe o "Demonstração" (29/12/2026).
            // O `brandName` fica para o `<title>` ("Visão geral - Ramal · gestão").
            ->brandLogo(new HtmlString(
                '<span class="ramal-logo-nome">Ramal</span>'
                .'<span class="ramal-logo-desc">Contatos do Judiciário do Espírito Santo</span>'
            ))
            ->brandLogoHeight('1.625rem')
            // O hook é renderizado dentro de `.fi-topbar-end` em toda página do
            // painel (o `USER_MENU_BEFORE` mora no menu do avatar, não na barra).
            ->renderHook(
                PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                fn (): View => view('filament.partials.selo-gestao'),
            )
            // O botão de fechar a gaveta no celular entra depois do logo, dentro
            // do `.fi-sidebar-header`; o CSS o mostra só abaixo de 1024 px
            // (30/12/2026), espelhando o `.gaveta-fechar` da consulta.
            ->renderHook(
                PanelsRenderHook::SIDEBAR_LOGO_AFTER,
                fn (): View => view('filament.partials.fechar-gaveta'),
            )
            // Caminho relativo de propósito: `asset()` monta a URL com o `APP_URL`
            // do painel (http em produção) e o browser bloqueia o ícone por
            // conteúdo misturado. A consulta já usa `/favicon.svg` no mesmo formato.
            ->favicon('/favicon.svg')
            // Tema próprio (Vite + Tailwind 4): o CSS do Filament mais a
            // entrada do painel com a identidade do Ramal e a dupla tipográfica
            // do site. Os assets do Filament (app.css, livewire, Inter local)
            // saem de `php artisan filament:assets` no build da imagem.
            ->viteTheme([
                'resources/css/filament/admin/theme.css',
                'resources/js/filament/admin.js',
            ])
            ->colors([
                'primary' => Color::Teal,
            ])
            // O painel tem só dois temas, como a consulta (28/12/2026): o
            // "sistema" saiu do seletor (o botão some na view do switcher) e
            // o escuro é o padrão mesmo com o SO em claro, a regra do site.
            ->defaultThemeMode(ThemeMode::Dark)
            ->navigationGroups([
                'Estrutura',
                'Canais',
                'Controle',
            ])
            ->navigationItems([
                NavigationItem::make('Voltar para a consulta')
                    ->url('/')
                    ->icon(Heroicon::OutlinedArrowLeft)
                    ->sort(-1),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            // A Visão geral é um dashboard de verdade (28/12/2026): os
            // widgets de `app/Filament/Widgets` (resumo da base, fila de
            // trabalho e últimas mudanças) substituíram o cartão de boas-vindas
            // do Filament, que só repetia o avatar e o "Sair" da topbar.
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * O resumo da listagem ("69 comarcas · divisão territorial do estado")
     * vira legenda da tabela, na faixa da busca, no lugar do subtítulo
     * grande sob o título (29/12/2026). O texto continua vindo de
     * `legendaDaTabela()` de cada página; o hook só o leva para dentro da
     * toolbar. Vale para as seis listas de recursos e para Conferência,
     * Histórico e Pedidos de acesso (29/12/2026), as nove abas com tabela.
     */
    public function boot(): void
    {
        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn (): View => view('filament.tables.legenda'),
            scopes: [
                ListComarcas::class,
                ListLocais::class,
                ListNos::class,
                ListContatos::class,
                ListUteis::class,
                ListUsuarios::class,
                Conferencia::class,
                Historico::class,
                Pedidos::class,
            ],
        );
    }
}
