<?php

namespace App\Filament\Resources\Nos\Pages;

use App\Filament\Concerns\ListaSemTrilha;
use App\Filament\Resources\Nos\NoResource;
use Filament\Resources\Pages\ListRecords;

class ListNos extends ListRecords
{
    use ListaSemTrilha;

    protected static string $resource = NoResource::class;

    public function legendaDaTabela(): string
    {
        $total = NoResource::getEloquentQuery()->count();

        return sprintf(
            '%s %s · divisão de cada local',
            number_format($total, 0, ',', '.'),
            $total === 1 ? 'unidade' : 'unidades',
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
