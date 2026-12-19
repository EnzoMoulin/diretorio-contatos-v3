<?php

namespace App\Http\Controllers;

use App\Actions\ListarContatos;
use App\Models\Comarca;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * As folhas A4 das listagens por canal (18/12/2026).
 *
 * As telas `/telefones`, `/whatsapp` e `/emails` saíram da navegação — tabela
 * densa fora do wireframe — e ficou a folha: a mesma consulta do recorte
 * inteiro, sem `LIMIT` e sem os controles, que é para o que ela sempre serviu
 * (imprimir ou salvar em PDF). O recorte continua aceito por URL (`comarca`,
 * `local`, `no`, `q`), o mesmo que a tela antiga passava adiante.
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
    public function impressao(Request $request, ListarContatos $acao, string $canal): View
    {
        abort_unless(isset(self::CANAIS[$canal]), 404);

        $filtros = $this->filtros($request);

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
            'recorte' => $this->recorte($filtros),
        ]);
    }

    /**
     * @return array{comarca: string|null, local: string|null, no: string|null, q: string}
     */
    private function filtros(Request $request): array
    {
        $dados = $request->validate([
            'comarca' => ['nullable', 'string', 'max:8'],
            'local' => ['nullable', 'string', 'max:8'],
            'no' => ['nullable', 'string', 'max:8'],
            'q' => ['nullable', 'string', 'max:80'],
        ]);

        $texto = static fn (mixed $valor): ?string => is_string($valor) && trim($valor) !== '' ? trim($valor) : null;

        return [
            'comarca' => $texto($dados['comarca'] ?? null),
            'local' => $texto($dados['local'] ?? null),
            'no' => $texto($dados['no'] ?? null),
            'q' => $texto($dados['q'] ?? null) ?? '',
        ];
    }

    /**
     * Os nomes do recorte, na ordem em que se lê: comarca · local · nó · busca.
     * A folha imprime no cabeçalho.
     *
     * @param  array{comarca: string|null, local: string|null, no: string|null, q: string}  $filtros
     * @return list<string>
     */
    private function recorte(array $filtros): array
    {
        $partes = [];

        if ($filtros['comarca'] !== null) {
            $nome = Comarca::query()->where('chave', $filtros['comarca'])->value('nome');

            if ($nome !== null) {
                $partes[] = (string) $nome;
            }
        }

        if ($filtros['local'] !== null) {
            $linha = DB::table('locais')->where('chave', $filtros['local'])->first(['nome']);

            if ($linha !== null) {
                /** @var array<string, mixed> $campos */
                $campos = (array) $linha;
                $partes[] = (string) $campos['nome'];
            }
        }

        if ($filtros['no'] !== null) {
            $linha = DB::table('nos')
                ->leftJoin('nos as pai', 'pai.id', '=', 'nos.pai_id')
                ->where('nos.chave', $filtros['no'])
                ->first(['nos.nome as nome', 'pai.nome as pai_nome']);

            if ($linha !== null) {
                /** @var array<string, mixed> $campos */
                $campos = (array) $linha;
                $partes[] = $campos['pai_nome'] === null
                    ? (string) $campos['nome']
                    : (string) $campos['pai_nome'].' › '.(string) $campos['nome'];
            }
        }

        if ($filtros['q'] !== '') {
            $partes[] = 'busca “'.$filtros['q'].'”';
        }

        return $partes;
    }
}
