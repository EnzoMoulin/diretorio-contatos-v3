<?php

namespace App\Filament\Resources\Nos\Pages;

use App\Filament\Resources\Nos\NoResource;
use Filament\Resources\Pages\ListRecords;

class ListNos extends ListRecords
{
    protected static string $resource = NoResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
