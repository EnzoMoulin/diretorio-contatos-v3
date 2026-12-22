<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Realce do termo buscado no resultado (22/12/2026).
 *
 * A busca ignora acento, caixa e palavra curta (< 3 letras, como `Buscar::termos`).
 * O realce usa a mesma régua: cada palavra de conteúdo vira um trecho entre
 * `<mark class="realce">`, casando também as formas acentuadas no texto original
 * (procurar `cartorio` realça `Cartório`). O texto é sempre escapado antes de
 * entrar no HTML; o único markup é o `<mark>`.
 */
final class Realce
{
    /** Formas acentuadas das letras que a normalização reduz para ASCII. */
    private const CLASSES = [
        'a' => '[aáàâãä]',
        'e' => '[eéèêë]',
        'i' => '[iíìîï]',
        'o' => '[oóòôõö]',
        'u' => '[uúùûü]',
        'c' => '[cç]',
        'n' => '[nñ]',
    ];

    /** @return list<string> */
    public static function termos(string $termo): array
    {
        $normalizado = self::normalizar($termo);
        $palavras = preg_split('/\s+/', $normalizado) ?: [];
        $termos = array_values(array_unique(array_filter(
            $palavras,
            fn (string $palavra): bool => strlen($palavra) >= 3,
        )));

        usort($termos, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return $termos;
    }

    public static function casa(string $texto, string $termo): bool
    {
        $alvo = self::normalizar($texto);

        foreach (self::termos($termo) as $palavra) {
            if (str_contains($alvo, $palavra)) {
                return true;
            }
        }

        return false;
    }

    public static function destacar(string $texto, string $termo): HtmlString
    {
        $termos = self::termos($termo);

        if ($texto === '' || $termos === []) {
            return new HtmlString(e($texto));
        }

        $padroes = [];

        foreach ($termos as $palavra) {
            $padrao = '';

            foreach (str_split($palavra) as $letra) {
                $padrao .= self::CLASSES[$letra] ?? preg_quote($letra, '/');
            }

            $padroes[] = $padrao;
        }

        $regex = '/('.implode('|', $padroes).')/iu';
        $partes = preg_split($regex, $texto, -1, PREG_SPLIT_DELIM_CAPTURE);

        if ($partes === false) {
            return new HtmlString(e($texto));
        }

        $html = '';

        foreach ($partes as $parte) {
            if ($parte === '') {
                continue;
            }

            $html .= preg_match('/^(?:'.implode('|', $padroes).')$/iu', $parte) === 1
                ? '<mark class="realce">'.e($parte).'</mark>'
                : e($parte);
        }

        return new HtmlString($html);
    }

    private static function normalizar(string $texto): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($texto))) ?? '');
    }
}
