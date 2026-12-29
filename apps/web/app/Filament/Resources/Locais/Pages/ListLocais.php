<?php

namespace App\Filament\Resources\Locais\Pages;

use App\Filament\Concerns\ListaSemTrilha;
use App\Filament\Resources\Locais\LocalResource;
use Filament\Resources\Pages\ListRecords;

class ListLocais extends ListRecords
{
    use ListaSemTrilha;

    protected static string $resource = LocalResource::class;

    public function legendaDaTabela(): string
    {
        $total = LocalResource::getEloquentQuery()->count();

        return sprintf(
            '%s %s · Sede e fóruns, por comarca',
            number_format($total, 0, ',', '.'),
            $total === 1 ? 'local' : 'locais',
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
