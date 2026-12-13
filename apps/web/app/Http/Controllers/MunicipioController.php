<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterMunicipio;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MunicipioController extends Controller
{
    public function __invoke(string $ibge, ObterMunicipio $acao, ListarComarcas $listar): View|RedirectResponse
    {
        // Código fora dos 78 municípios do ES é 404: não existe página de
        // "sem comarca" para município que não existe.
        $municipio = $acao->executar($ibge);

        abort_if($municipio === null, 404);

        if (isset($municipio['redirecionar'])) {
            // 302, não 301: o vínculo município → comarca pode mudar sem o
            // código IBGE mudar, e o navegador não deve guardar o destino.
            return redirect()->route('comarca', $municipio['redirecionar'], 302);
        }

        $lista = $listar->executar();

        return view('municipio', [
            'municipio' => $municipio,
            // O município sem comarca não tem disco; o mapa continua com todos
            // os discos da base para o painel não mentir sobre a vizinhança.
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
        ]);
    }
}
