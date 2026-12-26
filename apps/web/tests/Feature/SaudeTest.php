<?php

use App\Observabilidade\BancoVivo;
use Illuminate\Support\Facades\DB;

/**
 * `GET /healthz` (#178): banco vivo, commit no ar, sem sessão e fora da
 * contagem do `eventos`. O `/up` continua sendo só o processo vivo — é o
 * healthCheckPath do Render.
 */

it('responde 200 com o banco vivo e o commit do deploy', function () {
    config(['app.commit' => '9f8e7d6c5b4a39281706f5e4d3c2b1a098765432']);

    $resposta = $this->getJson('/healthz');

    $resposta->assertOk()
        ->assertJson([
            'ok' => true,
            'commit' => '9f8e7d6',
            'banco' => ['ok' => true],
        ])
        ->assertJsonStructure(['ok', 'commit', 'banco' => ['ok', 'latencia_ms'], 'hora']);

    expect($resposta->headers->get('Cache-Control'))->toContain('no-store')
        // JSON não preserva a fração zero: uma resposta de 1,0 ms chega como
        // `1` e não pode reprovar por causa do arredondamento.
        ->and($resposta->json('banco.latencia_ms'))->toBeNumeric()->toBeGreaterThanOrEqual(0)
        ->and($resposta->headers->getCookies())->toBe([]);
});

it('devolve commit nulo quando não há variável de deploy', function () {
    config(['app.commit' => null]);

    $this->getJson('/healthz')
        ->assertOk()
        ->assertJsonPath('commit', null);
});

it('responde 503 quando o banco não responde', function () {
    $this->app->instance(BancoVivo::class, new class () extends BancoVivo {
        public function medir(): array
        {
            return ['ok' => false, 'latencia_ms' => null];
        }
    });

    $this->getJson('/healthz')
        ->assertStatus(503)
        ->assertJson([
            'ok' => false,
            'banco' => ['ok' => false, 'latencia_ms' => null],
        ]);
});

it('não conta /healthz nem /up no eventos', function () {
    $this->getJson('/healthz')->assertOk();
    $this->get('/up')->assertOk();

    expect(DB::table('eventos')->count())->toBe(0);
});
