<?php

use App\Http\Controllers\SaudeController;
use App\Http\Middleware\RegistrarEvento;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // `/healthz` (#178) é sonda de operação, não página: registrado fora
            // do grupo `web` (sem sessão, cookie ou CSRF) e do `api` (sem
            // throttle) — um monitor não deve criar linha em `sessions` nem
            // esbarrar em limite de taxa.
            Route::get('/healthz', SaudeController::class)->name('saude');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // O Render termina o TLS no proxy e repassa HTTP para o container. Sem
        // confiar no X-Forwarded-Proto, o Laravel monta toda URL gerada em
        // `http://` — assets do @vite, links e formulários — e o navegador
        // bloqueia CSS e JS como mixed content: a página sobe sem estilo e sem
        // JS. Desde a B-06 não confiamos em `*`: a lista de proxies fica em
        // `config/trustedproxy.php` (loopback + faixas privadas, sobrescreva com
        // `TRUSTED_PROXIES`), e o header de um IP externo é ignorado.

        // Limite por IP no grupo `api` (M-01), com o limiter `api` registrado no
        // AppServiceProvider. `/healthz` segue fora do grupo e sem throttle.
        $middleware->throttleApi('api');

        // Contagem diária por rota e status (#178). Roda no `terminate`, depois
        // da resposta; `/up` e `/healthz` ficam de fora (`RegistroDeEventos`).
        $middleware->append(RegistrarEvento::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
