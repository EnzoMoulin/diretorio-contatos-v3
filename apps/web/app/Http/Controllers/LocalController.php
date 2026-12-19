<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Actions\ObterLocal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocalController extends Controller
{
    /**
     * Canais da ficha, na ordem do menu de impressão. O tipo é o que está
     * gravado em `contatos.tipo`; o rótulo é o nome da opção e do canal no
     * papel. Os quatro são os mesmos da antiga folha de catálogo.
     *
     * @var array<string, array{tipo: string, icone: string, rotulo: string, plural: string, singular: string}>
     */
    private const CANAIS = [
        'telefones' => [
            'tipo' => 'Telefone', 'icone' => 'telefone', 'rotulo' => 'Telefones',
            'plural' => 'telefones', 'singular' => 'telefone',
        ],
        'whatsapp' => [
            'tipo' => 'WhatsApp', 'icone' => 'whatsapp', 'rotulo' => 'WhatsApp',
            'plural' => 'WhatsApp', 'singular' => 'WhatsApp',
        ],
        'emails' => [
            'tipo' => 'E-mail', 'icone' => 'email', 'rotulo' => 'E-mails',
            'plural' => 'e-mails', 'singular' => 'e-mail',
        ],
        'ramais' => [
            'tipo' => 'Ramal', 'icone' => 'ramais', 'rotulo' => 'Ramais',
            'plural' => 'ramais', 'singular' => 'ramal',
        ],
    ];

    public function __invoke(Request $request, string $chave, ObterLocal $acao, ListarComarcas $listar): View|RedirectResponse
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

        $blocos = $local['tipo'] === 'unidade'
            ? array_merge([$local['contatos']], array_column($local['setores'], 'contatos'))
            : array_column($local['ficha'], 'contatos');

        $canaisImpressao = [];

        foreach (self::CANAIS as $slug => $canal) {
            $total = 0;

            foreach ($blocos as $contatos) {
                foreach ($contatos as $contato) {
                    if ($contato['tipo'] === $canal['tipo']) {
                        $total++;
                    }
                }
            }

            if ($total > 0) {
                $canaisImpressao[$slug] = $canal + ['total' => $total];
            }
        }

        // `?imprimir=telefones` (ou `todos`) pede a ficha filtrada e abre a
        // impressão ao carregar; qualquer outro valor é ignorado e a página
        // segue inteira, sem imprimir sozinha.
        $pedido = $request->query('imprimir');
        $impressao = $pedido === 'todos' || (is_string($pedido) && isset(self::CANAIS[$pedido]))
            ? $pedido
            : null;

        return view('local', [
            'local' => $local,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'focoIbge' => $local['comarca']['ibge'] ?? null,
            'focoPonto' => $ponto,
            'canaisImpressao' => $canaisImpressao,
            'impressao' => $impressao,
            'canalImpressao' => is_string($impressao) && $impressao !== 'todos'
                ? self::CANAIS[$impressao]
                : null,
        ]);
    }
}
