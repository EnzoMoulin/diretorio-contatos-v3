<?php

namespace App\Actions;

use App\Models\Local;
use Illuminate\Database\Eloquent\Builder;

/**
 * Locais do diretório — 72 fóruns e a Sede (passo 1 da retomada da #43).
 *
 * O v2 respondia `GET /api/foruns?comarca_id=` com ids numéricos que só
 * existiam naquele banco. A v3 responde a mesma pergunta pela chave lógica
 * (`FOR####`, `MUN0000`), e é este mapa nome→chave que faltava ao comparador
 * de contrato.
 *
 * Decisões que valem registro:
 *
 *   - **`nos` é o primeiro nível, não a árvore.** O v2 chamava de `n_unidades`
 *     a contagem de unidades do fórum, e ela inclui uma unidade virtual que o
 *     catálogo do PJES não tem: "Atendimento geral" é o nome que o v2 deu ao
 *     bloco de contatos que o catálogo imprime sem título, direto sob o
 *     cabeçalho do fórum. Na v3 esses contatos são `no_id` nulo. Logo
 *     **`n_unidades` do v2 = `nos` + 1 quando há contato no nível do local** —
 *     no seed os 72 fóruns têm, de 1 a 25 (conferido nos dois catálogos e em
 *     `docs/paridade/esperado.json`, 10/12/2026).
 *   - **A Sede não é comarca.** Entra como local `tipo = SEDE`, com `comarca`
 *     nulo, e é o primeiro item — é a linha `MUN0000` do catálogo, ordem 1.
 *   - **A ordem é a do catálogo**, não a alfabética: comarca por
 *     `ordem_num`/`ordem_idx` e, dentro dela, o local pela mesma dupla.
 *     Ordenar por nome foi o defeito que colocou "Fórum Criminal" antes de
 *     "Fórum Cível" no v2, porque `í` é maior que `r` em bytes.
 *   - **Contato do local conta.** `contatos` soma os que estão no local e os
 *     que estão nos nós dele — é o número que o v2 mostrava no fórum.
 */
final class ListarLocais
{
    /**
     * @return array{
     *     filtros: array{comarca: string|null, tipo: string|null},
     *     total: int,
     *     locais: array<int, array<string, mixed>>
     * }
     */
    public function executar(?string $comarca = null, ?string $tipo = null): array
    {
        $locais = Local::query()
            ->with('comarca:id,chave,nome')
            ->whereNull('arquivado_em')
            ->when($comarca !== null, fn (Builder $q) => $q->whereHas(
                'comarca',
                fn (Builder $c) => $c->where('chave', $comarca),
            ))
            ->when($tipo !== null, fn (Builder $q) => $q->where('tipo', $tipo))
            ->withCount(['nos as nos_count' => fn (Builder $q) => $q
                ->whereNull('pai_id')
                ->whereNull('arquivado_em'),
            ])
            ->withCount('contatos')
            ->orderByRaw('(select c.ordem_num from comarcas c where c.id = locais.comarca_id) nulls first')
            ->orderByRaw('(select c.ordem_idx from comarcas c where c.id = locais.comarca_id) nulls first')
            ->orderBy('ordem_num')
            ->orderBy('ordem_idx')
            ->get()
            ->map(fn (Local $local): array => [
                'chave' => $local->chave,
                'tipo' => $local->tipo,
                'nome' => $local->nome,
                'comarca' => $local->comarca === null ? null : [
                    'chave' => $local->comarca->chave,
                    'nome' => $local->comarca->nome,
                ],
                'nos' => (int) $local->nos_count,
                'contatos' => (int) $local->contatos_count,
            ])
            ->values()
            ->all();

        return [
            'filtros' => ['comarca' => $comarca, 'tipo' => $tipo],
            'total' => count($locais),
            'locais' => $locais,
        ];
    }
}
