<?php

namespace App\Http\Controllers;

use App\Actions\LerRecorte;
use App\Actions\ListarContatos;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * As folhas A4 das listagens por canal (18/12/2026).
 *
 * As telas `/telefones`, `/whatsapp` e `/emails` saíram da navegação — tabela
 * densa fora do wireframe — e ficou a folha: a mesma consulta do recorte
 * inteiro, sem `LIMIT` e sem os controles, que é para o que ela sempre serviu
 * (imprimir ou salvar em PDF). O recorte continua aceito por URL (`comarca`,
 * `local`, `no`, `q`), o mesmo que a tela antiga passava adiante; desde
 * 19/12/2026 a ficha do local e a comarca apontam para a folha do recorte por
 * canal, e o "← Voltar" leva à página de onde o recorte veio.
 */
class ListagemContatosController extends Controller
{
    /**
     * Um canal por rota; o eixo é o `tipo` do banco e o resto é o texto da folha.
     *
     * @var array<string, array{tipo: string, singular: string, plural: string}>
     */
    private const CANAIS = [
        'telefones' => ['tipo' => 'Telefone', 'singular' => 'telefone', 'plural' => 'telefones'],
        'whatsapp' => ['tipo' => 'WhatsApp', 'singular' => 'WhatsApp', 'plural' => 'WhatsApp'],
        'emails' => ['tipo' => 'E-mail', 'singular' => 'e-mail', 'plural' => 'e-mails'],
    ];

    /**
     * A folha A4 do recorte inteiro: papel não pagina, então o que sai é o
     * recorte todo, não a primeira página de 100 linhas.
     */
    public function impressao(Request $request, ListarContatos $acao, string $canal, LerRecorte $recorte): View
    {
        abort_unless(isset(self::CANAIS[$canal]), 404);

        $lido = $recorte($request);
        $filtros = $lido['filtros'];

        $lista = $acao->executar(
            tipo: self::CANAIS[$canal]['tipo'],
            comarca: $filtros['comarca'],
            local: $filtros['local'],
            no: $filtros['no'],
            q: $filtros['q'],
            pagina: 1,
            porPagina: null,
        );

        return view('lista-contatos-impressao', [
            'rotulo' => self::CANAIS[$canal],
            'lista' => $lista,
            'recorte' => $lido['nomes'],
            'voltar' => LerRecorte::voltar($filtros),
        ]);
    }
}
