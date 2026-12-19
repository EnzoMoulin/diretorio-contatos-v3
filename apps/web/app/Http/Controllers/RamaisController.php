<?php

namespace App\Http\Controllers;

use App\Actions\LerRecorte;
use App\Actions\ListarRamais;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RamaisController extends Controller
{
    /**
     * A folha A4 do índice de ramais — inteiro ou com o recorte por URL
     * (`comarca`, `local`, `no`, `q`), como as folhas de contato; a tela com a
     * busca saiu em 18/12/2026.
     */
    public function __invoke(Request $request, ListarRamais $acao, LerRecorte $recorte): View
    {
        $lido = $recorte($request);
        $filtros = $lido['filtros'];

        return view('ramais-impressao', $acao->executar(
            comarca: $filtros['comarca'],
            local: $filtros['local'],
            no: $filtros['no'],
            q: $filtros['q'],
        ) + [
            'recorte' => $lido['nomes'],
            'voltar' => LerRecorte::voltar($filtros),
        ]);
    }
}
