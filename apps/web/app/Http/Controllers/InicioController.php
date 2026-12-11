<?php

namespace App\Http\Controllers;

use App\Actions\CodigosIbgeDasComarcas;
use App\Actions\ListarComarcas;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(ListarComarcas $acao, CodigosIbgeDasComarcas $codigos): View
    {
        return view('inicio', [
            // A capa é o mapa + a lista de comarcas (fatia 2, passo 4).
            'lista' => $acao->executar(),
            // A malha do mapa (fatia 2) conta "sem comarca" cruzando a malha do
            // IBGE com estes códigos; o servidor entrega a lista, o JS conta.
            'codigosIbge' => $codigos->executar(),
        ]);
    }
}
