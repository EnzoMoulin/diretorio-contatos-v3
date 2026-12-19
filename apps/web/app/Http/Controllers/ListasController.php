<?php

namespace App\Http\Controllers;

use App\Actions\ListarComarcas;
use App\Models\Contato;
use Illuminate\View\View;

/**
 * Listas — índice das folhas A4 (19/12/2026).
 *
 * As quatro folhas moravam num bloco no fim de `/uteis`; com item próprio no
 * rail, a página é o índice: as folhas na ordem em que se imprimem e, em cada
 * uma, a contagem do recorte inteiro que ela entrega. O mapa fica no estado
 * inteiro, como em Úteis: as listas não pertencem a uma comarca.
 */
class ListasController extends Controller
{
    public function __invoke(ListarComarcas $listar): View
    {
        $lista = $listar->executar();

        $totais = Contato::query()
            ->selectRaw('tipo, count(*) as total')
            ->whereIn('tipo', ['Telefone', 'WhatsApp', 'E-mail', 'Ramal'])
            ->groupBy('tipo')
            ->pluck('total', 'tipo');

        $total = static fn (string $tipo): int => (int) ($totais[$tipo] ?? 0);

        return view('listas', [
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'folhas' => [
                [
                    'nome' => 'Telefones',
                    'descricao' => 'Os telefones do diretório, com o lugar à esquerda e o número à direita.',
                    'icone' => 'telefone',
                    'rota' => 'canal.telefones.impressao',
                    'total' => $total('Telefone'),
                ],
                [
                    'nome' => 'WhatsApp',
                    'descricao' => 'Os números de WhatsApp, com o lugar à esquerda e o número à direita.',
                    'icone' => 'whatsapp',
                    'rota' => 'canal.whatsapp.impressao',
                    'total' => $total('WhatsApp'),
                ],
                [
                    'nome' => 'E-mails',
                    'descricao' => 'Os e-mails de contato, com o lugar à esquerda e o endereço à direita.',
                    'icone' => 'email',
                    'rota' => 'canal.emails.impressao',
                    'total' => $total('E-mail'),
                ],
                [
                    'nome' => 'Índice de ramais',
                    'descricao' => 'Os ramais em ordem do catálogo, com o lugar à esquerda e o ramal à direita.',
                    'icone' => 'ramais',
                    'rota' => 'ramais.impressao',
                    'total' => $total('Ramal'),
                ],
            ],
        ]);
    }
}
