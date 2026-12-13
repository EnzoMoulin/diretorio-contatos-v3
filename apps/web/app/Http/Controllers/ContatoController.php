<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterContato;
use Illuminate\View\View;

class ContatoController extends Controller
{
    public function __invoke(string $chave, ObterContato $acao, ListarComarcas $listar): View
    {
        $contato = $acao->executar($chave);

        // Chave desconhecida, de local arquivado ou de nó arquivado não vira
        // tela: 404 como no local e na comarca.
        abort_if($contato === null, 404);

        // A ficha usa o mesmo mapa do local: o foco é a comarca do dono (ou o
        // estado inteiro, na estrutura central).
        $lista = $listar->executar();

        return view('contato', [
            'contato' => $contato,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'focoIbge' => $contato['comarca']['ibge'] ?? null,
        ]);
    }
}
