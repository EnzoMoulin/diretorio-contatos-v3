<?php

use App\Models\Comarca;

/**
 * Malha municipal do IBGE (fatia 2, passo 1 da #75).
 *
 * O GeoJSON é dado versionado, não fixture: o teste confere o que a coleta
 * promete (78 municípios da UF 32, códigos únicos) e que a capa entrega ao
 * navegador a lista de comarcas do mapa — chave, nome, IBGE e contagem —, que
 * é o que o JS usa para desenhar o disco e contar os "sem comarca". A contagem
 * no navegador é medida por `tests/medicoes/malha.mjs`, porque o cálculo mora
 * no JS, não no PHP.
 *
 * @see resources/malha/README.md
 */
it('versiona a malha municipal inteira da UF 32', function () {
    $arquivo = resource_path('malha/uf32-municipios.geojson');

    expect(is_file($arquivo))->toBeTrue();

    $geo = json_decode(file_get_contents($arquivo), true, 512, JSON_THROW_ON_ERROR);

    /** @var list<string> $codigos */
    $codigos = array_map(static fn (array $feature): string => $feature['properties']['codarea'], $geo['features']);

    expect($geo['type'])->toBe('FeatureCollection')
        ->and($codigos)->toHaveCount(78)
        ->and(array_unique($codigos))->toHaveCount(78)
        ->and(array_filter($codigos, static fn (string $codigo): bool => preg_match('/^32\d{5}$/', $codigo) !== 1))->toBe([]);
});

it('entrega a lista de comarcas do mapa — chave, IBGE e contagem — para o disco e a hachura', function () {
    Comarca::factory()->create(['codigo_ibge' => '3205309', 'ordem_num' => 2]);
    Comarca::factory()->create(['codigo_ibge' => '3201308', 'ordem_num' => 3]);
    // Comarca sem código (a base sintética de um clone sem o seed do v2) e
    // comarca arquivada ficam de fora: não são polígono do mapa.
    Comarca::factory()->create(['codigo_ibge' => '', 'ordem_num' => 4]);
    Comarca::factory()->create(['codigo_ibge' => '3200102', 'ordem_num' => 5, 'arquivado_em' => now()]);

    $html = $this->get('/')->assertOk()->assertSee('id="malha-dados"', false)->getContent();

    preg_match('/<script type="application\/json" id="malha-dados">(.*?)<\/script>/s', $html, $achado);
    $dados = json_decode($achado[1] ?? '', true, 512, JSON_THROW_ON_ERROR);

    // A ordem é a da lista (ordem_num); a arquivada e a sem código não entram.
    expect(array_column($dados['comarcas'], 'ibge'))->toBe(['3205309', '3201308'])
        ->and($dados['comarcas'][0])->toHaveKeys(['chave', 'nome', 'ibge', 'contatos'])
        ->and($dados['comarcas'][0]['contatos'])->toBe(0)
        ->and($dados['foco'])->toBeNull()
        ->and($dados['destaque'])->toBeNull()
        ->and($dados['municipios'])->toHaveCount(78)
        ->and($dados['municipios']['3200102'])->toBe('Afonso Cláudio')
        ->and($dados['rotaComarca'])->toEndWith('/comarca')
        ->and($dados['rotaMunicipio'])->toEndWith('/municipio');
});
