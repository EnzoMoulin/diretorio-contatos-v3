<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Oráculo — os números que este endpoint afirma, e de onde saem.
 *
 * Medido no seed do v2 (`../diretorio-contatos-v2/seed_mascarado.json`,
 * 10/12/2026): **69 comarcas**, **73 locais** (72 fóruns + 1 Sede), **856 nós**
 * (244 de primeiro nível) e **1.807 contatos**. A Sede (`MUN0000`) tem 179 nós
 * (21 de primeiro nível) e 286 contatos, 5 deles no próprio local. Três
 * comarcas têm dois fóruns — Vitória, Vila Velha e Viana —, e 69 + 3 = 72.
 *
 * O que **não** se compara com o v2: `n_unidades` do fixture vale `nos` + 1,
 * porque o v2 contava uma unidade virtual ("Atendimento geral") para o bloco de
 * contatos que o catálogo do PJES imprime sem título, sob o cabeçalho do
 * fórum; a v3 os deixa com `no_id` nulo. Fora essa translação, os totais batem
 * nos oito fóruns amostrados em `docs/paridade/esperado.json`.
 *
 * Os testes abaixo usam uma base sintética de 4 locais — o que eles provam é a
 * regra (ordem, contagem, filtro), não os totais do seed; os totais do seed
 * são medidos pelo comparador de contrato, contra o banco carregado.
 *
 * @return array{vitoria: Comarca, serra: Comarca, civel: Local, criminal: Local, serra_forum: Local, sede: Local, protocolo: No}
 */
function locais_fixture(): array
{
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'ordem_num' => 2]);
    $serra = Comarca::factory()->create(['nome' => 'Serra', 'ordem_num' => 3]);

    $civel = Local::factory()->create([
        'nome' => 'Fórum Cível',
        'comarca_id' => $vitoria->id,
        'ordem_num' => 1,
    ]);

    $criminal = Local::factory()->create([
        'nome' => 'Fórum Criminal',
        'comarca_id' => $vitoria->id,
        'ordem_num' => 2,
    ]);

    $serraForum = Local::factory()->create([
        'nome' => 'Fórum de Serra',
        'comarca_id' => $serra->id,
        'ordem_num' => 1,
    ]);

    $sede = Local::factory()->sede()->create(['ordem_num' => 1]);

    // Dois nós de primeiro nível (um arquivado, que não conta) e um filho
    // (que também não conta: `nos` é o primeiro nível, não a árvore).
    $protocolo = No::factory()->create([
        'local_id' => $civel->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Protocolo',
        'ordem_num' => 1,
    ]);

    No::factory()->create([
        'local_id' => $civel->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Distribuição',
        'ordem_num' => 2,
        'arquivado_em' => now(),
    ]);

    No::factory()->create([
        'local_id' => $civel->id,
        'pai_id' => $protocolo->id,
        'tipo' => 'SETOR',
        'nome' => 'Cartório',
        'ordem_num' => 1,
    ]);

    // Um contato no local e um no nó: `contatos` soma os dois.
    Contato::factory()->create(['local_id' => $civel->id, 'no_id' => null, 'ordem_idx' => 0]);
    Contato::factory()->create(['local_id' => $civel->id, 'no_id' => $protocolo->id, 'ordem_idx' => 1]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null, 'ordem_idx' => 0]);

    return [
        'vitoria' => $vitoria,
        'serra' => $serra,
        'civel' => $civel,
        'criminal' => $criminal,
        'serra_forum' => $serraForum,
        'sede' => $sede,
        'protocolo' => $protocolo,
    ];
}

it('lista os locais na ordem do catálogo, com a Sede primeiro', function () {
    $f = locais_fixture();

    $resposta = $this->getJson('/api/v1/locais')->assertOk()->json();

    expect($resposta)->toHaveKeys(['filtros', 'total', 'locais'])
        ->and($resposta['total'])->toBe(4)
        ->and($resposta['filtros'])->toBe(['comarca' => null, 'tipo' => null])
        ->and(array_column($resposta['locais'], 'chave'))->toBe([
            'MUN0000',
            $f['civel']->chave,
            $f['criminal']->chave,
            $f['serra_forum']->chave,
        ])
        // A Sede não é comarca: `comarca` nulo, e ela vem antes de todas.
        ->and($resposta['locais'][0]['comarca'])->toBeNull()
        ->and($resposta['locais'][0]['tipo'])->toBe('SEDE')
        ->and($resposta['locais'][1]['comarca'])
        ->toBe(['chave' => $f['vitoria']->chave, 'nome' => 'Vitória']);
});

it('conta em `nos` só o primeiro nível ativo e soma os contatos do local e dos nós', function () {
    $f = locais_fixture();

    $resposta = $this->getJson('/api/v1/locais')->assertOk()->json();
    $civel = collect($resposta['locais'])->firstWhere('chave', $f['civel']->chave);

    expect($civel['nos'])->toBe(1)      // 2 de primeiro nível, 1 arquivado; o filho não conta
        ->and($civel['contatos'])->toBe(2); // 1 no local + 1 no nó
});

it('filtra por comarca pela chave lógica', function () {
    $f = locais_fixture();

    $resposta = $this->getJson('/api/v1/locais?comarca='.$f['vitoria']->chave)->assertOk()->json();

    expect($resposta['total'])->toBe(2)
        ->and($resposta['filtros']['comarca'])->toBe($f['vitoria']->chave)
        ->and(array_column($resposta['locais'], 'nome'))->toBe(['Fórum Cível', 'Fórum Criminal']);
});

it('filtra por tipo aceitando a forma normalizada', function (string $entrada, int $esperado, string $primeiro) {
    locais_fixture();

    $resposta = $this->getJson('/api/v1/locais?tipo='.urlencode($entrada))->assertOk()->json();

    expect($resposta['total'])->toBe($esperado)
        ->and($resposta['locais'][0]['chave'])->toBe($primeiro);
})->with([
    'sede minúsculo' => ['sede', 1, 'MUN0000'],
    'sede caixa alta' => ['SEDE', 1, 'MUN0000'],
]);

it('recusa comarca e tipo em formato inválido com 422', function (string $url, string $campo) {
    locais_fixture();

    $this->getJson($url)->assertStatus(422)->assertJsonValidationErrors($campo);
})->with([
    'comarca que é fórum' => ['/api/v1/locais?comarca=FOR0001', 'comarca'],
    'tipo fora do CHECK' => ['/api/v1/locais?tipo=ORGAO', 'tipo'],
]);

it('chave inexistente devolve lista vazia, não erro', function () {
    locais_fixture();

    $resposta = $this->getJson('/api/v1/locais?comarca=MUN9999')->assertOk()->json();

    expect($resposta['total'])->toBe(0)
        ->and($resposta['locais'])->toBe([]);
});
