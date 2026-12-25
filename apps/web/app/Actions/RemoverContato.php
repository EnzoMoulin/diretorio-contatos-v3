<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Historico;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Remoção de contato pelo painel: a linha sai do diretório e o `historico`
 * guarda o retrato completo do que foi apagado (`antes`, sem `depois`), com a
 * chave lógica. Mesma autorização da edição (Policy `delete`).
 */
final class RemoverContato
{
    public function executar(Contato $contato, Usuario $ator): void
    {
        Gate::forUser($ator)->authorize('delete', $contato);

        DB::transaction(function () use ($contato, $ator): void {
            $chave = $contato->chave;
            $antes = Historico::retrato($contato);

            $contato->delete();

            Historico::registrar($ator, 'remover', 'contato', $chave, $antes, null);
        });
    }
}
