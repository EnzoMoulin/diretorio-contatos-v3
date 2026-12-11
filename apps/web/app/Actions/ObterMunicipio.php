<?php

namespace App\Actions;

use App\Models\Comarca;
use App\Support\Municipios;

/**
 * Município por código IBGE — fatia 3, passo 5 da #75.
 *
 * A rota `/municipio/{ibge}` existe para o caso em que o mapa tem polígono e a
 * base não tem comarca. Comarca ativa manda **302** para `/comarca/{chave}`,
 * pelo mesmo motivo do setor em `ObterLocal`: o vínculo pode mudar sem o
 * código do município mudar, e o navegador não deve guardar o destino.
 *
 * Código desconhecido é `null` (404): fora dos 78 municípios do ES não há
 * página, nem a de "sem comarca" — o estado vazio só afirma a ausência de
 * comarca onde o município existe de verdade. E comarca arquivada não conta:
 * a base ativa não declara quem atende o município.
 */
final class ObterMunicipio
{
    /**
     * @return array{redirecionar: string}|array{
     *     ibge: string,
     *     nome: string,
     *     municipios: int,
     *     comComarca: int,
     *     semComarca: int
     * }|null
     */
    public function executar(string $ibge): ?array
    {
        $ibge = trim($ibge);

        if (preg_match('/^\d{7}$/', $ibge) !== 1) {
            return null;
        }

        $nomes = Municipios::todos();
        $nome = $nomes[$ibge] ?? null;

        if ($nome === null) {
            return null;
        }

        $comarca = Comarca::query()
            ->where('codigo_ibge', $ibge)
            ->whereNull('arquivado_em')
            ->value('chave');

        if ($comarca !== null) {
            return ['redirecionar' => (string) $comarca];
        }

        // A contagem é da base ativa e só considera código que existe na lista:
        // comarca com IBGE inventado não pode fazer o total passar de 78.
        $codigos = Comarca::query()
            ->whereNull('arquivado_em')
            ->where('codigo_ibge', '!=', '')
            ->pluck('codigo_ibge')
            ->map(static fn ($codigo): string => (string) $codigo)
            ->all();

        $comComarca = count(array_intersect(array_keys($nomes), $codigos));

        return [
            'ibge' => $ibge,
            'nome' => $nome,
            'municipios' => count($nomes),
            'comComarca' => $comComarca,
            'semComarca' => count($nomes) - $comComarca,
        ];
    }
}
