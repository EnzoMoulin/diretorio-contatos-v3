<?php

namespace App\Filament\Resources\Contatos\Pages;

use App\Filament\Resources\Contatos\ContatoResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class ListContatos extends ListRecords
{
    protected static string $resource = ContatoResource::class;

    public function getSubheading(): string|Htmlable|null
    {
        $total = ContatoResource::getEloquentQuery()->count();

        return sprintf(
            '%s %s · telefone, WhatsApp, ramal e e-mail',
            number_format($total, 0, ',', '.'),
            $total === 1 ? 'contato' : 'contatos',
        );
    }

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
