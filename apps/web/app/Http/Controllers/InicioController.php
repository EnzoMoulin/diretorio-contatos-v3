<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(ListarComarcas $acao): View
    {
        return view('inicio', [
            // A capa é o mapa + a lista de comarcas (fatia 2, passo 4). O
            // `mapa` sai da mesma consulta da lista: o disco do mapa e a linha
            // do painel afirmam a mesma contagem.
            'lista' => $acao->executar(),
        ]);
    }
}
