<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Filament\Resources\Uteis\UtilResource;
use Filament\Resources\Pages\ListRecords;

class ListUteis extends ListRecords
{
    protected static string $resource = UtilResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
