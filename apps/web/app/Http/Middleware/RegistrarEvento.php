<?php

namespace App\Http\Middleware;

use App\Observabilidade\RegistroDeEventos;
use App\Observabilidade\ResumoDiario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Conta cada requisição em `eventos` depois que a resposta sai (`terminate`),
 * sem somar latência ao tempo de resposta, e dispara o resumo diário quando o
 * dia vira (#178). Falha de instrumentação nunca vira erro de página.
 */
class RegistrarEvento
{
    public function __construct(
        private readonly RegistroDeEventos $eventos,
        private readonly ResumoDiario $resumo,
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $this->eventos->registrar($request, $response);
            $this->resumo->seVirouODia();
        } catch (Throwable $e) {
            report($e);
        }
    }
}
