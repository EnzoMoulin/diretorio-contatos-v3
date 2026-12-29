<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Filament\Concerns\ListaSemTrilha;
use App\Filament\Resources\Uteis\UtilResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUteis extends ListRecords
{
    use ListaSemTrilha;

    protected static string $resource = UtilResource::class;

    public function legendaDaTabela(): string
    {
        $consulta = UtilResource::getEloquentQuery();
        $numeros = (clone $consulta)->count();
        $servicos = (clone $consulta)->distinct()->count('nome');

        return sprintf(
            '%s %s em %s %s',
            number_format($numeros, 0, ',', '.'),
            $numeros === 1 ? 'número' : 'números',
            number_format($servicos, 0, ',', '.'),
            $servicos === 1 ? 'serviço' : 'serviços',
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('novo')
                ->label('Novo telefone útil')
                ->icon(Heroicon::OutlinedPlus)
                ->url(UtilResource::getUrl('create'))
                ->visible(static fn (): bool => UtilResource::canCreate()),
        ];
    }
}
