<?php

namespace App\Actions;

use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use Illuminate\Support\Facades\DB;

/**
 * Página do local — fatia 3, passo 1 da #75.
 *
 * A mesma rota serve os três níveis que têm tela: o local (fórum ou estrutura
 * central), a unidade e, por redirecionamento, o setor.
 *
 * Decisões que valem registro:
 *
 *   - **A unidade é o último nível.** O setor (nó com pai) não tem tela: a
 *     chave dele responde 302 para a unidade com a âncora `#UNI…`, e a seção
 *     chega destacada. 302, não 301: o pai pode mudar sem a chave do setor
 *     mudar, e o navegador não deve guardar o destino.
 *   - **Os contatos seguem a ordem impressa no catálogo, sem forçar o "Geral".**
 *     O seed grava `ordem` 1…n por bloco (fórum/Sede, depois cada unidade),
 *     agrupa cada rótulo onde a página o imprime e guarda `idx` da linha;
 *     `carregar-seed.py` leva esses campos para `ordem_num`/`ordem_idx` e a
 *     consulta ordena por `ordem_num`, `ordem_idx` e chave nessa sequência.
 *   - **Contagem é a da régua da capa**: subárvore ativa. Setor arquivado deixa
 *     de contar no pai; filho de nó arquivado não entra.
 *   - **Endereço e e-mail são do local.** O nó raramente tem endereço próprio
 *     (18 de 856 no seed); quando tem, é ele que a página mostra.
 *   - **A Sede é local como o fórum**: as unidades dela descem um nível e
 *     ganham tela própria (`/local/UNI…`), em vez de virarem seção na página da
 *     Sede — o rail e o painel da comarca já tratam a Sede como destino.
 */
final class ObterLocal
{
    /** Rótulo do "olho" do painel. `tipo` é do banco; o texto é de tela. */
    private const ROTULOS = ['FORUM' => 'fórum', 'SEDE' => 'sede'];

    public function __construct(private readonly ListarNosDoLocal $nosDoLocal)
    {
    }

    /**
     * `null` responde 404; `redirecionar` responde 302 para a unidade do setor.
     *
     * @return array{redirecionar: array{pai: string, setor: string}}|array{
     *     tipo: 'local'|'unidade',
     *     chave: string,
     *     nome: string,
     *     rotulo: string,
     *     comarca: array{chave: string, nome: string, ibge: string|null, foruns: int}|null,
     *     forum: array{chave: string, nome: string}|null,
     *     endereco: string,
     *     cep: string,
     *     email: string,
     *     contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>,
     *     unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>,
     *     setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>,
     *     numeros: array{unidades: int, setores: int, contatos: int},
     *     ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>
     * }|null
     */
    public function executar(string $chave): ?array
    {
        $chave = strtoupper(trim($chave));

        $local = Local::query()
            ->with('comarca:id,chave,nome,codigo_ibge')
            ->where('chave', $chave)
            ->whereNull('arquivado_em')
            ->first();

        if ($local !== null) {
            return $this->daLocal($local);
        }

        $no = No::query()
            ->with([
                'local.comarca:id,chave,nome,codigo_ibge',
                'pai:id,chave,arquivado_em',
            ])
            ->where('chave', $chave)
            ->whereNull('arquivado_em')
            ->first();

        // Nó de local arquivado não tem página mesmo que o nó esteja ativo: a
        // unidade sumiu da navegação, e chave órfã não vira tela.
        if ($no === null || $no->local === null || $no->local->arquivado_em !== null) {
            return null;
        }

        if ($no->pai_id !== null) {
            // Setor sob unidade arquivada também não tem destino válido.
            if ($no->pai === null || $no->pai->arquivado_em !== null) {
                return null;
            }

            return ['redirecionar' => ['pai' => $no->pai->chave, 'setor' => $no->chave]];
        }

        return $this->daUnidade($no);
    }

    /**
     * @return array{tipo: 'local', chave: string, nome: string, rotulo: string, comarca: array{chave: string, nome: string, ibge: string|null, foruns: int}|null, forum: null, endereco: string, cep: string, email: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>, unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>, setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>, numeros: array{unidades: int, setores: int, contatos: int}, ficha: list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>}
     */
    private function daLocal(Local $local): array
    {
        // A lista de unidades é a mesma do painel da comarca: uma fonte só para
        // a régua de contagem (subárvore ativa, filho arquivado fora).
        $detalhe = $this->nosDoLocal->executar($local->chave);

        $contatos = $this->contatosDoLocal($local->id);
        $contatos_total = count($contatos);

        // O e-mail institucional do fórum tem uma linha própria em `contatos`
        // (Institucional). Exibi-lo também no cabeçalho repetiria o mesmo
        // endereço na mesma página; a lista é o lugar dele.
        $email = (string) $local->email;

        foreach ($contatos as $contato) {
            if ($contato['tipo'] === 'E-mail' && $contato['valor'] === $email) {
                $email = '';
                break;
            }
        }

        foreach ($detalhe['nos'] as $no) {
            $contatos_total += $no['contatos'];
        }

        return [
            'tipo' => 'local',
            'chave' => $local->chave,
            'nome' => $local->nome,
            'rotulo' => self::ROTULOS[$local->tipo] ?? 'local',
            'comarca' => $this->comarca($local),
            'forum' => null,
            'endereco' => (string) $local->endereco,
            'cep' => (string) $local->cep,
            'email' => $email,
            'contatos' => $contatos,
            'unidades' => $detalhe['nos'],
            'setores' => [],
            'numeros' => [
                'unidades' => count($detalhe['nos']),
                'setores' => 0,
                'contatos' => $contatos_total,
            ],
            'ficha' => $this->fichaDoLocal($local, $contatos),
        ];
    }

    /**
     * Blocos da ficha A4 do fórum ou da Sede: contatos diretos do local e, na
     * ordem do catálogo, cada unidade e cada setor com a sua subárvore. As
     * folhas sem contato continuam na ficha ("sem canal cadastrado"), como no
     * modelo da unidade; unidades intermediárias sem contato direto não viram
     * cabeçalho vazio.
     *
     * @param  list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>  $contatosLocais
     * @return list<array{titulo: string, raiz: string|null, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>
     */
    private function fichaDoLocal(Local $local, array $contatosLocais): array
    {
        $sql = <<<'SQL'
            WITH RECURSIVE arvore AS (
                SELECT n.id, n.pai_id, n.chave, n.nome, n.ordem_num, n.ordem_idx
                FROM nos n
                WHERE n.local_id = ? AND n.pai_id IS NULL AND n.arquivado_em IS NULL
                UNION ALL
                SELECT f.id, f.pai_id, f.chave, f.nome, f.ordem_num, f.ordem_idx
                FROM nos f
                JOIN arvore a ON f.pai_id = a.id
                WHERE f.arquivado_em IS NULL
            )
            SELECT n.id, n.pai_id, n.chave, n.nome, n.ordem_num, n.ordem_idx,
                   ct.chave AS contato_chave, ct.tipo AS contato_tipo,
                   ct.valor, ct.descricao, ct.fonte, ct.vigente_desde
            FROM arvore n
            LEFT JOIN contatos ct ON ct.no_id = n.id
            ORDER BY n.id,
                     ct.ordem_num NULLS LAST, ct.ordem_idx, ct.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql, [$local->id]);

        /** @var array<int, array{id: int, pai_id: int|null, chave: string, nome: string, ordem_num: float|null, ordem_idx: int, filhos: list<int>, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}> $nos */
        $nos = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;
            $id = (int) $campos['id'];

            if (! isset($nos[$id])) {
                $nos[$id] = [
                    'id' => $id,
                    'pai_id' => $campos['pai_id'] === null ? null : (int) $campos['pai_id'],
                    'chave' => (string) $campos['chave'],
                    'nome' => (string) $campos['nome'],
                    'ordem_num' => $campos['ordem_num'] === null ? null : (float) $campos['ordem_num'],
                    'ordem_idx' => (int) $campos['ordem_idx'],
                    'filhos' => [],
                    'contatos' => [],
                ];
            }

            if ($campos['contato_chave'] === null) {
                continue;
            }

            $nos[$id]['contatos'][] = [
                'chave' => (string) $campos['contato_chave'],
                'tipo' => (string) $campos['contato_tipo'],
                'valor' => (string) $campos['valor'],
                'descricao' => (string) $campos['descricao'],
                'fonte' => (string) $campos['fonte'],
                'vigente_desde' => $campos['vigente_desde'] === null ? null : (string) $campos['vigente_desde'],
            ];
        }

        $raizes = [];

        foreach ($nos as &$no) {
            if ($no['pai_id'] === null) {
                $raizes[] = $no['id'];
            } elseif (isset($nos[$no['pai_id']])) {
                $nos[$no['pai_id']]['filhos'][] = $no['id'];
            }
        }
        unset($no);

        $ordenar = static function (int $a, int $b) use ($nos): int {
            $na = $nos[$a];
            $nb = $nos[$b];

            return [$na['ordem_num'] === null, $na['ordem_num'] ?? 0.0, $na['ordem_idx'], $na['chave']]
                <=> [$nb['ordem_num'] === null, $nb['ordem_num'] ?? 0.0, $nb['ordem_idx'], $nb['chave']];
        };

        usort($raizes, $ordenar);

        $blocos = [];

        if ($contatosLocais !== []) {
            $blocos[] = [
                'titulo' => $local->tipo === 'SEDE' ? 'Contatos da sede' : 'Contatos do fórum',
                'raiz' => null,
                'contatos' => $contatosLocais,
            ];
        }

        $percorrer = function (int $id, string $caminho, string $raiz) use (&$percorrer, &$blocos, &$nos, $ordenar): void {
            $no = &$nos[$id];

            usort($no['filhos'], $ordenar);
            $temFilhos = $no['filhos'] !== [];

            if ($no['contatos'] !== [] || ! $temFilhos) {
                $blocos[] = ['titulo' => $caminho, 'raiz' => $raiz, 'contatos' => $no['contatos']];
            }

            foreach ($no['filhos'] as $filho) {
                $percorrer($filho, $caminho.' › '.$nos[$filho]['nome'], $raiz);
            }
        };

        foreach ($raizes as $raiz) {
            $percorrer($raiz, $nos[$raiz]['nome'], $nos[$raiz]['chave']);
        }

        return $blocos;
    }

    /**
     * @return array{tipo: 'unidade', chave: string, nome: string, rotulo: string, comarca: array{chave: string, nome: string, ibge: string|null, foruns: int}|null, forum: array{chave: string, nome: string}|null, endereco: string, cep: string, email: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>, unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>, setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>, numeros: array{unidades: int, setores: int, contatos: int}, ficha: array{}}
     */
    private function daUnidade(No $no): array
    {
        $local = $no->local;

        $contatos = $this->contatosDoNo($no->id);
        $setores = $this->setores($no->id);

        $contatos_total = count($contatos);

        foreach ($setores as $setor) {
            $contatos_total += count($setor['contatos']);
        }

        // Endereço próprio é exceção (18 dos 856 nós): quando existe, vale; a
        // falta volta para o local, que é quem recebe correspondência.
        $endereco = trim((string) $no->endereco) !== '' ? (string) $no->endereco : (string) $local->endereco;
        $cep = trim((string) $no->cep) !== '' ? (string) $no->cep : (string) $local->cep;

        return [
            'tipo' => 'unidade',
            'chave' => $no->chave,
            'nome' => $no->nome,
            'rotulo' => 'unidade',
            'comarca' => $this->comarca($local),
            'forum' => ['chave' => $local->chave, 'nome' => $local->nome],
            'endereco' => $endereco,
            'cep' => $cep,
            // Unidade não herda o e-mail do fórum: o endereço dela, quando
            // existe, é um contato da própria unidade no bloco abaixo.
            'email' => '',
            'contatos' => $contatos,
            'unidades' => [],
            'setores' => $setores,
            'numeros' => [
                'unidades' => 0,
                'setores' => count($setores),
                'contatos' => $contatos_total,
            ],
            'ficha' => [],
        ];
    }

    /**
     * A contagem de fóruns ativos da comarca acompanha o elo porque a comarca
     * com um só fórum não tem painel de escolha (14/12): a tela do fórum ocupa
     * o lugar dela e o elo deixa de ser link. É o mesmo recorte de
     * `ObterComarca` — fórum ativo do local ativo.
     *
     * @return array{chave: string, nome: string, ibge: string|null, foruns: int}|null
     */
    private function comarca(Local $local): ?array
    {
        if ($local->comarca === null) {
            return null;
        }

        return [
            'chave' => $local->comarca->chave,
            'nome' => $local->comarca->nome,
            'ibge' => $local->comarca->codigo_ibge,
            'foruns' => Local::query()
                ->where('comarca_id', $local->comarca_id)
                ->where('tipo', 'FORUM')
                ->whereNull('arquivado_em')
                ->count(),
        ];
    }

    /**
     * Contatos pendurados direto no local — o bloco sem título do catálogo.
     *
     * @return list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>
     */
    private function contatosDoLocal(int $localId): array
    {
        return Contato::query()
            ->where('local_id', $localId)
            ->whereNull('no_id')
            ->naOrdemDoCatalogo()
            ->get(['chave', 'tipo', 'valor', 'descricao', 'fonte', 'vigente_desde'])
            ->map(fn (Contato $contato): array => [
                'chave' => $contato->chave,
                'tipo' => $contato->tipo,
                'valor' => $contato->valor,
                'descricao' => (string) $contato->descricao,
                'fonte' => (string) $contato->fonte,
                'vigente_desde' => $contato->vigente_desde?->toDateString(),
            ])
            ->all();
    }

    /**
     * Contatos do próprio nó (sem descer a subárvore): o que o cabeçalho da
     * unidade mostra antes das seções.
     *
     * @return list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>
     */
    private function contatosDoNo(int $noId): array
    {
        return Contato::query()
            ->where('no_id', $noId)
            ->naOrdemDoCatalogo()
            ->get(['chave', 'tipo', 'valor', 'descricao', 'fonte', 'vigente_desde'])
            ->map(fn (Contato $contato): array => [
                'chave' => $contato->chave,
                'tipo' => $contato->tipo,
                'valor' => $contato->valor,
                'descricao' => (string) $contato->descricao,
                'fonte' => (string) $contato->fonte,
                'vigente_desde' => $contato->vigente_desde?->toDateString(),
            ])
            ->all();
    }

    /**
     * Setores da unidade com os contatos da subárvore de cada um, na ordem do
     * catálogo. Uma consulta só: a CTE desce a árvore uma vez e o LEFT JOIN
     * devolve uma linha por contato (ou uma linha nula para setor vazio).
     *
     * @return list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string, fonte: string, vigente_desde: string|null}>}>
     */
    private function setores(int $noId): array
    {
        $sql = <<<'SQL'
            WITH RECURSIVE arvore AS (
                SELECT n.id AS raiz_id, n.id
                FROM nos n
                WHERE n.pai_id = ? AND n.arquivado_em IS NULL
                UNION ALL
                SELECT a.raiz_id, f.id
                FROM nos f
                JOIN arvore a ON f.pai_id = a.id
                WHERE f.arquivado_em IS NULL
            )
            SELECT r.chave AS setor_chave, r.tipo AS setor_tipo, r.nome AS setor_nome,
                   ct.chave AS contato_chave, ct.tipo AS contato_tipo,
                   ct.valor, ct.descricao, ct.fonte, ct.vigente_desde
            FROM nos r
            LEFT JOIN arvore a ON a.raiz_id = r.id
            LEFT JOIN contatos ct ON ct.no_id = a.id
            WHERE r.id IN (SELECT raiz_id FROM arvore)
            ORDER BY r.ordem_num NULLS LAST, r.ordem_idx, r.chave,
                     ct.ordem_num NULLS LAST, ct.ordem_idx, ct.chave
            SQL;

        /** @var list<object> $linhas */
        $linhas = DB::select($sql, [$noId]);

        $setores = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $chave = (string) $campos['setor_chave'];

            if (! isset($setores[$chave])) {
                $setores[$chave] = [
                    'chave' => $chave,
                    'tipo' => (string) $campos['setor_tipo'],
                    'nome' => (string) $campos['setor_nome'],
                    'contatos' => [],
                ];
            }

            // Setor sem contato sai com uma linha nula do LEFT JOIN: o setor
            // existe na lista, o contato não.
            if ($campos['contato_chave'] === null) {
                continue;
            }

            $setores[$chave]['contatos'][] = [
                'chave' => (string) $campos['contato_chave'],
                'tipo' => (string) $campos['contato_tipo'],
                'valor' => (string) $campos['valor'],
                'descricao' => (string) $campos['descricao'],
                'fonte' => (string) $campos['fonte'],
                'vigente_desde' => $campos['vigente_desde'] === null ? null : (string) $campos['vigente_desde'],
            ];
        }

        return array_values($setores);
    }
}
