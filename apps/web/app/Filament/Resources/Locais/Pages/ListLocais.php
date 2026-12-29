<?php

namespace App\Filament\Resources\Locais\Pages;

use App\Filament\Resources\Locais\LocalResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

class ListLocais extends ListRecords
{
    protected static string $resource = LocalResource::class;

    public function getSubheading(): string|Htmlable|null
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
