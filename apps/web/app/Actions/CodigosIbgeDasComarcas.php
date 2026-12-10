<?php

namespace App\Actions;

use App\Models\Comarca;

/**
 * Códigos IBGE das comarcas — o casamento da malha municipal (fatia 2).
 *
 * O mapa não guarda a lista de "sem comarca": ele cruza os `codarea` da malha
 * do IBGE com estes códigos, no navegador. A Sede (`MUN0000`) não é comarca e
 * não tem código; comarca sem código (a base sintética de um clone sem o seed
 * do v2) também fica de fora — e aí todos os 78 municípios aparecem sem
 * comarca, que é a verdade daquela base.
 *
 * @see resources/malha/README.md
 */
final class CodigosIbgeDasComarcas
{
    /** @return list<string> códigos de 7 dígitos na ordem do catálogo */
    public function executar(): array
    {
        return Comarca::query()
            ->whereNull('arquivado_em')
            ->where('codigo_ibge', '<>', '')
            ->orderBy('ordem_num')
            ->orderBy('ordem_idx')
            ->orderBy('nome')
            ->pluck('codigo_ibge')
            ->values()
            ->all();
    }
}
