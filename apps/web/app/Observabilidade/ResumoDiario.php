<?php

namespace App\Observabilidade;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * O resumo diário do `eventos` (#178).
 *
 * No Render free não há cron: o resumo do último dia com tráfego é impresso no
 * log na primeira requisição de um dia diferente, quando o marcador em cache
 * (`eventos.ultimo-dia`) ainda aponta para o dia anterior. O comando
 * `eventos:resumo` lê o mesmo cálculo sob demanda.
 */
class ResumoDiario
{
    public const CHAVE_CACHE = 'eventos.ultimo-dia';

    public function seVirouODia(): void
    {
        $hoje = now()->toDateString();
        $ultimo = Cache::get(self::CHAVE_CACHE);

        if ($ultimo === null) {
            Cache::put(self::CHAVE_CACHE, $hoje, now()->addDays(7));

            return;
        }

        if ($ultimo === $hoje) {
            return;
        }

        $resumo = $this->doDia($ultimo);

        if ($resumo['total'] > 0) {
            Log::info('resumo diario', $resumo);
        }

        Cache::put(self::CHAVE_CACHE, $hoje, now()->addDays(7));
    }

    /**
     * @return array{dia: string, total: int, erros: int, erros_servidor: int, por_status: array<int, int>, rotas: list<array{rota: string, total: int, erros: int}>}
     */
    public function doDia(string $dia): array
    {
        $linhas = DB::table('eventos')
            ->where('dia', $dia)
            ->get(['rota', 'status', 'contagem']);

        $porStatus = [];
        $porRota = [];
        $total = 0;
        $erros = 0;
        $errosServidor = 0;

        foreach ($linhas as $linha) {
            $contagem = (int) $linha->contagem;
            $status = (int) $linha->status;
            $erro = $status >= 400;

            $total += $contagem;

            if ($erro) {
                $erros += $contagem;
            }

            if ($status >= 500) {
                $errosServidor += $contagem;
            }

            $porStatus[$status] = ($porStatus[$status] ?? 0) + $contagem;

            $porRota[$linha->rota] ??= ['rota' => $linha->rota, 'total' => 0, 'erros' => 0];
            $porRota[$linha->rota]['total'] += $contagem;

            if ($erro) {
                $porRota[$linha->rota]['erros'] += $contagem;
            }
        }

        ksort($porStatus);

        $rotas = array_values($porRota);
        usort($rotas, fn (array $a, array $b) => [$b['total'], $a['rota']] <=> [$a['total'], $b['rota']]);

        return [
            'dia' => $dia,
            'total' => $total,
            'erros' => $erros,
            'erros_servidor' => $errosServidor,
            'por_status' => $porStatus,
            'rotas' => array_slice($rotas, 0, 5),
        ];
    }
}
