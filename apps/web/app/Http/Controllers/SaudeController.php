<?php

namespace App\Http\Controllers;

use App\Observabilidade\BancoVivo;
use Illuminate\Http\JsonResponse;

/**
 * `GET /healthz` (#178): o estado que o `/up` não mostra.
 *
 * O `/up` (healthCheckPath do Render) só prova que o processo responde — de
 * propósito, para o serviço não entrar em reinício em cascata quando o Neon
 * cai. O `/healthz` é a sonda de operação: consulta o banco, mede a latência
 * e diz qual commit está no ar (`RENDER_GIT_COMMIT` no Render, `APP_COMMIT`
 * local). Fora do grupo `web`: sem sessão, sem cookie, sem CSRF — um monitor
 * não deve criar linha em `sessions`.
 */
class SaudeController extends Controller
{
    public function __invoke(BancoVivo $banco): JsonResponse
    {
        $medida = $banco->medir();

        return response()->json([
            'ok' => $medida['ok'],
            'commit' => $this->commit(),
            'banco' => $medida,
            'hora' => now()->toIso8601String(),
        ], $medida['ok'] ? 200 : 503, [
            'Cache-Control' => 'no-store',
        ]);
    }

    private function commit(): ?string
    {
        $commit = config('app.commit');

        return is_string($commit) && $commit !== '' ? substr($commit, 0, 7) : null;
    }
}
