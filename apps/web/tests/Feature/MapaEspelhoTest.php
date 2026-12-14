<?php

use App\Models\Comarca;
use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Espelho painel ↔ mapa (#104).
 *
 * O contrato é o atributo: a linha da comarca na capa carrega `data-ibge`, o
 * mesmo código da malha, e é por ele que o JS acende o polígono no hover (e o
 * contrário). A Sede é local e não tem polígono, então a linha dela — que
 * continua na lista — não pode carregar `data-ibge`: um IBGE vazio acenderia
 * nada e prometeria um desenho que não existe. O resto (classe `espelho`,
 * hover, foco, dica) é medido em `tests/medicoes/espelho.mjs`.
 */
function espelho_fixture(): array
{
    $vitoria = Comarca::factory()->create([
        'nome' => 'Vitória', 'codigo_ibge' => '3205309', 'ordem_num' => 1,
    ]);
    Local::factory()->create([
        'nome' => 'Fórum Cível', 'tipo' => 'FORUM', 'comarca_id' => $vitoria->id, 'ordem_num' => 1,
    ]);

    $serra = Comarca::factory()->create([
        'nome' => 'Serra', 'codigo_ibge' => '3205002', 'ordem_num' => 2,
    ]);
    Local::factory()->create([
        'nome' => 'Fórum de Serra', 'tipo' => 'FORUM', 'comarca_id' => $serra->id, 'ordem_num' => 1,
    ]);

    $sede = Local::factory()->sede()->create(['ordem_num' => 0]);

    return compact('vitoria', 'serra', 'sede');
}

/** @return array<string, string> `data-ibge` por `data-comarca` das linhas da capa */
function linhas_do_painel(string $html): array
{
    preg_match_all(
        '/<a class="linha-comarca"[^>]*>/s',
        $html,
        $ancoras,
    );

    $linhas = [];

    foreach ($ancoras[0] as $ancora) {
        preg_match('/data-comarca="([^"]*)"/', $ancora, $chave);
        preg_match('/data-ibge="([^"]*)"/', $ancora, $ibge);

        $linhas[$chave[1] ?? ''] = $ibge[1] ?? '';
    }

    return $linhas;
}

it('põe o IBGE da comarca na linha do painel', function () {
    $f = espelho_fixture();

    $linhas = linhas_do_painel($this->get('/')->assertOk()->getContent());

    expect($linhas[$f['vitoria']->chave] ?? null)->toBe('3205309')
        ->and($linhas[$f['serra']->chave] ?? null)->toBe('3205002');
});

it('deixa a Sede fora da lista de comarcas do painel (14/12)', function () {
    $f = espelho_fixture();

    $linhas = linhas_do_painel($this->get('/')->assertOk()->getContent());

    // Sem IBGE e sem comarca, a linha da Sede não pertence a uma lista que se
    // apresenta como comarcas. Quem a alcança é a sidebar e o brasão do mapa.
    expect($linhas)->not->toHaveKey($f['sede']->chave)
        ->and($linhas[$f['vitoria']->chave] ?? null)->toBe('3205309');
});
