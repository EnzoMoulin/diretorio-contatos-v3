<?php

namespace App\Filament\Resources\Contatos\Pages;

use App\Filament\Resources\Contatos\ContatoResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListContatos extends ListRecords
{
    protected static string $resource = ContatoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('novo')
                ->label('Novo contato')
                ->icon(Heroicon::OutlinedPlus)
                ->url(ContatoResource::getUrl('create'))
                ->visible(static fn (): bool => ContatoResource::canCreate()),
        ];
    }
}
