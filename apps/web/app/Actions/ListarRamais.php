<?php

namespace App\Actions;

use App\Support\FiltroTexto;
use Illuminate\Support\Facades\DB;

/**
 * Índice reverso de ramais (issue #7, fila de 15/11/2026; folha A4 desde 18/12/2026).
 *
 * A pergunta do balcão é "quem é o ramal 1234?" e o produto só respondia por
 * lugar. Esta ação lê os contatos de tipo `Ramal` e devolve, para cada um, o
 * contexto em que ele aparece na árvore: comarca (ou Sede), unidade e setor.
 *
 * Desde 19/12/2026 a ordem é a do catálogo, a mesma das folhas de telefones,
 * WhatsApp e e-mails (`locais.ordem_num`, `locais.ordem_idx`,
 * `contatos.ordem_idx`, `chave`); antes era numérica por `so_digitos(valor)`,
 * com os mascarados (`XXXX`) no fim. A folha põe o lugar à esquerda e o ramal
 * à direita, e avisa que a base é de demonstração quando há mascarados. A
 * busca por prefixo saiu com a tela (18/12/2026); a mesma data da ordem trouxe
 * o recorte por URL das folhas de contato — `comarca`, `local`, `no` e `q` —:
 * sem recorte, a folha imprime o índice inteiro.
 */
final class ListarRamais
{
    /**
     * @return array{
     *     itens: list<array{chave: string, valor: string, comarca: string, local: string, local_tipo: string, unidade: string, setor: string|null, digitos: string}>,
     *     total_geral: int,
     *     mascarados: int,
     *     filtros: array{comarca: string|null, local: string|null, no: string|null, q: string}
     * }
     */
    public function executar(
        ?string $comarca = null,
        ?string $local = null,
        ?string $no = null,
        string $q = '',
    ): array {
        $q = trim($q);

        [$core, $parametros] = $this->consulta($comarca, $local, $no);
        [$condicaoTexto, $parametrosTexto] = FiltroTexto::condicao($q);

        $onde = $condicaoTexto === '' ? '' : ' WHERE '.$condicaoTexto;
        $parametrosOnde = array_merge($parametros, $parametrosTexto);

        /** @var list<object> $linhas */
        $linhas = DB::select(
            'SELECT b.chave, b.valor, b.comarca, b.local, b.local_tipo, b.unidade, b.setor, b.digitos'
                .' FROM ('.$core.') b'.$onde
                .' ORDER BY b.ordem_local NULLS LAST, b.ordem_local_idx, b.ordem_contato_idx, b.chave',
            $parametrosOnde,
        );

        $itens = [];

        foreach ($linhas as $linha) {
            /** @var array<string, mixed> $campos */
            $campos = (array) $linha;

            $itens[] = [
                'chave' => (string) $campos['chave'],
                'valor' => (string) $campos['valor'],
                'comarca' => (string) $campos['comarca'],
                'local' => (string) $campos['local'],
                'local_tipo' => (string) $campos['local_tipo'],
                'unidade' => (string) $campos['unidade'],
                'setor' => $campos['setor'] === null ? null : (string) $campos['setor'],
                'digitos' => (string) $campos['digitos'],
            ];
        }

        // O aviso de demonstração e a contagem somam só o recorte: a folha não
        // pode dizer "1 de 4" numa folha que mostra 3.
        $ondeMascara = $condicaoTexto === ''
            ? " WHERE b.digitos = ''"
            : ' WHERE ('.$condicaoTexto.") AND b.digitos = ''";

        return [
            'itens' => $itens,
            'total_geral' => (int) DB::scalar('SELECT count(*) AS n FROM ('.$core.') b'.$onde, $parametrosOnde),
            'mascarados' => (int) DB::scalar('SELECT count(*) AS n FROM ('.$core.') b'.$ondeMascara, $parametrosOnde),
            'filtros' => [
                'comarca' => $comarca,
                'local' => $local,
                'no' => $no,
                'q' => $q,
            ],
        ];
    }

    /**
     * Corpo comum das três consultas: os ramais com o recorte de escopo; o
     * texto `q` entra por fora, sobre `alvo` e `digitos`, como em
     * `ListarContatos`.
     *
     * @return array{0: string, 1: list<string>}
     */
    private function consulta(?string $comarca, ?string $local, ?string $no): array
    {
        $condicoes = ["ct.tipo = 'Ramal'"];
        $parametros = [];

        if ($comarca !== null && $comarca !== '') {
            $condicoes[] = 'cm.chave = ?';
            $parametros[] = $comarca;
        }

        if ($local !== null && $local !== '') {
            $condicoes[] = 'l.chave = ?';
            $parametros[] = $local;
        }

        if ($no !== null && $no !== '') {
            $condicoes[] = '(ct.no_id = (SELECT id FROM nos WHERE chave = ?)'
                .' OR ct.no_id IN (SELECT id FROM nos WHERE pai_id = (SELECT id FROM nos WHERE chave = ?)))';
            $parametros[] = $no;
            $parametros[] = $no;
        }

        $sql = <<<'SQL'
            SELECT ct.chave,
                   ct.valor,
                   COALESCE(cm.nome, 'Sede') AS comarca,
                   l.nome AS local,
                   l.tipo AS local_tipo,
                   COALESCE(pai.nome, n.nome, l.nome) AS unidade,
                   CASE WHEN pai.id IS NOT NULL THEN n.nome END AS setor,
                   ct.busca_digitos AS digitos,
                   l.ordem_num AS ordem_local,
                   l.ordem_idx AS ordem_local_idx,
                   ct.ordem_idx AS ordem_contato_idx,
                   norm_texto(
                       coalesce(ct.descricao, '') || ' ' || coalesce(ct.valor, '') || ' ' ||
                       coalesce(n.nome, '') || ' ' || coalesce(pai.nome, '') || ' ' ||
                       l.nome || ' ' || coalesce(cm.nome, '')
                   ) AS alvo
              FROM contatos ct
              JOIN locais l ON l.id = ct.local_id
              LEFT JOIN comarcas cm ON cm.id = l.comarca_id
              LEFT JOIN nos n ON n.id = ct.no_id
              LEFT JOIN nos pai ON pai.id = n.pai_id
            SQL;

        return [$sql.' WHERE '.implode(' AND ', $condicoes), $parametros];
    }
}
