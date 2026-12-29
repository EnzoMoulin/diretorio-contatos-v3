<?php

namespace App\Filament\Resources\Comarcas\Pages;

use App\Filament\Concerns\ListaSemTrilha;
use App\Filament\Resources\Comarcas\ComarcaResource;
use Filament\Resources\Pages\ListRecords;

class ListComarcas extends ListRecords
{
    use ListaSemTrilha;

    protected static string $resource = ComarcaResource::class;

    public function legendaDaTabela(): string
    {
        $total = ComarcaResource::getEloquentQuery()->count();

        return sprintf(
            '%s %s · divisão territorial do estado',
            number_format($total, 0, ',', '.'),
            $total === 1 ? 'comarca' : 'comarcas',
        );
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
