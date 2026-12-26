<?php

namespace App\Filament\Resources\Locais\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Concerns\SalvaNoTopo;
use App\Filament\Resources\Locais\LocalResource;
use Filament\Resources\Pages\EditRecord;

class EditLocal extends EditRecord
{
    use RegistraAlteracaoNoHistorico;
    use SalvaNoTopo;

    protected static string $resource = LocalResource::class;

    protected function getHeaderActions(): array
    {
        return [$this->acaoSalvarNoTopo()];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'local';
    }
}
