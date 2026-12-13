<?php

use App\Models\Comarca;
use App\Models\Local;
use App\Models\No;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * A Sede no mapa (#104).
 *
 * A Sede é local (`MUN0000`), sem polígono: o que o servidor pode mandar é o
 * ponto dela em `focoPonto`, e o JS enquadra nesse ponto em vez do estado
 * inteiro. Sem coordenada em `locais_geo`, `focoPonto` é nulo e a busca cai na
 * faixa "sem posição no mapa" — o fallback. O que é do navegador (zoom 11,25,
 * brasão, dica) fica em `tests/medicoes/sede.mjs`.
 *
 * @return array{comarca: Comarca, sede: Local}
 */
function sede_fixture(bool $comCoordenada = true): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Vitória',
        'codigo_ibge' => '3205309',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum Cível', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id, 'ordem_num' => 1,
    ]);
    No::factory()->create(['local_id' => $forum->id, 'nome' => 'Cartório de Notas', 'ordem_num' => 1]);

    $sede = Local::factory()->sede()->create(['ordem_num' => 0]);
    No::factory()->create(['local_id' => $sede->id, 'nome' => 'Cartório da Presidência', 'ordem_num' => 1]);

    if ($comCoordenada) {
        DB::table('locais_geo')->insert([
            'local_id' => $sede->id,
            'lat' => -20.320247,
            'lon' => -40.337021,
            'precisao' => 'endereco',
            'fonte' => 'nominatim/search',
            'obtido_em' => '2026-12-13',
        ]);
    }

    return compact('comarca', 'sede');
}

/** @return array<string, mixed> */
function sede_do_mapa(string $html): array
{
    preg_match('/<script type="application\/json" id="malha-dados">(.*?)<\/script>/s', $html, $achado);

    expect($achado)->toHaveCount(2, 'a página precisa do #malha-dados');

    return json_decode($achado[1], true, 512, JSON_THROW_ON_ERROR);
}

it('manda a página da comarca da Sede para o local dela', function () {
    // A Sede é local: desde 13/12 a rota da comarca responde 302 para a página
    // do local, e é lá que o mapa enquadra o ponto. O teste garante que o link
    // antigo (`/comarca/MUN0000`) chega na tela certa em vez de montar uma
    // segunda página para o mesmo nome.
    $f = sede_fixture();

    $this->get('/comarca/'.$f['sede']->chave)
        ->assertRedirect(route('local', $f['sede']->chave));
});

it('volta ao estado inteiro quando a Sede não tem coordenada', function () {
    $f = sede_fixture(comCoordenada: false);

    $dados = sede_do_mapa($this->get('/local/'.$f['sede']->chave)->assertOk()->getContent());

    expect($dados['foco'])->toBeNull()
        ->and($dados['focoPonto'])->toBeNull()
        ->and(array_column($dados['pinos'], 'tipo'))->not->toContain('SEDE');
});

it('enquadra a Sede também na página do local', function () {
    $f = sede_fixture();

    $dados = sede_do_mapa($this->get('/local/'.$f['sede']->chave)->assertOk()->getContent());

    expect($dados['focoPonto'])->toBe([
        'lat' => -20.320247,
        'lon' => -40.337021,
        'precisao' => 'endereco',
    ]);
});

it('enquadra a Sede na busca e dispensa a faixa quando há coordenada', function () {
    sede_fixture();

    $html = $this->get('/busca?q=presidencia')->assertOk()->getContent();
    $dados = sede_do_mapa($html);

    expect($dados['destaqueSede'])->toBeTrue()
        ->and($dados['focoPonto'])->toBe([
            'lat' => -20.320247,
            'lon' => -40.337021,
            'precisao' => 'endereco',
        ])
        ->and($html)->not->toContain('aviso-sede');
});

it('mantém a faixa quando a Sede não tem coordenada', function () {
    sede_fixture(comCoordenada: false);

    $html = $this->get('/busca?q=presidencia')->assertOk()->getContent();

    expect(sede_do_mapa($html)['focoPonto'])->toBeNull()
        ->and($html)->toContain('aviso-sede');
});

it('não enquadra a Sede quando alguma comarca acendeu', function () {
    sede_fixture();

    $dados = sede_do_mapa($this->get('/busca?q=cartorio')->assertOk()->getContent());

    expect($dados['destaques'])->not->toBe([])
        ->and($dados['focoPonto'])->toBeNull();
});

it('não enquadra ponto nenhum na capa', function () {
    sede_fixture();

    $dados = sede_do_mapa($this->get('/')->assertOk()->getContent());

    expect($dados['focoPonto'])->toBeNull();
});
