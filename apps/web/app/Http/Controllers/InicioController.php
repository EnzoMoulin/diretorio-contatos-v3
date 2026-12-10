<?php

namespace App\Http\Controllers;

use App\Actions\CodigosIbgeDasComarcas;
use App\Actions\ObterHierarquia;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(ObterHierarquia $acao, CodigosIbgeDasComarcas $codigos): View
    {
        return view('inicio', [
            'hierarquia' => $acao->executar(),
            // A malha do mapa (fatia 2) conta "sem comarca" cruzando a malha do
            // IBGE com estes códigos; o servidor entrega a lista, o JS conta.
            'codigosIbge' => $codigos->executar(),
        ]);
    }
}
