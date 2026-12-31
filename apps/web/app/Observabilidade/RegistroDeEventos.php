<?php

namespace App\Observabilidade;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Grava a contagem diária de requisições em `eventos` (uma linha por dia,
 * método, rota e status). O que entra é o padrão da rota (`local/{chave}`),
 * nunca o caminho concreto: a cardinalidade fica limitada ao número de rotas
 * e nenhuma chave ou termo de busca vai parar no banco por causa da métrica.
 * O dia é o civil em UTC (timezone do app).
 *
 * Volume (B-12): o upsert é uma escrita por requisição e serializa no contador
 * do dia. No Render free não há Redis e a fila é `sync`; mover para fila ou
 * amostragem exigiria infra nova ou mudaria o contrato do `resumo diario`.
 * O registro segue síncrono, com uma linha por (dia, método, rota, status) e
 * `ON CONFLICT` atômico; se o tráfego justificar, o próximo passo é Redis/fila
 * mantendo esta tabela.
 */
class RegistroDeEventos
{
    /** Rotas de infraestrutura — o health check não é tráfego do diretório. */
    public const IGNORADAS = ['up', 'healthz'];

    private const SEM_ROTA = '(sem rota)';

    public function registrar(Request $request, Response $response): void
    {
        $rota = $request->route()?->uri();

        if (in_array($rota, self::IGNORADAS, true)) {
            return;
        }

        DB::statement(
            'INSERT INTO eventos (dia, metodo, rota, status, contagem)
             VALUES (?, ?, ?, ?, 1)
             ON CONFLICT (dia, metodo, rota, status)
             DO UPDATE SET contagem = eventos.contagem + 1',
            [
                now()->toDateString(),
                $request->method(),
                mb_substr($rota ?? self::SEM_ROTA, 0, 120),
                $response->getStatusCode(),
            ]
        );
    }
}
