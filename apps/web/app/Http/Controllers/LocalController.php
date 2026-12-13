<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterLocal;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LocalController extends Controller
{
    public function __invoke(string $chave, ObterLocal $acao, ListarComarcas $listar): View|RedirectResponse
    {
        $local = $acao->executar($chave);

        // Chave desconhecida, arquivada ou de setor sob unidade arquivada não
        // vira tela: 404 como na comarca.
        abort_if($local === null, 404);

        // Setor não tem página: o endereço canônico é a unidade com a âncora.
        if (isset($local['redirecionar'])) {
            return redirect()->to(
                route('local', $local['redirecionar']['pai']).'#'.$local['redirecionar']['setor'],
                302,
            );
        }

        // Mesmo mapa da capa e da comarca, com os discos todos: a página do
        // local não tem polígono próprio, então o foco é o da comarca dele (ou
        // o estado inteiro, na estrutura central). A Sede é o caso da #104:
        // sem comarca, mas com coordenada, ela abre o mapa no próprio ponto.
        $lista = $listar->executar();

        $ponto = null;

        if (($local['comarca'] ?? null) === null) {
            foreach ($lista['sede'] as $linha) {
                if ($linha['chave'] === $local['chave']) {
                    $ponto = $linha['geo'];
                }
            }
        }

        return view('local', [
            'local' => $local,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'focoIbge' => $local['comarca']['ibge'] ?? null,
            'focoPonto' => $ponto,
        ]);
    }
}
