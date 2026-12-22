<?php

/**
 * URLs em https atrás do proxy (22/12/2026).
 *
 * O Render termina o TLS no proxy e repassa HTTP para o container. O Laravel
 * só enxerga `X-Forwarded-Proto: https` se confiar no proxy; sem isso, toda URL
 * gerada sai em `http://` — assets do @vite, links e formulários — e o
 * navegador bloqueia CSS e JS como mixed content: a página sobe sem estilo e
 * sem JS (foi o que o primeiro deploy do v3 mostrou).
 */

use App\Providers\AppServiceProvider;

it('gera URLs em https quando o proxy repassa X-Forwarded-Proto', function () {
    $html = $this->withHeaders([
        'Host' => 'ramal.exemplo',
        'X-Forwarded-Proto' => 'https',
    ])->get('http://ramal.exemplo/')->assertOk()->getContent();

    expect($html)
        ->toContain('action="https://ramal.exemplo/busca"')
        ->not->toContain('http://ramal.exemplo');
});

it('força https em produção mesmo sem o cabeçalho do proxy', function () {
    $this->app['env'] = 'production';

    (new AppServiceProvider($this->app))->boot();

    expect(route('busca'))->toStartWith('https://');
});
