<?php

use App\Models\Comarca;
use App\Support\Municipios;

/**
 * Município por código IBGE — fatia 3, passo 5 da #75.
 *
 * O estado vazio é uma afirmação sobre o dado: só existe para os 78 municípios
 * do ES, e só quando a base ativa não tem comarca para o código. Comarca ativa
 * manda 302 para a página dela; código fora da lista é 404.
 */
it('versiona os nomes dos 78 municípios do ES', function () {
    $nomes = Municipios::todos();

    expect($nomes)->toHaveCount(78)
        ->and($nomes['3200102'])->toBe('Afonso Cláudio')
        ->and($nomes['3205309'])->toBe('Vitória')
        ->and(array_filter(array_keys($nomes), static fn (string $ibge): bool => preg_match('/^32\d{5}$/', $ibge) !== 1))->toBe([]);
});

it('redireciona o município com comarca ativa para a comarca', function () {
    Comarca::factory()->create(['chave' => 'MUN0007', 'codigo_ibge' => '3200102']);

    $this->get('/municipio/3200102')
        ->assertRedirect(route('comarca', 'MUN0007'))
        ->assertStatus(302);
});

it('não redireciona com comarca arquivada — a base ativa não declara atendimento', function () {
    Comarca::factory()->create([
        'chave' => 'MUN0008',
        'codigo_ibge' => '3200102',
        'arquivado_em' => now(),
    ]);

    $this->get('/municipio/3200102')
        ->assertOk()
        ->assertSee('Sem comarca declarada nesta base');
});

it('abre o estado vazio do município sem comarca, com o nome e o destaque no mapa', function () {
    Comarca::factory()->create(['codigo_ibge' => '3205309']);

    $this->get('/municipio/3200102')
        ->assertOk()
        ->assertSee('Afonso Cláudio')
        ->assertSee('IBGE 3200102')
        ->assertSee('Sem comarca declarada nesta base')
        ->assertSee('O Espírito Santo tem 78 municípios')
        ->assertSee('município encontrado')
        ->assertSee('"destaque":"3200102"', false);
});

it('conta só comarca ativa e só código que existe na malha', function () {
    Comarca::factory()->create(['codigo_ibge' => '3205309']);
    Comarca::factory()->create(['codigo_ibge' => '3201308']);
    Comarca::factory()->create(['codigo_ibge' => '3200102', 'arquivado_em' => now()]);
    // IBGE que não é município do ES não pode inflar a contagem de "com comarca".
    Comarca::factory()->create(['codigo_ibge' => '9999999']);

    $this->get('/municipio/3200201')
        ->assertOk()
        ->assertSee('Esta base registra comarca para 2 deles')
        ->assertSee('os outros 76 não têm comarca própria no registro');
});

it('responde 404 para código que não é município do ES', function (string $ibge) {
    $this->get('/municipio/'.$ibge)->assertNotFound();
})->with(['9999999', '123', 'abc', '3200102x']);
