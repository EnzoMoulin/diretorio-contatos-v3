<?php

use App\Models\Comarca;
use App\Models\Local;
use App\Support\Distancia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/**
 * Ideia 01 (#5): CEP → distância.
 *
 * A capa ganhou um campo de CEP. Com CEP que resolve, o painel troca a ordem do
 * catálogo pela ordem de distância em linha reta até o fórum de cada comarca, e
 * o mapa ganha o ponto de partida. Sem CEP, ou com CEP que não resolve, a capa é
 * exatamente a de antes — a feature não pode quebrar a porta de entrada.
 *
 * A BrasilAPI responde com HTTP falso: o teste não depende de rede nem do CEP
 * existir de verdade. As coordenadas são as do centro de cada município, que é
 * o que a API devolve na prática (ver App\Support\Cep).
 *
 * @return array{vitoria: Comarca, cachoeiro: Comarca, linhares: Comarca, semGeo: Comarca}
 */
function cep_fixture(): array
{
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'codigo_ibge' => '3205309', 'ordem_num' => 1]);
    $cachoeiro = Comarca::factory()->create(['nome' => 'Cachoeiro de Itapemirim', 'codigo_ibge' => '3201209', 'ordem_num' => 2]);
    $linhares = Comarca::factory()->create(['nome' => 'Linhares', 'codigo_ibge' => '3203205', 'ordem_num' => 3]);
    $semGeo = Comarca::factory()->create(['nome' => 'São Mateus', 'codigo_ibge' => '3204906', 'ordem_num' => 4]);

    $coordenadas = [
        'vitoria' => [$vitoria, -20.315564, -40.290724],   // centro de Vitória
        'cachoeiro' => [$cachoeiro, -20.848933, -41.112927],
        'linhares' => [$linhares, -19.393611, -40.065000],
    ];

    $foruns = [];

    foreach ($coordenadas as $nome => $quarto) {
        [$comarca, $lat, $lon] = $quarto;

        $forum = Local::factory()->create([
            'nome' => 'Fórum de '.$comarca->nome,
            'tipo' => 'FORUM',
            'comarca_id' => $comarca->id,
            'ordem_num' => 1,
        ]);

        DB::table('locais_geo')->insert([
            'local_id' => $forum->id,
            'lat' => $lat,
            'lon' => $lon,
            'precisao' => 'endereco',
            'fonte' => 'nominatim/search',
            'obtido_em' => '2026-12-11',
        ]);

        $foruns[$nome] = (string) $forum->chave;
    }

    // São Mateus fica sem coordenada de propósito: ela tem de aparecer no fim,
    // com traço, e a nota tem de dizer quantas ficaram sem.
    Local::factory()->create([
        'nome' => 'Fórum de São Mateus',
        'tipo' => 'FORUM',
        'comarca_id' => $semGeo->id,
        'ordem_num' => 1,
    ]);

    return [
        'vitoria' => $vitoria, 'cachoeiro' => $cachoeiro, 'linhares' => $linhares, 'semGeo' => $semGeo,
        'foruns' => $foruns,
    ];
}

/** A BrasilAPI devolve o centro de Vitória para qualquer CEP — é o caso real. */
function fake_brasilapi(): void
{
    Http::fake([
        'brasilapi.com.br/*' => Http::response([
            'cep' => '29060110',
            'state' => 'ES',
            'city' => 'Vitória',
            'location' => ['coordinates' => ['latitude' => -20.315564, 'longitude' => -40.290724]],
        ], 200),
    ]);
}

/** @return list<string> valores de `data-comarca` na ordem em que a lista os põe */
function ordem_da_lista(string $html): array
{
    $inicio = strpos($html, 'lista-perto');
    expect($inicio)->not->toBeFalse();

    preg_match_all('/data-comarca="([^"]+)"/', substr($html, (int) $inicio), $achados);

    return $achados[1];
}

/** As chaves dos fóruns na ordem em que o painel as lista (ideia 20). */
function ordem_dos_foruns(string $html): array
{
    $inicio = strpos($html, 'lista-perto');
    expect($inicio)->not->toBeFalse();

    preg_match_all('/data-local="([^"]+)" data-numero="(\d+)"/', substr($html, (int) $inicio), $achados);

    return $achados[1];
}

beforeEach(function () {
    // O store array vive no processo: sem limpar, o CEP de um teste responde no
    // outro e a contagem de chamadas HTTP mente.
    Cache::flush();
});

it('abre sem CEP com o campo e a ordem do catálogo', function () {
    cep_fixture();

    $this->get('/')
        ->assertOk()
        ->assertSee('Perto de mim')
        ->assertSee('00000-000')
        ->assertDontSee('lista-perto', false)
        ->assertDontSee('Mais perto de');
});

it('lista os fóruns pela distância ao CEP, com os da comarca primeiro', function () {
    $c = cep_fixture();
    fake_brasilapi();

    $resposta = $this->get('/?cep=29060-110')->assertOk();
    $html = $resposta->getContent();

    // Ideia 20 (14/12): a lista é de FÓRUM, não de comarca. O de Vitória está
    // no ponto do CEP (0 km) e é o da comarca do usuário — número 1. O de São
    // Mateus não tem coordenada: não vira pino nem linha.
    expect(ordem_dos_foruns($html))->toBe([
        $c['foruns']['vitoria'],
        $c['foruns']['cachoeiro'],
        $c['foruns']['linhares'],
    ]);

    expect($html)->toContain('Fóruns da comarca de Vitória')
        ->and($html)->toContain('distância em linha reta')
        ->and($html)->toContain('Outros fóruns próximos · em linha reta')
        ->and($html)->toContain('data-numero="1"')
        ->and($html)->toContain('data-numero="3"')
        ->and($html)->toContain('"origem":{"lat":-20.315564,"lon":-40.290724');

    // As distâncias saem do mesmo cálculo do domínio, arredondadas para km.
    $km = static fn (float $lat, float $lon): int => (int) round(Distancia::km(-20.315564, -40.290724, $lat, $lon));
    expect($html)->toContain($km(-20.848933, -41.112927).' km')
        ->and($html)->toContain($km(-19.393611, -40.065000).' km');
});

it('recusa CEP com menos de oito dígitos e mantém o catálogo', function () {
    cep_fixture();
    Http::fake();

    $this->get('/?cep=2906')
        ->assertOk()
        ->assertSee('CEP precisa ter oito dígitos')
        ->assertDontSee('lista-perto', false);

    Http::assertNothingSent();
});

it('avisa quando o CEP não existe e não quebra a capa', function () {
    cep_fixture();

    Http::fake(['brasilapi.com.br/*' => Http::response(['name' => 'CepPromiseError'], 404)]);

    $this->get('/?cep=99999999')
        ->assertOk()
        ->assertSee('Não achei esse CEP')
        ->assertDontSee('lista-perto', false);
});

it('segue sem ordenar quando a BrasilAPI está fora do ar', function () {
    cep_fixture();

    Http::fake(static function () {
        throw new ConnectionException('tempo esgotado');
    });

    $this->get('/?cep=29060110')
        ->assertOk()
        ->assertSee('Não achei esse CEP')
        ->assertSee('Comarcas');
});

it('guarda a coordenada do CEP em cache e não consulta de novo', function () {
    cep_fixture();
    fake_brasilapi();

    $this->get('/?cep=29060110')->assertOk();
    $this->get('/?cep=29060110')->assertOk();

    Http::assertSentCount(1);
});

it('ignora CEP enviado como array', function () {
    cep_fixture();
    Http::fake();

    $this->get('/?cep[]=29060110')
        ->assertOk()
        ->assertDontSee('lista-perto', false)
        ->assertDontSee('CEP precisa ter oito dígitos');

    Http::assertNothingSent();
});

it('ordena pelo ponto do GPS sem passar por serviço nenhum', function () {
    cep_fixture();
    Http::fake();

    // Três casas decimais, como o navegador manda (perto.js).
    $this->get('/?lat=-20.316&lon=-40.291')
        ->assertOk()
        ->assertSee('lista-perto', false)
        ->assertSee('Mais perto de sua localização')
        ->assertSee('a partir de você')
        ->assertSee('o ponto não é guardado');

    // O GPS não passa pela BrasilAPI: o ponto vai só para o nosso processo.
    Http::assertNothingSent();
});

it('prefere o CEP quando os dois vêm na URL', function () {
    cep_fixture();
    fake_brasilapi();

    $this->get('/?cep=29060110&lat=-20.316&lon=-40.291')
        ->assertOk()
        ->assertSee('lista-perto', false)
        ->assertDontSee('a partir de você');

    Http::assertSentCount(1);
});

it('ignora o ponto fora do Espírito Santo sem avisar', function () {
    cep_fixture();
    Http::fake();

    // São Paulo: fora da caixa do estado. A capa volta ao catálogo, calada.
    $this->get('/?lat=-23.5505&lon=-46.6333')
        ->assertOk()
        ->assertDontSee('lista-perto', false)
        ->assertDontSee('a partir de você')
        ->assertDontSee('Não achei');

    Http::assertNothingSent();
});

it('mostra o x para limpar o CEP e volta ao catálogo sem filtro', function () {
    cep_fixture();
    fake_brasilapi();

    $html = $this->get('/?cep=29060-110')->assertOk()->getContent();

    expect($html)->toContain('<a class="campo-limpar" href="'.route('inicio').'" data-limpar-para="cep" aria-label="Limpar CEP" title="Limpar CEP">')
        ->and($html)->not->toContain('data-limpar-para="cep" aria-label="Limpar CEP" title="Limpar CEP" hidden');

    $this->get('/')
        ->assertOk()
        ->assertSee('data-limpar-para="cep" aria-label="Limpar CEP" title="Limpar CEP" hidden', false);
});
