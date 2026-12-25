<?php

namespace App\Filament\Resources\Contatos\Pages;

use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Models\Contato;
use Filament\Resources\Pages\EditRecord;

class EditContato extends EditRecord
{
    use RegistraAlteracaoNoHistorico;

    protected static string $resource = ContatoResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function entidadeDoHistorico(): string
    {
        return 'contato';
    }

    /**
     * Editar o valor (ou o canal) é confirmação humana do dado: no v2 a
     * edição regravava a procedência como "edição manual" com a data de hoje.
     * Mudar só texto (descrição, ordem) preserva a origem.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Contato $record */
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
