<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

/**
 * A primeira tela do painel. O Filament a chamava de "Painel de Controle"
 * (o nome do backoffice inteiro); aqui a aba e o título dizem o que a tela
 * é: o dashboard com o resumo, a fila e as últimas mudanças.
 *
 * Sem subtítulo (29/12/2026): "Resumo da base, fila de trabalho e últimas
 * mudanças" só repetia, na mesma ordem, os três títulos das seções abaixo.
 */
class Dashboard extends BaseDashboard
{
    protected static ?string $navigationLabel = 'Visão geral';

    protected static ?string $title = 'Visão geral';
}
