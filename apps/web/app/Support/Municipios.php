<?php

namespace App\Support;

use RuntimeException;

/**
 * Nomes dos 78 municípios do Espírito Santo — fatia 3, passo 5 da #75.
 *
 * A malha versionada (`resources/malha/uf32-municipios.geojson`) só traz o
 * `codarea`: o nome não vem do IBGE no arquivo. A página do município precisa
 * dizer o nome de quem não tem comarca e responder 404 para código que não é
 * município do ES, então a lista fica ao lado da malha, com a mesma coleta do
 * IBGE (README do diretório). São 78 pares `ibge => nome`, sem hierarquia.
 */
final class Municipios
{
    /** @var array<string, string>|null */
    private static ?array $nomes = null;

    /** @return array<string, string> */
    public static function todos(): array
    {
        if (self::$nomes !== null) {
            return self::$nomes;
        }

        $caminho = resource_path('malha/municipios.json');
        $bruto = file_get_contents($caminho);

        if ($bruto === false) {
            throw new RuntimeException("Não foi possível ler {$caminho}.");
        }

        /** @var array<string, string> $nomes */
        $nomes = json_decode($bruto, true, 512, JSON_THROW_ON_ERROR);

        return self::$nomes = $nomes;
    }

    public static function nome(string $ibge): ?string
    {
        return self::todos()[$ibge] ?? null;
    }
}
