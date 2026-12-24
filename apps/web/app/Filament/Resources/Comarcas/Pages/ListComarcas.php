<?php

namespace App\Filament\Resources\Comarcas\Pages;

use App\Filament\Resources\Comarcas\ComarcaResource;
use Filament\Resources\Pages\ListRecords;

class ListComarcas extends ListRecords
{
    protected static string $resource = ComarcaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
