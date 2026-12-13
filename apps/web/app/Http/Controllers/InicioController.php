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

        // O CEP é opcional e não vira estado: `/?cep=…` ordena na hora, sem
        // gravar nada. Array na query (/?cep[]=x) é tratado como ausente.
        $entrada = $request->query('cep');
        $entrada = is_string($entrada) ? trim($entrada) : '';
        $cep = Cep::normalizar($entrada);
        $origem = null;
        $perto = null;
        $aviso = null;
        $fonte = null;

        if ($entrada !== '') {
            if ($cep === null) {
                $aviso = 'CEP precisa ter oito dígitos.';
            } else {
                $origem = Cep::coordenadas($cep);

                if ($origem === null) {
                    $aviso = 'Não achei esse CEP. A lista segue a ordem do catálogo.';
                } else {
                    $fonte = 'cep';
                    $perto = $porDistancia->executar($lista, $origem);
                }
            }
        } elseif (($ponto = $this->pontoDoNavegador($request)) !== null) {
            // GPS do navegador (fatia 4): mesma ação, mesma conta, mesma tela.
            // O navegador manda três casas (~110 m), o bastante para ordenar
            // comarcas; o ponto não é gravado em lugar nenhum.
            $origem = $ponto;
            $fonte = 'gps';
            $perto = $porDistancia->executar($lista, $origem);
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
            'fonte' => $fonte,
        ]);
    }

    /**
     * Ponto vindo do GPS do navegador (`?lat=&lon=`), limitado ao Espírito Santo.
     *
     * Fora dos limites do estado o par é ignorado em silêncio: a capa volta ao
     * catálogo, sem aviso — ninguém digitou nada, e um aviso de erro para quem
     * negou a permissão seria pior que a lista na ordem de sempre.
     *
     * @return array{lat: float, lon: float, cidade: string, uf: string}|null
     */
    private function pontoDoNavegador(Request $request): ?array
    {
        $lat = $request->query('lat');
        $lon = $request->query('lon');

        if (! is_string($lat) || ! is_string($lon) || ! is_numeric($lat) || ! is_numeric($lon)) {
            return null;
        }

        $lat = (float) $lat;
        $lon = (float) $lon;

        // Caixa do Espírito Santo (extremos do IBGE, com folga).
        if ($lat < -21.5 || $lat > -17.5 || $lon < -42.0 || $lon > -39.5) {
            return null;
        }

        return ['lat' => $lat, 'lon' => $lon, 'cidade' => '', 'uf' => ''];
    }
}
