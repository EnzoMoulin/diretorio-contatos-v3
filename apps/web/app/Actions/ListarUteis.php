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
 * O mesmo nome pode ter mais de um número (Escola de formação tem 2, Previdência
 * (perícia) tem 3): `grupos` junta as linhas por nome, na ordem do seed, para o
 * painel não repetir o rótulo a cada número (15/12/2026). `itens` segue plano
 * para contagens e para quem precisa de um número por vez.
 */
final class ListarUteis
{
    /**
     * @return array{
     *     itens: list<array{
     *         chave: string,
     *         nome: string,
     *         tipo: string,
     *         valor: string,
     *         mascarado: bool,
     *         discavel: bool,
     *         vigencia: array{fonte: string, desde: string}|null
     *     }>,
     *     grupos: list<array{
     *         nome: string,
     *         tipo: string,
     *         numeros: list<array{
     *             chave: string,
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
            $nome = (string) $util->nome;
            $tipo = (string) $util->tipo;
            $valor = (string) $util->valor;
            $mascarado = str_contains($valor, 'X');
            $digitos = preg_replace('/\D+/', '', $valor) ?? '';
            $vigencia = Procedencia::vigencia((string) $util->fonte, $util->vigente_desde);

            if ($vigencia !== null) {
                $comFonte++;
            }

            $item = [
                'chave' => (string) $util->chave,
                'nome' => $nome,
                'tipo' => $tipo,
                'valor' => $valor,
                // O X da demonstração não é número: não gera `tel:` nem disca.
                'mascarado' => $mascarado,
                'discavel' => ! $mascarado && strlen($digitos) >= 8,
                'vigencia' => $vigencia,
            ];

            $itens[] = $item;

            if (! isset($grupos[$nome])) {
                $grupos[$nome] = ['nome' => $nome, 'tipo' => $tipo, 'numeros' => []];
            }

            unset($item['nome'], $item['tipo']);
            $grupos[$nome]['numeros'][] = $item;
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
