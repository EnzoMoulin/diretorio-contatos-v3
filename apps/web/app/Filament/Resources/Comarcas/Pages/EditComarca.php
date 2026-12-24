<?php

namespace App\Filament\Resources\Comarcas\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Resources\Comarcas\ComarcaResource;
use Filament\Resources\Pages\EditRecord;

class EditComarca extends EditRecord
{
    use RegistraAlteracaoNoHistorico;

    protected static string $resource = ComarcaResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'comarca';
    }
}
