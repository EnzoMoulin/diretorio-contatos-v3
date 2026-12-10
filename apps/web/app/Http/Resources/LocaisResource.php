<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     filtros: array{comarca: string|null, tipo: string|null},
 *     total: int,
 *     locais: list<array<string, mixed>>
 * } $resource
 */
class LocaisResource extends JsonResource
{
    /** O contrato do v2 não tem envelope `data`. */
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'filtros' => $this->resource['filtros'],
            'total' => $this->resource['total'],
            'locais' => $this->resource['locais'],
        ];
    }
}
