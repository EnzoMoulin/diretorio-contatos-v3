<?php

use App\Actions\ObterComarca;
use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Historico;
use App\Models\Local;
use App\Models\No;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

it('carrega o painel da comarca em lote, sem uma consulta por fórum', function () {
    $comarca = Comarca::factory()->create(['chave' => 'MUN0001', 'nome' => 'Serra']);

    foreach ([1, 2, 3] as $indice) {
        $forum = Local::factory()->create([
            'chave' => sprintf('FOR%04d', $indice),
            'nome' => "Fórum {$indice}",
            'tipo' => 'FORUM',
            'comarca_id' => $comarca->id,
            'ordem_num' => $indice,
            'ordem_idx' => 0,
        ]);
        $unidade = No::factory()->create([
            'chave' => sprintf('UNI%04d', $indice),
            'local_id' => $forum->id,
            'pai_id' => null,
            'nome' => "Unidade {$indice}",
        ]);
        Contato::factory()->create([
            'local_id' => $forum->id,
            'no_id' => null,
            'valor' => '(27) 3333-000'.$indice,
        ]);
        Contato::factory()->create([
            'local_id' => $forum->id,
            'no_id' => $unidade->id,
            'valor' => '(27) 3333-100'.$indice,
        ]);
    }

    $consultas = 0;
    DB::listen(static function () use (&$consultas): void {
        $consultas++;
    });

    $painel = app(ObterComarca::class)->executar('MUN0001');

    expect($painel)->not->toBeNull();
    expect($painel['foruns'])->toHaveCount(3);
    expect($consultas)->toBeLessThanOrEqual(10);
});

it('resolve autores do histórico com uma leitura de usuários por requisição', function () {
    $usuarios = Usuario::factory()->count(5)->create();
    $registros = [];

    for ($i = 0; $i < 25; $i++) {
        $registros[] = Historico::query()->create([
            'acao' => 'atualizar',
            'entidade' => 'contato',
            'entidade_chave' => 'CT'.$i,
            'antes' => ['nome' => 'Antes'],
            'depois' => ['nome' => 'Depois'],
            'autor' => Historico::autorDe($usuarios[$i % 5]),
            'request_id' => 'req-'.$i,
        ]);
    }

    $consultas = 0;
    DB::listen(static function () use (&$consultas): void {
        $consultas++;
    });

    foreach ($registros as $indice => $registro) {
        expect(Historico::autorLegivel($registro->autor))
            ->toContain($usuarios[$indice % 5]->nome.' (');
    }

    expect($consultas)->toBe(1);
});
