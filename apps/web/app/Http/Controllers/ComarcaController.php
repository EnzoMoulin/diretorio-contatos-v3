<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterComarca;
use Illuminate\View\View;

class ComarcaController extends Controller
{
    public function __invoke(string $chave, ObterComarca $acao, ListarComarcas $listar): View
    {
        // Chave desconhecida ou arquivada é 404 — inclusive a que não tem forma
        // de chave: o que não existe no banco não vira página vazia.
        $comarca = $acao->executar($chave);

        abort_if($comarca === null, 404);

        // O mapa da comarca é o mesmo da capa: todos os discos, para a magnitude
        // de Vitória não sumir justo quando ela está aberta. A consulta da lista
        // é a fonte única dessas contagens (foruns/unidades vêm junto e não são
        // usados aqui).
        $lista = $listar->executar();

        return view('comarca', [
            'comarca' => $comarca,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            // Só comarca tem polígono; a sede abre o mapa no estado inteiro.
            'focoIbge' => $comarca['codigo_ibge'],
        ]);
    }
}
