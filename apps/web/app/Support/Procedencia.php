<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Selo de procedência — a mesma regra para contato e telefone útil.
 *
 * O selo só afirma o que está declarado: precisa de fonte **e** data. O seed de
 * demonstração grava `seed_mascarado.json` em todos os contatos e nenhuma data;
 * publicar a fonte sozinha diria "atual" ao visitante, e é ruído, não
 * procedência. Fonte vazia ou data nula também não viram selo.
 */
final class Procedencia
{
    /** Marcador do seed de demonstração na coluna `fonte` — não é procedência. */
    private const FONTE_DEMO = 'seed_mascarado.json';

    /** @return array{fonte: string, desde: string}|null */
    public static function vigencia(string $fonte, ?CarbonInterface $desde): ?array
    {
        $fonte = trim($fonte);

        if ($fonte === '' || $fonte === self::FONTE_DEMO || $desde === null) {
            return null;
        }

        return [
            'fonte' => $fonte,
            'desde' => $desde->format('m/Y'),
        ];
    }
}
