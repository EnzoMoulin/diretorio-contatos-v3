<?php

namespace App\Actions;

use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use Illuminate\Support\Facades\DB;

/**
 * Códigos guardados no navegador viram linhas da tela de favoritos (fatia 3,
 * passo 4 da #75).
 *
 * Decisões que valem registro:
 *
 *   - **Favorito é de nó, nunca de contato** (plano §5.8): contato muda de
 *     número, o lugar permanece. O navegador guarda só a chave; nome, tipo,
 *     contagem e destino vêm desta ação.
 *   - **A página Telefones úteis também é favorita de lugar** (15/12/2026):
 *     chave fixa `UTEIS`, tipo `lista`, sem contagem — a lista não pertence a
 *     comarca nem a um nó.
 *   - **Cada serviço da lista é um local/setor favoritável** (15/12/2026): o
 *     subtítulo (`nome`) reúne um ou mais números, e o favorito é do serviço,
 *     não do número. A chave `UTEIS-<slug do nome>` resolve para uma linha do
 *     tipo `setor`, com a contagem de números e a âncora do primeiro deles.
 *   - **Código que não existe mais não vira linha nem erro.** Setor arquivado,
 *     local removido ou chave inventada saem calados: a lista é histórica, e
 *     um favorito velho não pode derrubar a tela.
 *   - **A ordem é a do navegador**, não a do catálogo: é a ordem em que quem
 *     guardou espera ver.
 *   - **Setor aponta para a unidade com a âncora dele**, como o 302 da página
 *     do local; unidade e local apontam para a própria página.
 */
final class ResolverFavoritos
{
    public const CHAVE_UTEIS = 'UTEIS';

    public function __construct(private readonly ListarNosDoLocal $nosDoLocal)
    {
    }

    /**
     * @param  list<string>  $chaves
     * @return list<array{chave: string, nome: string, tipo: string, contexto: string, contatos: int|null, url: string}>
     */
    public function executar(array $chaves): array
    {
        $chaves = array_values(array_unique(array_filter(array_map(
            static fn (mixed $chave): string => strtoupper(trim((string) $chave)),
            $chaves,
        ))));

        if ($chaves === []) {
            return [];
        }

        $locais = Local::query()
            ->with('comarca:id,chave,nome')
            ->whereIn('chave', $chaves)
            ->whereNull('arquivado_em')
            ->get()
            ->keyBy('chave');

        $nos = No::query()
            ->with(['local', 'pai:id,chave,nome,pai_id,arquivado_em'])
            ->whereIn('chave', $chaves)
            ->whereNull('arquivado_em')
            ->get()
            ->keyBy('chave');

        $linhas = [];

        foreach ($chaves as $chave) {
            if ($chave === self::CHAVE_UTEIS) {
                $linhas[] = [
                    'chave' => self::CHAVE_UTEIS,
                    'nome' => 'Telefones úteis',
                    'tipo' => 'lista',
                    'contexto' => 'Espírito Santo',
                    'contatos' => null,
                    'url' => route('uteis'),
                ];

                continue;
            }

            if (str_starts_with($chave, TelefoneUtil::PREFIXO_GRUPO)) {
                $linha = $this->linhaDoGrupoDeUteis($chave);

                if ($linha !== null) {
                    $linhas[] = $linha;
                }

                continue;
            }

            $local = $locais->get($chave);

            if ($local !== null) {
                $linhas[] = $this->linhaDoLocal($local);

                continue;
            }

            $no = $nos->get($chave);
            $linha = $no === null ? null : $this->linhaDoNo($no);

            if ($linha !== null) {
                $linhas[] = $linha;
            }
        }

        return $linhas;
    }

    /**
     * Serviço de Telefones úteis: o subtítulo é o local, com um ou mais
     * números. A chave vem do nome; chave que não corresponde a nenhum
     * serviço atual some, como um setor arquivado.
     *
     * @return array{chave: string, nome: string, tipo: string, contexto: string, contatos: int, url: string}|null
     */
    private function linhaDoGrupoDeUteis(string $chave): ?array
    {
        $doGrupo = TelefoneUtil::query()
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get(['chave', 'nome'])
            ->filter(static fn (TelefoneUtil $util): bool => TelefoneUtil::chaveDoGrupo((string) $util->nome) === $chave);

        $primeiro = $doGrupo->first();

        if ($primeiro === null) {
            return null;
        }

        return [
            'chave' => $chave,
            'nome' => (string) $primeiro->nome,
            'tipo' => 'setor',
            'contexto' => 'Telefones úteis',
            'contatos' => $doGrupo->count(),
            'url' => route('uteis').'#'.$primeiro->chave,
        ];
    }

    /**
     * @return array{chave: string, nome: string, tipo: string, contexto: string, contatos: int, url: string}
     */
    private function linhaDoLocal(Local $local): array
    {
        // A mesma régua da página do local: contatos sem nó + subárvore ativa
        // de cada unidade. O detalhe já valida a chave e traz a ordem.
        $detalhe = $this->nosDoLocal->executar($local->chave);
        $contatos = $detalhe['contatos_sem_no'];

        foreach ($detalhe['nos'] as $no) {
            $contatos += $no['contatos'];
        }

        return [
            'chave' => $local->chave,
            'nome' => $local->nome,
            'tipo' => $local->tipo === 'FORUM' ? 'fórum/órgão' : 'estrutura central',
            'contexto' => $local->comarca_id === null ? 'Espírito Santo' : $local->comarca->nome,
            'contatos' => $contatos,
            'url' => route('local', $local->chave),
        ];
    }

    /**
     * @return array{chave: string, nome: string, tipo: string, contexto: string, contatos: int, url: string}|null
     */
    private function linhaDoNo(No $no): ?array
    {
        if ($no->local === null || $no->local->arquivado_em !== null) {
            return null;
        }

        // Chave com pai ausente no banco é órfã, como na página do local.
        if ($no->pai_id !== null && $no->pai === null) {
            return null;
        }

        // A raiz é a unidade; o setor é o nó com pai. A profundidade medida é
        // 1, mas o laço não depende disso e para em 10 para chave em ciclo.
        $raiz = $no;
        $ancestral = $no->pai;
        $degraus = 0;

        while ($ancestral !== null && $degraus++ < 10) {
            if ($ancestral->arquivado_em !== null) {
                return null;
            }

            $raiz = $ancestral;
            $ancestral = $ancestral->pai;
        }

        $setor = $raiz->id !== $no->id;

        return [
            'chave' => $no->chave,
            'nome' => $no->nome,
            'tipo' => $setor ? 'setor' : 'unidade',
            'contexto' => $setor ? (string) $no->pai?->nome : (string) $no->local->nome,
            'contatos' => $this->contatosDaSubarvore($no->id),
            'url' => $setor
                ? route('local', $raiz->chave).'#'.$no->chave
                : route('local', $no->chave),
        ];
    }

    /** Conta a subárvore ativa do nó — filho arquivado não soma. */
    private function contatosDaSubarvore(int $noId): int
    {
        $sql = <<<'SQL'
            WITH RECURSIVE arvore AS (
                SELECT id FROM nos WHERE id = ? AND arquivado_em IS NULL
                UNION ALL
                SELECT f.id FROM nos f JOIN arvore a ON f.pai_id = a.id
                WHERE f.arquivado_em IS NULL
            )
            SELECT count(*) AS total FROM contatos WHERE no_id IN (SELECT id FROM arvore)
            SQL;

        return (int) DB::selectOne($sql, [$noId])->total;
    }
}
