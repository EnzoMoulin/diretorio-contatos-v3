<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Filament\Resources\Uteis\UtilResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListUteis extends ListRecords
{
    protected static string $resource = UtilResource::class;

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
