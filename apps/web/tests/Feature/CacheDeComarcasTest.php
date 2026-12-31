<?php

use App\Actions\ListarComarcas;
use App\Models\Comarca;
use Illuminate\Support\Facades\DB;

/**
 * Cache do menu de comarcas (B-03): a segunda chamada não consulta o banco e
 * qualquer escrita nos modelos que alimentam o menu derruba a chave.
 */

it('responde do cache na segunda chamada', function () {
    Comarca::factory()->create(['nome' => 'Serra', 'ordem_num' => 1]);

    $primeira = app(ListarComarcas::class)->executar();

    $consultas = 0;
    DB::listen(function () use (&$consultas): void {
        $consultas++;
    });

    $segunda = app(ListarComarcas::class)->executar();

    expect($segunda)->toBe($primeira)
        ->and($consultas)->toBe(0);
});

it('limpa o cache quando uma comarca é alterada', function () {
    $comarca = Comarca::factory()->create(['nome' => 'Serra', 'ordem_num' => 1]);

    $antes = app(ListarComarcas::class)->executar();
    expect($antes['totais']['comarcas'])->toBe(1);

    $comarca->update(['nome' => 'Serra Nova']);

    $consultas = 0;
    DB::listen(function () use (&$consultas): void {
        $consultas++;
    });

    $depois = app(ListarComarcas::class)->executar();

    $nomes = collect($depois['grupos'])
        ->flatMap(fn (array $grupo): array => $grupo['comarcas'])
        ->pluck('nome')
        ->all();

    expect($consultas)->toBeGreaterThan(0)
        ->and($nomes)->toContain('Serra Nova');
});
