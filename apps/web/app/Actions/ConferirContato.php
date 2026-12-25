<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Historico;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * "✓ Conferi": o dado continua valendo hoje. Não é edição — valor, fonte e
 * vigência ficam como estão; grava-se quem olhou e quando, e o histórico
 * registra a conferência. A autorização é a mesma da Policy: papel que escreve
 * e escopo que cobre o contato (decisão de 26/11).
 */
final class ConferirContato
{
    public function executar(Contato $contato, Usuario $ator): Contato
    {
        Gate::forUser($ator)->authorize('conferir', $contato);

        return DB::transaction(function () use ($contato, $ator): Contato {
            $antes = [
                'conferido_em' => $contato->conferido_em?->toIso8601String(),
                'conferido_por' => $contato->conferido_por,
            ];

            $agora = now();

            $contato->forceFill([
                'conferido_em' => $agora,
                'conferido_por' => $ator->nome,
            ])->save();

            Historico::registrar(
                $ator,
                'conferir',
                'contato',
                $contato->chave,
                $antes,
                [
                    'conferido_em' => $agora->toIso8601String(),
                    'conferido_por' => $ator->nome,
                ],
            );

            return $contato->refresh();
        });
    }
}
