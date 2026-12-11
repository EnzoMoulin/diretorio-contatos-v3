<?php

namespace App\Http\Controllers;

use App\Actions\ComarcasPorDistancia;
use App\Actions\ListarComarcas;
use App\Support\Cep;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InicioController extends Controller
{
    public function __invoke(Request $request, ListarComarcas $acao, ComarcasPorDistancia $porDistancia): View
    {
        $lista = $acao->executar();

        // O CEP é opcional e não vira estado: `/?cep=29060110` ordena na hora,
        // sem gravar nada. Array na query (/?cep[]=x) é tratado como ausente.
        $entrada = $request->query('cep');
        $entrada = is_string($entrada) ? trim($entrada) : '';
        $cep = Cep::normalizar($entrada);
        $origem = null;
        $perto = null;
        $aviso = null;

        if ($entrada !== '') {
            if ($cep === null) {
                $aviso = 'CEP precisa ter oito dígitos.';
            } else {
                $origem = Cep::coordenadas($cep);

                if ($origem === null) {
                    $aviso = 'Não achei esse CEP. A lista segue a ordem do catálogo.';
                } else {
                    $perto = $porDistancia->executar($lista, $origem);
                }
            }
        }

        return view('inicio', [
            // A capa é o mapa + a lista de comarcas (fatia 2, passo 4). O
            // `mapa` sai da mesma consulta da lista: o disco do mapa e a linha
            // do painel afirmam a mesma contagem.
            'lista' => $lista,
            // Ideia 01 (#5): CEP → distância. Quando resolve, o painel troca a
            // ordem do catálogo pela ordem de distância e o mapa ganha o ponto
            // de partida; quando não, a capa é exatamente a de antes.
            'cep' => $entrada,
            'origem' => $origem,
            'perto' => $perto,
            'aviso' => $aviso,
        ]);
    }
}
