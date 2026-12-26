<?php

namespace App\Filament\Resources\Contatos\Pages;

use App\Actions\RemoverContato;
use App\Filament\Concerns\RegistraAlteracaoNoHistorico;
use App\Filament\Concerns\SalvaNoTopo;
use App\Filament\Resources\Contatos\ContatoResource;
use App\Models\Contato;
use App\Models\Usuario;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditContato extends EditRecord
{
    use RegistraAlteracaoNoHistorico;
    use SalvaNoTopo;

    protected static string $resource = ContatoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->acaoSalvarNoTopo(),
            DeleteAction::make()
                ->label('Remover contato')
                ->modalHeading(static function (Contato $record): string {
                    $nome = $record->descricao !== '' ? $record->descricao : $record->valor;

                    return sprintf('Remover %s — %s?', $record->chave, $nome);
                })
                ->modalDescription(static fn (Contato $record): string => sprintf(
                    'O contato %s (%s) sai do diretório e não volta; o histórico guarda o retrato do que foi apagado.',
                    $record->valor,
                    $record->tipo,
                ))
                ->modalSubmitActionLabel('Remover')
                ->using(static function (Contato $record): bool {
                    $ator = auth()->user();

                    if (! $ator instanceof Usuario) {
                        return false;
                    }

                    app(RemoverContato::class)->executar($record, $ator);

                    return true;
                })
                ->successRedirectUrl(ContatoResource::getUrl('index')),
        ];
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
