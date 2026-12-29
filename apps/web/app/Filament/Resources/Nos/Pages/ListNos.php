<?php

namespace App\Filament\Resources\Nos\Pages;

use App\Filament\Resources\Nos\NoResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListNos extends ListRecords
{
    protected static string $resource = NoResource::class;

    public function getSubheading(): string|Htmlable|null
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
