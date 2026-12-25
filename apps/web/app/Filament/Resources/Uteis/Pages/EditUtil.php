<?php

namespace App\Filament\Resources\Uteis\Pages;

use App\Actions\RemoverUtil;
use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Concerns\SalvaNoTopo;
use App\Filament\Resources\Uteis\UtilResource;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUtil extends EditRecord
{
    use RegistraAlteracaoNoHistorico;
    use SalvaNoTopo;

    protected static string $resource = UtilResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->acaoSalvarNoTopo(),
            DeleteAction::make()
                ->label('Remover telefone útil')
                ->modalHeading(static fn (TelefoneUtil $record): string => sprintf('Remover %s — %s?', $record->chave, $record->nome))
                ->modalDescription(static fn (TelefoneUtil $record): string => sprintf(
                    'O telefone %s (%s) sai do catálogo de Úteis e não volta; o histórico guarda o retrato do que foi apagado.',
                    $record->valor,
                    $record->tipo,
                ))
                ->modalSubmitActionLabel('Remover')
                ->using(static function (TelefoneUtil $record): bool {
                    $ator = auth()->user();

                    if (! $ator instanceof Usuario) {
                        return false;
                    }

                    app(RemoverUtil::class)->executar($record, $ator);

                    return true;
                })
                ->successRedirectUrl(UtilResource::getUrl('index')),
        ];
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
