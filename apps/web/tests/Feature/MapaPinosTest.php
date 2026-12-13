<?php

use App\Models\Comarca;
use App\Models\Local;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Pinos dos locais no mapa (item 1 da #97; Sede na #104).
 *
 * A regra é do dado: local ativo com coordenada em `locais_geo` vira pino, e a
 * precisão decide o desenho — `endereco` cheio, `municipio`/`cep` vazado com
 * `aprox`. O `tipo` viaja no pino porque a Sede ganha marcador próprio; o que é
 * do navegador (zoom 10,25, alvo de 44 px, dica, brasão) é medido em
 * `tests/medicoes/pinos.mjs` e `tests/medicoes/sede.mjs`; aqui se prova o que o
 * servidor manda.
 *
 * @return array{comarca: Comarca, exato: Local, aproximado: Local, semCoordenada: Local, arquivado: Local, sede: Local}
 */
function pinos_fixture(bool $sedeComCoordenada = true): array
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

    // Sem coordenada, arquivado e a Sede sem coordenada: fora do mapa por três
    // motivos diferentes, e cada um tem de ficar de fora sozinho.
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
    ];

    if ($sedeComCoordenada) {
        $coordenadas[] = [$sede, -20.320000, -40.310000, 'endereco'];
    }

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

it('manda fórum ativo com coordenada e a Sede com o tipo dela, com a precisão no desenho', function () {
    $f = pinos_fixture();

    $dados = dados_do_mapa($this->get('/')->assertOk()->getContent());

    expect($dados['pinos'])->toHaveCount(3);
    expect(array_column($dados['pinos'], 'chave'))
        ->toBe([$f['exato']->chave, $f['aproximado']->chave, $f['sede']->chave]);
    expect(array_column($dados['pinos'], 'tipo'))->toBe(['FORUM', 'FORUM', 'SEDE']);

    $exato = $dados['pinos'][0];
    expect($exato['nome'])->toBe('Fórum Cível')
        ->and($exato['comarca'])->toBe($f['comarca']->chave)
        ->and($exato['comarca_nome'])->toBe('Vitória')
        ->and($exato['lat'])->toBe(-20.315564)
        ->and($exato['lon'])->toBe(-40.290724)
        ->and($exato['aprox'])->toBeFalse();

    // Precisão de município: o losango vazado e a dica "posição aproximada".
    expect($dados['pinos'][1]['aprox'])->toBeTrue();

    // A Sede não tem comarca: o pino existe pelo `tipo`, e é ele que decide o
    // desenho no JS — não a ausência de comarca.
    $sede = $dados['pinos'][2];
    expect($sede['comarca'])->toBeNull()
        ->and($sede['comarca_nome'])->toBe('')
        ->and($sede['lat'])->toBe(-20.32)
        ->and($sede['lon'])->toBe(-40.31);
});

it('não inventa pino para o que não tem coordenada, está arquivado ou é a Sede sem coordenada', function () {
    $f = pinos_fixture(sedeComCoordenada: false);

    $chaves = array_column(dados_do_mapa($this->get('/')->assertOk()->getContent())['pinos'], 'chave');

    expect($chaves)->not->toContain($f['semCoordenada']->chave)
        ->and($chaves)->not->toContain($f['arquivado']->chave)
        ->and($chaves)->not->toContain($f['sede']->chave);
});

it('leva a mesma lista de pinos e a rota do local para as telas com mapa', function () {
    $f = pinos_fixture();

    $dados = dados_do_mapa($this->get('/comarca/'.$f['comarca']->chave)->assertOk()->getContent());

    expect($dados['pinos'])->toHaveCount(3)
        ->and($dados['rotaLocal'])->toBe(url('/local'))
        ->and($dados['foco'])->toBe('3205309');
});
