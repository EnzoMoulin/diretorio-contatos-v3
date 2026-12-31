<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita só a consulta de CEP da capa (`/?cep=…`), que dispara chamada externa
 * de geocodificação; a capa sem CEP e o restante continuam livres. O nome
 * `cep` do limitador é registrado no AppServiceProvider (M-01).
 */
final class LimitarCep
{
    public function handle(Request $request, Closure $next): Response
    {
        $cep = $request->query('cep');

        if (! is_string($cep) || trim($cep) === '') {
            return $next($request);
        }

        $chave = 'cep|'.$request->ip();
        $limite = (int) config('diretorio.limites.cep', 30);

        if (RateLimiter::tooManyAttempts($chave, $limite)) {
            $retryAfter = (string) RateLimiter::availableIn($chave);

            return response()->json(
                ['mensagem' => 'Muitas consultas de CEP. Tente novamente em instantes.'],
                429,
                ['Retry-After' => $retryAfter],
            );
        }

        RateLimiter::hit($chave, 60);

        return $next($request);
    }
}
