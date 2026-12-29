<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

/**
 * A primeira tela do painel. O Filament a chamava de "Painel de Controle"
 * (o nome do backoffice inteiro); aqui a aba e o título dizem o que a tela
 * é: o dashboard com o resumo, a fila e as últimas mudanças.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Visão geral';

    protected static ?string $title = 'Visão geral';

    public function getSubheading(): string|Htmlable|null
    {
        return 'Resumo da base, fila de trabalho e últimas mudanças';
    }
}
