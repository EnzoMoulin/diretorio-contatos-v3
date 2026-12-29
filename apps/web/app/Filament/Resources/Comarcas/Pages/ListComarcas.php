<?php

namespace App\Filament\Resources\Comarcas\Pages;

use App\Filament\Resources\Comarcas\ComarcaResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListComarcas extends ListRecords
{
    protected static string $resource = ComarcaResource::class;

    public function getSubheading(): string|Htmlable|null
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
