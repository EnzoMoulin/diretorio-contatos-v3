<?php

namespace App\Actions;

use App\Models\Historico;
use App\Models\TelefoneUtil;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Remoção de telefone útil pelo painel: a linha sai do catálogo e o
 * `historico` guarda o retrato completo do que foi apagado (`antes`).
 * Mesma autorização da edição (Policy `delete` — escopo total).
 */
final class RemoverUtil
{
    public function executar(TelefoneUtil $util, Usuario $ator): void
    {
        Gate::forUser($ator)->authorize('delete', $util);

        DB::transaction(function () use ($util, $ator): void {
            $chave = $util->chave;
            $antes = Historico::retrato($util);

            $util->delete();

            Historico::registrar($ator, 'remover', 'util', $chave, $antes, null);
        });
    }
}
