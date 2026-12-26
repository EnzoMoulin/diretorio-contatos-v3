<?php

namespace App\Filament\Resources\Nos\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Concerns\SalvaNoTopo;
use App\Filament\Resources\Nos\NoResource;
use Filament\Resources\Pages\EditRecord;

class EditNo extends EditRecord
{
    use RegistraAlteracaoNoHistorico;
    use SalvaNoTopo;

    protected static string $resource = NoResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->acaoSalvarNoTopo()];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'no';
    }
}
