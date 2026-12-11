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
 *   - **O "Geral" abre o bloco de contatos**, como no catálogo do PJES — é a
 *     linha sem título que o v2 publicava como unidade virtual. A ordem do seed
 *     não põe o Geral em primeiro (medido: 70 dos 73 locais), então a consulta
 *     força `descricao = 'Geral'` para o começo e só depois aplica a ordem do
 *     catálogo (`ordem_num`, `ordem_idx`, `chave`).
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
    private const ROTULOS = ['FORUM' => 'fórum', 'SEDE' => 'estrutura central'];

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
     *     comarca: array{chave: string, nome: string, ibge: string|null}|null,
     *     forum: array{chave: string, nome: string}|null,
     *     endereco: string,
     *     cep: string,
     *     email: string,
     *     contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>,
     *     unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>,
     *     setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>}>,
     *     numeros: array{unidades: int, setores: int, contatos: int}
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
     * @return array{tipo: 'local', chave: string, nome: string, rotulo: string, comarca: array{chave: string, nome: string, ibge: string|null}|null, forum: null, endereco: string, cep: string, email: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>, unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>, setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>}>, numeros: array{unidades: int, setores: int, contatos: int}}
     */
    private function daLocal(Local $local): array
    {
        // A lista de unidades é a mesma do painel da comarca: uma fonte só para
        // a régua de contagem (subárvore ativa, filho arquivado fora).
        $detalhe = $this->nosDoLocal->executar($local->chave);

        $contatos = $this->contatosDoLocal($local->id);
        $contatos_total = count($contatos);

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
            'email' => (string) $local->email,
            'contatos' => $contatos,
            'unidades' => $detalhe['nos'],
            'setores' => [],
            'numeros' => [
                'unidades' => count($detalhe['nos']),
                'setores' => 0,
                'contatos' => $contatos_total,
            ],
        ];
    }

    /**
     * @return array{tipo: 'unidade', chave: string, nome: string, rotulo: string, comarca: array{chave: string, nome: string, ibge: string|null}|null, forum: array{chave: string, nome: string}|null, endereco: string, cep: string, email: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>, unidades: list<array{chave: string, tipo: string, nome: string, nos: int, contatos: int}>, setores: list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>}>, numeros: array{unidades: int, setores: int, contatos: int}}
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
            'email' => (string) $local->email,
            'contatos' => $contatos,
            'unidades' => [],
            'setores' => $setores,
            'numeros' => [
                'unidades' => 0,
                'setores' => count($setores),
                'contatos' => $contatos_total,
            ],
        ];
    }

    /**
     * @return array{chave: string, nome: string, ibge: string|null}|null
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
        ];
    }

    /**
     * Contatos pendurados direto no local — o bloco sem título do catálogo.
     *
     * @return list<array{chave: string, tipo: string, valor: string, descricao: string}>
     */
    private function contatosDoLocal(int $localId): array
    {
        return Contato::query()
            ->where('local_id', $localId)
            ->whereNull('no_id')
            ->orderByRaw("CASE WHEN descricao = 'Geral' THEN 0 ELSE 1 END")
            ->orderByRaw('ordem_num NULLS LAST')
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get(['chave', 'tipo', 'valor', 'descricao'])
            ->map(fn (Contato $contato): array => [
                'chave' => $contato->chave,
                'tipo' => $contato->tipo,
                'valor' => $contato->valor,
                'descricao' => (string) $contato->descricao,
            ])
            ->all();
    }

    /**
     * Contatos do próprio nó (sem descer a subárvore): o que o cabeçalho da
     * unidade mostra antes das seções.
     *
     * @return list<array{chave: string, tipo: string, valor: string, descricao: string}>
     */
    private function contatosDoNo(int $noId): array
    {
        return Contato::query()
            ->where('no_id', $noId)
            ->orderByRaw("CASE WHEN descricao = 'Geral' THEN 0 ELSE 1 END")
            ->orderByRaw('ordem_num NULLS LAST')
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get(['chave', 'tipo', 'valor', 'descricao'])
            ->map(fn (Contato $contato): array => [
                'chave' => $contato->chave,
                'tipo' => $contato->tipo,
                'valor' => $contato->valor,
                'descricao' => (string) $contato->descricao,
            ])
            ->all();
    }

    /**
     * Setores da unidade com os contatos da subárvore de cada um, na ordem do
     * catálogo. Uma consulta só: a CTE desce a árvore uma vez e o LEFT JOIN
     * devolve uma linha por contato (ou uma linha nula para setor vazio).
     *
     * @return list<array{chave: string, tipo: string, nome: string, contatos: list<array{chave: string, tipo: string, valor: string, descricao: string}>}>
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
                   ct.valor, ct.descricao
            FROM nos r
            LEFT JOIN arvore a ON a.raiz_id = r.id
            LEFT JOIN contatos ct ON ct.no_id = a.id
            WHERE r.id IN (SELECT raiz_id FROM arvore)
            ORDER BY r.ordem_num NULLS LAST, r.ordem_idx, r.chave,
                     CASE WHEN ct.descricao = 'Geral' THEN 0 ELSE 1 END,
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
            ];
        }

        return array_values($setores);
    }
}
