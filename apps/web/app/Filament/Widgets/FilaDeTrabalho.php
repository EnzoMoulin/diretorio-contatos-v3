<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Conferencia;
use App\Filament\Pages\Pedidos;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * A fila de trabalho do painel: o progresso da Conferência e os Pedidos de
 * acesso aguardando decisão. As contagens e os textos são os mesmos do
 * subtítulo das duas telas (`Conferencia::subtitulo()`, `Pedidos::subtitulo()`),
 * sobre a base inteira, não a página filtrada; os cartões levam até elas.
 * A fila da Conferência é pública para quem entra no painel; os Pedidos só o
 * ADMIN decide (a tela é de leitura para o resto).
 */
class FilaDeTrabalho extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected static ?bool $isLazyLoaded = false;

    protected ?string $heading = 'Fila de trabalho';

    protected int|array|null $columns = [
        'default' => 1,
        'lg' => 2,
    ];

    protected function getStats(): array
    {
        $conferencia = Conferencia::numeros();
        $pedidos = Pedidos::numeros();

        return [
            Stat::make(
                'Conferência',
                $conferencia['com_documento'] > 0
                    ? sprintf('%d%%', (int) round($conferencia['conferidos'] * 100 / $conferencia['com_documento']))
                    : '—',
            )
                ->description(Conferencia::subtitulo())
                ->icon(Heroicon::OutlinedCheckBadge)
                ->url(Conferencia::getUrl()),

            Stat::make('Pedidos de acesso', number_format($pedidos['pendentes'], 0, ',', '.'))
                ->description(Pedidos::subtitulo())
                ->icon(Heroicon::OutlinedInboxArrowDown)
                ->url(Pedidos::getUrl()),
        ];
    }
}
