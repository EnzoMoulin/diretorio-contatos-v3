<?php

namespace App\Filament\Resources\Locais\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Resources\Locais\LocalResource;
use Filament\Resources\Pages\EditRecord;

class EditLocal extends EditRecord
{
    use RegistraAlteracaoNoHistorico;

    protected static string $resource = LocalResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'local';
    }
}
