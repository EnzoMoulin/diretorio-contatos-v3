<?php

namespace App\Http\Controllers;

use App\Observabilidade\BancoVivo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * `GET /healthz` (#178): o estado que o `/up` não mostra.
 *
 * O `/up` (healthCheckPath do Render) só prova que o processo responde — de
 * propósito, para o serviço não entrar em reinício em cascata quando o Neon
 * cai. O `/healthz` é a sonda de operação: consulta o banco, mede a latência
 * e diz qual commit está no ar (`RENDER_GIT_COMMIT` no Render, `APP_COMMIT`
 * local). Fora do grupo `web`: sem sessão, sem cookie, sem CSRF — um monitor
 * não deve criar linha em `sessions`.
 *
 * Com `SAUDE_TOKEN` definido (B-07), a sonda exige `X-Saude-Token` igual ao
 * segredo; sem o header (ou com valor errado) responde 401 sem consultar o
 * banco e sem expor commit/latência. Sem token configurado, o payload é o
 * público de sempre — o teste e o monitor local continuam funcionando.
 */
class SaudeController extends Controller
{
    public function __invoke(Request $request, BancoVivo $banco): JsonResponse
    {
        $token = config('app.saude_token');

        if (is_string($token) && $token !== '') {
            $enviado = $request->header('X-Saude-Token');

            if (! is_string($enviado) || ! hash_equals($token, $enviado)) {
                return response()->json(['mensagem' => 'Não autorizado.'], 401, [
                    'Cache-Control' => 'no-store',
                ]);
            }
        }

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
