<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Filtro de texto das listagens (`q`): cada palavra casa por trecho no texto
 * normalizado (`b.alvo`) ou nos dígitos (`b.digitos`); é filtro, não
 * pontuação, então a ordem não muda com `q`.
 *
 * Mora aqui desde 19/12/2026 porque as folhas de contato e o índice de ramais
 * aceitam o mesmo recorte por URL. Não usa trigrama de propósito: a
 * normalização já resolve acento e caixa, e o trigrama trazia vizinhos que o
 * recorte não pediu (`vitoria` casava 194 em vez dos 166 da comarca).
 * Semelhança e ranking continuam sendo o trabalho de `GET /api/v1/busca`.
 */
final class FiltroTexto
{
    /**
     * A condição sobre a subconsulta `b`, com as colunas `alvo` e `digitos`,
     * e os parâmetros dos `LIKE`.
     *
     * @return array{0: string, 1: list<string>}
     */
    public static function condicao(string $q): array
    {
        $normalizado = trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($q))) ?? '');

        if ($normalizado === '') {
            return ['', []];
        }

        $condicoes = [];
        $parametros = [];

        /** @var list<string> $termos */
        $termos = array_values(array_unique(array_filter(explode(' ', $normalizado), fn (string $t): bool => $t !== '')));

        foreach ($termos as $termo) {
            $digitos = preg_replace('/\D+/', '', $termo) ?? '';

            $condicao = 'b.alvo LIKE ?';
            $parametros[] = '%'.$termo.'%';

            if ($digitos !== '') {
                $condicao .= ' OR b.digitos LIKE ?';
                $parametros[] = '%'.$digitos.'%';
            }

            $condicoes[] = '('.$condicao.')';
        }

        return [implode(' AND ', $condicoes), $parametros];
    }
}
