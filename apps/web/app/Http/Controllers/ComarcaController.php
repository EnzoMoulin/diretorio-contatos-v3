<?php

namespace App\Http\Controllers;

use App\Actions\CodigosIbgeDasComarcas;
use App\Actions\ObterComarca;
use Illuminate\View\View;

class ComarcaController extends Controller
{
    public function __invoke(string $chave, ObterComarca $acao, CodigosIbgeDasComarcas $codigos): View
    {
        // Chave desconhecida ou arquivada é 404 — inclusive a que não tem forma
        // de chave: o que não existe no banco não vira página vazia.
        $comarca = $acao->executar($chave);

        abort_if($comarca === null, 404);

        return view('comarca', [
            'comarca' => $comarca,
            'codigosIbge' => $codigos->executar(),
            // Só comarca tem polígono; a sede abre o mapa no estado inteiro.
            'focoIbge' => $comarca['codigo_ibge'],
        ]);
    }
}
