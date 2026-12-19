<?php

namespace App\Http\Controllers;

use App\Actions\ListarRamais;
use Illuminate\View\View;

class RamaisController extends Controller
{
    /** A folha A4 do índice inteiro; a tela com a busca saiu em 18/12/2026. */
    public function __invoke(ListarRamais $acao): View
    {
        return view('ramais-impressao', $acao->executar());
    }
}
