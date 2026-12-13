<?php

namespace App\Http\Controllers;

use App\Actions\Buscar;
use App\Actions\ComarcasDoResultado;
use App\Actions\ListarComarcas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tela da busca (item 5, passo 4 da #75). O resultado não é página nova: cada
 * grupo aponta para a tela que já existe — comarca, local, ficha do contato.
 *
 * A consulta é a mesma do JSON (`/api/v1/busca`); a diferença é o teto. A tela
 * pede `LIMITE_MAXIMO` porque o número de destaque é `total`, não o recorte: o
 * cidadão precisa saber que há 87 resultados mesmo vendo 20.
 */
final class BuscaController extends Controller
{
    public function __invoke(Request $request, Buscar $buscar, ListarComarcas $listar, ComarcasDoResultado $comarcas): View
    {
        $pedido = $request->query('q');
        // 80 é o teto do pedido da API; a tela corta em vez de responder 422 —
        // um GET de navegador não tem onde mostrar erro de formulário.
        $termo = is_string($pedido) ? mb_substr(trim($pedido), 0, 80) : '';

        $resultado = ['termo' => $termo, 'expansao' => [], 'total' => 0, 'resultados' => []];
        $falhou = false;

        if ($termo !== '') {
            try {
                $resultado = $buscar->executar($termo, Buscar::LIMITE_MAXIMO);
            } catch (\Throwable $erro) {
                // A tela continua de pé: o mapa e o campo de busca não dependem
                // da consulta, e o painel avisa em vez de sumir com a página.
                report($erro);
                $falhou = true;
            }
        }

        $lista = $listar->executar();

        // O destaque é do recorte exibido, não do total: o mapa acende o que a
        // lista mostra — acender comarca de resultado que o cidadão não vê na
        // tela seria mapa mentindo.
        $destaque = $comarcas->executar($resultado['resultados']);

        // A Sede (local, sem polígono) só tem uma resposta no mapa: o ponto
        // dela, quando `locais_geo` tem a coordenada. Sem coordenada, sobra a
        // faixa "sem posição no mapa" — o fallback da #104.
        $sedeGeo = $lista['sede'][0]['geo'] ?? null;
        $soNaSede = $destaque['sede'] && $destaque['destaques'] === [];

        return view('busca', [
            'termo' => $termo,
            'resultado' => $resultado,
            'falhou' => $falhou,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'destaques' => $destaque['destaques'],
            'destaqueSede' => $destaque['sede'],
            'focoPonto' => $soNaSede ? $sedeGeo : null,
            'faixaSede' => $soNaSede && $sedeGeo === null,
        ]);
    }
}
