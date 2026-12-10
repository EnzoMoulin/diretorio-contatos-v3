<?php

namespace App\Http\Controllers\Api;

use App\Actions\ListarNosDoLocal;
use App\Http\Controllers\Controller;
use App\Http\Resources\NosDoLocalResource;

class NosDoLocalController extends Controller
{
    /**
     * A chave chega como está na URL; `FOR####` e `MUN0000` são gravados em
     * maiúscula no banco, então a normalização é aqui e não no FormRequest —
     * a única entrada desta rota é o parâmetro de caminho.
     */
    public function __invoke(string $chave, ListarNosDoLocal $acao): NosDoLocalResource
    {
        $dados = $acao->executar(strtoupper($chave));

        if ($dados === null) {
            abort(404, 'Local não encontrado: use a chave FOR#### de um fórum ou MUN0000 da Sede.');
        }

        return new NosDoLocalResource($dados);
    }
}
