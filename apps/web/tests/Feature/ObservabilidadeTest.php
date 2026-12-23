<?php

use App\Observabilidade\ResumoDiario;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Observabilidade barata (#178, backlog item 11): contagem diária em `eventos`
 * por rota e status, resumo diário no log, comando `eventos:resumo` e o canal
 * `json` de produção. A contagem roda no `terminate`, depois da resposta.
 */

function evento(string $dia, string $rota, int $status, int $contagem, string $metodo = 'GET'): void
{
    DB::table('eventos')->insert([
        'dia' => $dia,
        'metodo' => $metodo,
        'rota' => $rota,
        'status' => $status,
        'contagem' => $contagem,
    ]);
}

it('conta a requisição pelo padrão de rota, nunca pelo caminho concreto', function () {
    Route::get('/rota-de-teste/{chave}', fn (string $chave) => "ok {$chave}");

    $this->get('/rota-de-teste/FOR0001')->assertOk();

    $this->assertDatabaseHas('eventos', [
        'dia' => now()->toDateString(),
        'metodo' => 'GET',
        'rota' => 'rota-de-teste/{chave}',
        'status' => 200,
        'contagem' => 1,
    ]);

    expect(DB::table('eventos')->where('rota', 'like', '%FOR0001%')->exists())->toBeFalse();
});

it('soma no mesmo registro a cada requisição do dia', function () {
    $this->get('/favoritos')->assertOk();
    $this->get('/favoritos')->assertOk();

    expect(DB::table('eventos')->where('rota', 'favoritos')->count())->toBe(1)
        ->and((int) DB::table('eventos')->where('rota', 'favoritos')->value('contagem'))->toBe(2);
});

it('conta o 404 como erro sem rota', function () {
    $this->get('/nao-existe')->assertNotFound();

    $this->assertDatabaseHas('eventos', [
        'dia' => now()->toDateString(),
        'rota' => '(sem rota)',
        'status' => 404,
        'contagem' => 1,
    ]);
});

it('agrega o dia por status e rota, separando erro de erro de servidor', function () {
    evento('2026-12-22', 'favoritos', 200, 10);
    evento('2026-12-22', 'busca', 200, 4);
    evento('2026-12-22', '(sem rota)', 404, 3);
    evento('2026-12-22', 'api/v1/locais', 503, 2);
    evento('2026-12-22', 'uteis', 200, 1);
    evento('2026-12-22', 'local/{chave}', 500, 1, 'POST');
    evento('2026-12-21', 'favoritos', 500, 99);

    $resumo = app(ResumoDiario::class)->doDia('2026-12-22');

    expect($resumo['dia'])->toBe('2026-12-22')
        ->and($resumo['total'])->toBe(21)
        ->and($resumo['erros'])->toBe(6)
        ->and($resumo['erros_servidor'])->toBe(3)
        ->and($resumo['por_status'])->toBe(['200' => 15, '404' => 3, '500' => 1, '503' => 2])
        ->and($resumo['rotas'])->toBe([
            ['rota' => 'favoritos', 'total' => 10, 'erros' => 0],
            ['rota' => 'busca', 'total' => 4, 'erros' => 0],
            ['rota' => '(sem rota)', 'total' => 3, 'erros' => 3],
            ['rota' => 'api/v1/locais', 'total' => 2, 'erros' => 2],
            ['rota' => 'local/{chave}', 'total' => 1, 'erros' => 1],
        ]);
});

it('imprime o resumo do dia anterior na primeira requisição de outro dia', function () {
    $this->travelTo('2026-12-22 23:50:00');
    evento('2026-12-22', 'favoritos', 200, 2);

    $this->get('/favoritos')->assertOk();

    expect(Cache::get(ResumoDiario::CHAVE_CACHE))->toBe('2026-12-22');

    $this->travelTo('2026-12-23 08:00:00');
    Log::spy();

    $this->get('/favoritos')->assertOk();

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $mensagem, array $contexto) => $mensagem === 'resumo diario'
            && $contexto['dia'] === '2026-12-22'
            && $contexto['total'] === 3
            && $contexto['erros'] === 0);

    expect(Cache::get(ResumoDiario::CHAVE_CACHE))->toBe('2026-12-23');

    // segunda requisição do mesmo dia não repete o resumo
    $this->get('/favoritos')->assertOk();

    Log::shouldHaveReceived('info')->once();
});

it('imprime resumo e console pelo comando eventos:resumo', function () {
    evento('2026-12-22', 'favoritos', 200, 10);
    evento('2026-12-22', '(sem rota)', 404, 2);
    evento('2026-12-22', 'api/v1/locais', 500, 1);

    Log::spy();

    $this->artisan('eventos:resumo', ['--dia' => '2026-12-22'])
        ->expectsOutputToContain('2026-12-22: 13 requisições · 3 erros (1 de servidor) · rotas: favoritos 10, (sem rota) 2, api/v1/locais 1')
        ->assertExitCode(0);

    Log::shouldHaveReceived('info')
        ->once()
        ->withArgs(fn (string $mensagem, array $contexto) => $mensagem === 'resumo diario'
            && $contexto['total'] === 13
            && $contexto['erros'] === 3);
});

it('recusa dia fora do formato AAAA-MM-DD', function () {
    $this->artisan('eventos:resumo', ['--dia' => '22/12/2026'])
        ->expectsOutputToContain('dia inválido')
        ->assertExitCode(1);
});

it('diz quando o dia não tem requisição registrada', function () {
    $this->artisan('eventos:resumo', ['--dia' => '2026-12-22'])
        ->expectsOutputToContain('nenhuma requisição registrada')
        ->assertExitCode(0);
});

it('grava o canal json como uma linha JSON por evento', function () {
    $arquivo = tempnam(sys_get_temp_dir(), 'log-json-');

    config()->set('logging.channels.json.handler_with.stream', $arquivo);
    app('log')->forgetChannel('json');

    Log::channel('json')->info('resumo diario', ['dia' => '2026-12-22', 'total' => 13]);

    $linhas = file($arquivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    expect($linhas)->toHaveCount(1);

    $registro = json_decode($linhas[0], true);

    expect($registro)->toMatchArray([
        'message' => 'resumo diario',
        'level_name' => 'INFO',
        'context' => ['dia' => '2026-12-22', 'total' => 13],
    ]);

    @unlink($arquivo);
});
