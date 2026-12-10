<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property array{
 *     local: array{chave: string, tipo: string, nome: string, comarca: array{chave: string, nome: string}|null},
 *     contatos_sem_no: int,
 *     total: int,
 *     nos: list<array<string, mixed>>
 * } $resource
 */
class NosDoLocalResource extends JsonResource
{
    /** O contrato do v2 não tem envelope `data`. */
    public static $wrap = null;

    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'local' => $this->resource['local'],
            'contatos_sem_no' => $this->resource['contatos_sem_no'],
            'total' => $this->resource['total'],
            'nos' => $this->resource['nos'],
        ];
    }
}
