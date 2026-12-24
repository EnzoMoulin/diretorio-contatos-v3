<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Resources\Uteis\UtilResource;
use App\Models\TelefoneUtil;
use Filament\Resources\Pages\EditRecord;

class EditUtil extends EditRecord
{
    use RegistraAlteracaoNoHistorico;

    protected static string $resource = UtilResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'util';
    }

    /**
     * Editar o valor (ou o tipo) é confirmação humana do dado: no v2 a
     * edição regravava a procedência como "edição manual" com a data de hoje.
     * Mudar só texto (nome do serviço, ordem) preserva a origem.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var TelefoneUtil $record */
        $record = $this->getRecord();

        $valor = trim((string) ($data['valor'] ?? ''));
        $tipo = (string) ($data['tipo'] ?? '');

        if ($tipo !== $record->tipo || $valor !== $record->valor) {
            $data['fonte'] = 'edição manual';
            $data['vigente_desde'] = now()->toDateString();
        }

        return $data;
    }
}
