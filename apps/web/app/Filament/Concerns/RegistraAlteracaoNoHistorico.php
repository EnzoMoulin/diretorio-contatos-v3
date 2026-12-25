<?php

namespace App\Filament\Concerns;

use App\Models\Historico;
use App\Models\Usuario;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * Toda edição feita no painel deixa rastro no `historico` do dado: retrato
 * antes/depois só dos campos que mudaram, chave lógica e autor opaco. A
 * gravação acontece dentro da transação do save — se a edição falha, o
 * histórico não fica.
 */
trait RegistraAlteracaoNoHistorico
{
    /** Carimbo de tempo não é conteúdo do dado e não entra no retrato. */
    private const CAMPOS_IGNORADOS = ['criado_em', 'atualizado_em'];

    /** Entidade do `historico` que esta página edita: contato, no, local, comarca ou util. */
    abstract protected function entidadeDoHistorico(): string;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $antes = $this->retratoDoModel($record);

        $atualizado = parent::handleRecordUpdate($record, $data);

        $mudancas = array_diff_key($atualizado->getChanges(), array_flip(self::CAMPOS_IGNORADOS));
        $chave = $atualizado->getAttribute('chave');

        if ($mudancas === [] || ! is_string($chave) || $chave === '') {
            return $atualizado;
        }

        $ator = auth()->user();

        if ($ator instanceof Usuario) {
            $depois = $this->retratoDoModel($atualizado);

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

    /**
     * Retrato legível dos atributos do model: datas viram `Y-m-d` e o resto
     * sai como o cast entrega (bool, int, float, string).
     *
     * @return array<string, mixed>
     */
    private function retratoDoModel(Model $model): array
    {
        $retrato = [];

        foreach (array_keys($model->getAttributes()) as $campo) {
            $valor = $model->getAttribute($campo);

            $retrato[$campo] = $valor instanceof DateTimeInterface
                ? $valor->format('Y-m-d')
                : $valor;
        }

        return $retrato;
    }
}
