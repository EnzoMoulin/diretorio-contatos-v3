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

        // A estrutura central não tem polígono, mas tem ponto desde a #104: com
        // coordenada em `locais_geo`, o mapa abre enquadrado nela em vez do
        // estado inteiro. Sem coordenada, `foco` e `focoPonto` são nulos e a
        // página continua abrindo no estado — o mesmo caminho de antes.
        $ponto = null;

        if ($comarca['sede']) {
            foreach ($lista['sede'] as $linha) {
                if ($linha['chave'] === $comarca['chave']) {
                    $ponto = $linha['geo'];
                }
            }
        }

        return view('comarca', [
            'comarca' => $comarca,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            // Só comarca tem polígono; a Sede abre no ponto dela.
            'focoIbge' => $comarca['codigo_ibge'],
            'focoPonto' => $ponto,
        ]);
    }
}
