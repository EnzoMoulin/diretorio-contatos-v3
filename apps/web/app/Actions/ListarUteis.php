<?php

namespace App\Actions;

use App\Models\TelefoneUtil;
use App\Support\Procedencia;

/**
 * Lista de telefones úteis — fatia 3, passo 5 da #75.
 *
 * São 11 números de apoio que não pertencem a comarca nem a local: ficam numa
 * lista curta e plana, sem mapa de hierarquia. A ordem é a do seed
 * (`ordem_idx`, `chave`); a página só acrescenta o que a linha precisa saber:
 * se o valor está mascarado (não disca) e se há selo de procedência.
 *
 * Os números vêm agrupados pelo serviço (o local do número): o serviço tem um
 * ou mais números e cada grupo leva `nome` e `chave` estável (`UTEIS-<slug>`)
 * para a estrela de favorito ficar uma vez no cabeçalho do grupo, não em cada
 * número (15/12/2026, nona rodada). `itens` continua sendo a lista plana, na
 * ordem do seed, uma linha por número.
 */
final class ListarUteis
{
    /**
     * @return array{
     *     itens: list<array{
     *         chave: string,
     *         grupo: string,
     *         nome: string,
     *         tipo: string,
     *         valor: string,
     *         mascarado: bool,
     *         discavel: bool,
     *         vigencia: array{fonte: string, desde: string}|null
     *     }>,
     *     grupos: list<array{
     *         chave: string,
     *         nome: string,
     *         itens: list<array{
     *             chave: string,
     *             grupo: string,
     *             nome: string,
     *             tipo: string,
     *             valor: string,
     *             mascarado: bool,
     *             discavel: bool,
     *             vigencia: array{fonte: string, desde: string}|null
     *         }>
     *     }>,
     *     total: int,
     *     mascarados: int,
     *     sem_fonte: bool
     * }
     */
    public function executar(): array
    {
        $uteis = TelefoneUtil::query()
            ->orderBy('ordem_idx')
            ->orderBy('chave')
            ->get(['chave', 'nome', 'tipo', 'valor', 'fonte', 'vigente_desde']);

        $itens = [];
        $grupos = [];
        $comFonte = 0;

        foreach ($uteis as $util) {
            $valor = (string) $util->valor;
            $mascarado = str_contains($valor, 'X');
            $digitos = preg_replace('/\D+/', '', $valor) ?? '';
            $vigencia = Procedencia::vigencia((string) $util->fonte, $util->vigente_desde);

            if ($vigencia !== null) {
                $comFonte++;
            }

            $item = [
                'chave' => (string) $util->chave,
                'grupo' => TelefoneUtil::chaveDoGrupo((string) $util->nome),
                'nome' => (string) $util->nome,
                'tipo' => (string) $util->tipo,
                'valor' => $valor,
                // O X da demonstração não é número: não gera `tel:` nem disca.
                'mascarado' => $mascarado,
                'discavel' => ! $mascarado && strlen($digitos) >= 8,
                'vigencia' => $vigencia,
            ];

            $itens[] = $item;

            if (! isset($grupos[$item['grupo']])) {
                $grupos[$item['grupo']] = [
                    'chave' => $item['grupo'],
                    'nome' => $item['nome'],
                    'itens' => [],
                ];
            }

            $grupos[$item['grupo']]['itens'][] = $item;
        }

        return [
            'itens' => $itens,
            'grupos' => array_values($grupos),
            'total' => count($itens),
            'mascarados' => count(array_filter($itens, static fn (array $item): bool => $item['mascarado'])),
            // Só quando nenhuma linha tem procedência: é uma frase sobre a
            // lista inteira, não um aviso repetido em cada item.
            'sem_fonte' => $itens !== [] && $comFonte === 0,
        ];
    }
}
