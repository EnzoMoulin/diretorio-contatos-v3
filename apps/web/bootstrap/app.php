<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // O Render termina o TLS no proxy e repassa HTTP para o container. Sem
        // confiar no X-Forwarded-Proto, o Laravel monta toda URL gerada em
        // `http://` — assets do @vite, links e formulários — e o navegador
        // bloqueia CSS e JS como mixed content: a página sobe sem estilo e sem
        // JS. `at: '*'` vale aqui porque o container só recebe tráfego do proxy
        // do Render (a origem não é exposta).
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
