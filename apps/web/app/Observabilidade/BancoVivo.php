<?php

namespace App\Observabilidade;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A sonda de banco do `/healthz` (#178): um `select 1` e o tempo de ida e
 * volta. A exceção não é reportada de propósito — um banco fora do ar com um
 * monitor batendo a cada 30 s viraria uma linha de log a cada batida; o 503
 * já conta a história.
 */
class BancoVivo
{
    /**
     * @return array{ok: bool, latencia_ms: float|null}
     */
    public function medir(): array
    {
        $inicio = hrtime(true);

        try {
            DB::select('select 1');
        } catch (Throwable) {
            return ['ok' => false, 'latencia_ms' => null];
        }

        return [
            'ok' => true,
            'latencia_ms' => round((hrtime(true) - $inicio) / 1e6, 1),
        ];
    }
}
