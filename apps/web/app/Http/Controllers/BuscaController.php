<?php

namespace App\Http\Controllers;

use App\Actions\Buscar;
use App\Actions\ComarcasDoResultado;
use App\Actions\ListarComarcas;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Tela da busca (item 5, passo 4 da #75). O resultado não é página nova: cada
 * grupo aponta para a tela que já existe — comarca, local, ficha do contato.
 *
 * A consulta é a mesma do JSON (`/api/v1/busca`); a diferença é o teto. A API
 * corta em `LIMITE_MAXIMO` (20) porque é um endpoint; a tela pagina de 20 em 20
 * e conta por tipo, para todo resultado ser alcançável — antes o corte em 20
 * deixava 134 de 154 resultados fora do alcance quando o termo era "cartorio",
 * com todos os 20 primeiros do mesmo tipo (correção de 16/12/2026). O número de
 * destaque continua sendo o total geral, não a página.
 *
 * O `balcao()` é o mesmo dado, com outra ordem: contatos e telefones úteis
 * primeiro, para quem atende o telefone copiar o valor sem procurar no grupo
 * (backlog 07, 23/12/2026). Ele não aceita filtro por tipo — a tela não tem
 * chips —, e a ordenação entra antes da paginação, senão o contato procurado
 * poderia ficar na página seguinte.
 */
final class BuscaController extends Controller
{
    /** Ordem dos grupos na tela e nos filtros; os rótulos ficam na view. */
    private const TIPOS = ['comarca', 'local', 'no', 'contato', 'util'];

    /** Ordem do modo balcão: o que se copia vem primeiro. */
    private const ORDEM_BALCAO = ['contato' => 0, 'util' => 1, 'no' => 2, 'local' => 3, 'comarca' => 4];

    public function __invoke(Request $request, Buscar $buscar, ListarComarcas $listar, ComarcasDoResultado $comarcas): View
    {
        $consulta = $this->consultar($request, $buscar);
        $resultado = $consulta['resultado'];

        $lista = $listar->executar();

        // O destaque é do recorte exibido, não do total: o mapa acende o que a
        // lista mostra — acender comarca de resultado que o cidadão não vê na
        // tela seria mapa mentindo.
        $destaque = $comarcas->executar($resultado['resultados']);

        // A Sede (local, sem polígono) só tem uma resposta no mapa: o ponto
        // dela, quando `locais_geo` tem a coordenada. Sem coordenada, sobra a
        // faixa "sem posição no mapa" — o fallback da #104.
        $sedeGeo = $lista['sede'][0]['geo'] ?? null;
        $soNaSede = $destaque['sede'] && $destaque['destaques'] === [];

        return view('busca', [
            ...$consulta,
            'porPagina' => Buscar::LIMITE_MAXIMO,
            'mapa' => $lista['mapa'],
            'pinos' => $lista['pinos'],
            'legenda' => $lista['legenda'],
            'destaques' => $destaque['destaques'],
            'destaqueSede' => $destaque['sede'],
            'focoPonto' => $soNaSede ? $sedeGeo : null,
            'faixaSede' => $soNaSede && $sedeGeo === null,
        ]);
    }

    public function balcao(Request $request, Buscar $buscar): View
    {
        $consulta = $this->consultar($request, $buscar, aceitarTipo: false, priorizarContatos: true);
        $campo = $request->query('campo') === 'ramal' ? 'ramal' : null;

        return view('balcao', [
            ...$consulta,
            'porPagina' => Buscar::LIMITE_MAXIMO,
            'campo' => $campo,
        ]);
    }

    /**
     * @return array{
     *     termo: string,
     *     resultado: array{termo: string, expansao: list<string>, total: int, resultados: list<array<string, mixed>>},
     *     totais: array<string, int>,
     *     tipo: string|null,
     *     pagina: int,
     *     paginas: int,
     *     totalFiltrado: int,
     *     falhou: bool
     * }
     */
    private function consultar(Request $request, Buscar $buscar, bool $aceitarTipo = true, bool $priorizarContatos = false): array
    {
        $pedido = $request->query('q');
        // 80 é o teto do pedido da API; a tela corta em vez de responder 422 —
        // um GET de navegador não tem onde mostrar erro de formulário.
        $termo = is_string($pedido) ? mb_substr(trim($pedido), 0, 80) : '';

        $dados = [
            'termo' => $termo,
            'resultado' => ['termo' => $termo, 'expansao' => [], 'total' => 0, 'resultados' => []],
            'totais' => [],
            'tipo' => null,
            'pagina' => 1,
            'paginas' => 1,
            'totalFiltrado' => 0,
            'falhou' => false,
        ];

        if ($termo === '') {
            return $dados;
        }

        try {
            // O conjunto inteiro (limite 0) é o que permite contar por tipo
            // e paginar sem uma segunda consulta; a tela corta 20 por página
            // depois de filtrar.
            $completo = $buscar->executar($termo, 0);
            $todos = $completo['resultados'];

            if ($priorizarContatos) {
                usort($todos, fn (array $a, array $b): int => (self::ORDEM_BALCAO[$a['tipo']] ?? 99) <=> (self::ORDEM_BALCAO[$b['tipo']] ?? 99));
            }

            $totais = array_count_values(array_column($todos, 'tipo'));

            $tipo = null;
            if ($aceitarTipo) {
                $pedidoTipo = $request->query('tipo');
                $tipo = is_string($pedidoTipo) && in_array($pedidoTipo, self::TIPOS, true) ? $pedidoTipo : null;
            }

            $filtrados = $tipo === null
                ? $todos
                : array_values(array_filter($todos, fn (array $item): bool => $item['tipo'] === $tipo));

            $porPagina = Buscar::LIMITE_MAXIMO;
            $paginas = max(1, (int) ceil(count($filtrados) / $porPagina));
            // Página fora do intervalo (ou lixo na URL) cai na primeira/última
            // em vez de virar lista vazia.
            $pagina = min($paginas, max(1, (int) $request->query('pagina', 1)));

            $dados['resultado'] = [
                'termo' => $completo['termo'],
                'expansao' => $completo['expansao'],
                'total' => $completo['total'],
                'resultados' => array_slice($filtrados, ($pagina - 1) * $porPagina, $porPagina),
            ];
            $dados['totais'] = $totais;
            $dados['tipo'] = $tipo;
            $dados['pagina'] = $pagina;
            $dados['paginas'] = $paginas;
            $dados['totalFiltrado'] = count($filtrados);
        } catch (\Throwable $erro) {
            // A tela continua de pé: o mapa e o campo de busca não dependem
            // da consulta, e o painel avisa em vez de sumir com a página.
            report($erro);
            $dados['falhou'] = true;
        }

        return $dados;
    }
}
