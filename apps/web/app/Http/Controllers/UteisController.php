<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ListarUteis;
use Illuminate\View\View;

class UteisController extends Controller
{
    public function __invoke(ListarUteis $acao, ListarComarcas $listar): View
    {
        $uteis = $acao->executar();
        $lista = $listar->executar();

        return view('uteis', [
            'grupos' => $uteis['grupos'],
            'total' => $uteis['total'],
            'mascarados' => $uteis['mascarados'],
            'semFonte' => $uteis['sem_fonte'],
            // A lista não pertence a comarca: o mapa fica no estado inteiro,
            // como na capa, e o painel é quem responde.
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
        ]);
    }
}
