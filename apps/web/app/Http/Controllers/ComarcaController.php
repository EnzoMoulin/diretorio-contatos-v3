<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterComarca;
use App\Support\CanaisImpressao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ComarcaController extends Controller
{
    public function __invoke(Request $request, string $chave, ObterComarca $acao, ListarComarcas $listar): View|RedirectResponse
    {
        // Chave desconhecida ou arquivada é 404 — inclusive a que não tem forma
        // de chave: o que não existe no banco não vira página vazia.
        $comarca = $acao->executar($chave);

        abort_if($comarca === null, 404);

        // A Sede não é comarca (13/12): a tela dela é a página do local —
        // setores, contatos e ficha. Duas telas para o mesmo nome era o que
        // fazia o rail e o painel abrirem uma página e o pino do mapa, outra.
        // Esta rota fica como atalho para link antigo e responde 302, em vez de
        // montar a tela de comarca para um local sem polígono.
        if ($comarca['sede']) {
            return redirect()->route('local', $comarca['chave']);
        }

        // Comarca com um só fórum não tem escolha a fazer: o painel de seleção
        // some e a rota vai direto para a tela do fórum (14/12). O 302 mantém
        // valendo link salvo, histórico e citação; o "voltar" dessa tela leva
        // às comarcas, porque a comarca deixa de ter tela própria.
        if (count($comarca['foruns']) === 1) {
            return redirect()->route('local', $comarca['foruns'][0]['chave']);
        }

        // O mapa da comarca é o mesmo da capa: todos os discos, para a magnitude
        // de Vitória não sumir justo quando ela está aberta. A consulta da lista
        // é a fonte única dessas contagens (foruns/unidades vêm junto e não são
        // usados aqui).
        $lista = $listar->executar();

        // A folha A4 da comarca aceita o mesmo recorte por canal da ficha do
        // local (22/12/2026): o menu lista só os canais que existem nos fóruns
        // dela, e `?imprimir=<canal>` filtra a folha inteira.
        $canaisImpressao = CanaisImpressao::comTotal(array_column($comarca['ficha'], 'contatos'));

        $impressao = CanaisImpressao::resolverPedido($request->query('imprimir'));

        return view('comarca', [
            'comarca' => $comarca,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            // Só comarca tem polígono: é o IBGE que o mapa enquadra e destaca.
            'focoIbge' => $comarca['codigo_ibge'],
            'canaisImpressao' => $canaisImpressao,
            'impressao' => $impressao,
            'canalImpressao' => CanaisImpressao::canal($impressao),
        ]);
    }
}
