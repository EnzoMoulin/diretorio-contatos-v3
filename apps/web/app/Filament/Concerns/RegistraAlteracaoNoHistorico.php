<?php

namespace App\Filament\Concerns;

use App\Models\Historico;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Model;

/**
 * Toda edição feita no painel deixa rastro no `historico` do dado: retrato
 * antes/depois só dos campos que mudaram, chave lógica e autor opaco. A
 * gravação acontece dentro da transação do save — se a edição falha, o
 * histórico não fica.
 */
trait RegistraAlteracaoNoHistorico
{
    /** Entidade do `historico` que esta página edita: contato, no, local, comarca ou util. */
    abstract protected function entidadeDoHistorico(): string;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $antes = Historico::retrato($record);

        $atualizado = parent::handleRecordUpdate($record, $data);

        $mudancas = array_diff_key($atualizado->getChanges(), array_flip(Historico::CAMPOS_FORA_DO_RETRATO));
        $chave = $atualizado->getAttribute('chave');

        if ($mudancas === [] || ! is_string($chave) || $chave === '') {
            return $atualizado;
        }

        $ator = auth()->user();

        if ($ator instanceof Usuario) {
            $depois = Historico::retrato($atualizado);

            Historico::registrar(
                $ator,
                'atualizar',
                $this->entidadeDoHistorico(),
                $chave,
                array_intersect_key($antes, $mudancas),
                array_intersect_key($depois, $mudancas),
            );
        }

        return $atualizado;
    }
}
