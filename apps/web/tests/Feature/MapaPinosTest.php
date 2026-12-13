<?php

use App\Models\Comarca;
use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Pinos dos fóruns no mapa (item 1 da #97).
 *
 * A regra é do dado: só fórum ativo com coordenada em `locais_geo` vira pino, e
 * a precisão decide o desenho — `endereco` cheio, `municipio`/`cep` vazado com
 * `aprox`. O que é do navegador (zoom 10,25, alvo de 44 px, dica) é medido em
 * `tests/medicoes/pinos.mjs`; aqui se prova o que o servidor manda.
 *
 * @return array{comarca: Comarca, exato: Local, aproximado: Local, semCoordenada: Local, arquivado: Local, sede: Local}
 */
function pinos_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Vitória',
        'codigo_ibge' => '3205309',
        'ordem_num' => 1,
    ]);

    $exato = Local::factory()->create([
        'nome' => 'Fórum Cível', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id, 'ordem_num' => 1,
    ]);

    $aproximado = Local::factory()->create([
        'nome' => 'Fórum Criminal', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id, 'ordem_num' => 2,
    ]);

    // Sem coordenada, arquivado e a Sede: fora do mapa por três motivos
    // diferentes, e cada um tem de ficar de fora sozinho.
    $semCoordenada = Local::factory()->create([
        'nome' => 'Juizado Especial', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id, 'ordem_num' => 3,
    ]);

    $arquivado = Local::factory()->create([
        'nome' => 'Fórum antigo', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id,
        'ordem_num' => 4, 'arquivado_em' => now(),
    ]);

    $sede = Local::factory()->sede()->create(['ordem_num' => 5]);

    $coordenadas = [
        [$exato, -20.315564, -40.290724, 'endereco'],
        [$aproximado, -20.277345, -40.300166, 'municipio'],
        [$arquivado, -20.300000, -40.300000, 'endereco'],
        [$sede, -20.320000, -40.310000, 'endereco'],
    ];

    foreach ($coordenadas as [$local, $lat, $lon, $precisao]) {
        DB::table('locais_geo')->insert([
            'local_id' => $local->id,
            'lat' => $lat,
            'lon' => $lon,
            'precisao' => $precisao,
            'fonte' => 'nominatim/search',
            'obtido_em' => '2026-12-11',
        ]);
    }

    return compact('comarca', 'exato', 'aproximado', 'semCoordenada', 'arquivado', 'sede');
}

/** @return array<string, mixed> o payload que o mapa lê em `#malha-dados` */
function dados_do_mapa(string $html): array
{
    preg_match('/<script type="application\/json" id="malha-dados">(.*?)<\/script>/s', $html, $achados);

    expect($achados)->not->toBeEmpty();
    expect($achados[1] ?? '')->not->toBe('');

    $dados = json_decode((string) $achados[1], true);

    expect($dados)->toBeArray();

    return $dados;
}

it('manda só fórum ativo com coordenada, com a precisão no desenho', function () {
    $f = pinos_fixture();

    $dados = dados_do_mapa($this->get('/')->assertOk()->getContent());

    expect($dados['pinos'])->toHaveCount(2);
    expect(array_column($dados['pinos'], 'chave'))->toBe([$f['exato']->chave, $f['aproximado']->chave]);

    $exato = $dados['pinos'][0];
    expect($exato['nome'])->toBe('Fórum Cível')
        ->and($exato['comarca'])->toBe($f['comarca']->chave)
        ->and($exato['comarca_nome'])->toBe('Vitória')
        ->and($exato['lat'])->toBe(-20.315564)
        ->and($exato['lon'])->toBe(-40.290724)
        ->and($exato['aprox'])->toBeFalse();

    // Precisão de município: o losango vazado e a dica "posição aproximada".
    expect($dados['pinos'][1]['aprox'])->toBeTrue();
});

it('não inventa pino para o que não tem coordenada, está arquivado ou é a Sede', function () {
    $f = pinos_fixture();

    $chaves = array_column(dados_do_mapa($this->get('/')->assertOk()->getContent())['pinos'], 'chave');

    expect($chaves)->not->toContain($f['semCoordenada']->chave)
        ->and($chaves)->not->toContain($f['arquivado']->chave)
        ->and($chaves)->not->toContain($f['sede']->chave);
});

it('leva a mesma lista de pinos e a rota do fórum para as telas com mapa', function () {
    $f = pinos_fixture();

    $dados = dados_do_mapa($this->get('/comarca/'.$f['comarca']->chave)->assertOk()->getContent());

    expect($dados['pinos'])->toHaveCount(2)
        ->and($dados['rotaLocal'])->toBe(url('/local'))
        ->and($dados['foco'])->toBe('3205309');
});
