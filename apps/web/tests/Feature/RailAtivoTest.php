<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Rótulos dos destinos acesos no rail. Lê só o `<nav class="rail">`: a gaveta
 * repete os mesmos links e contaria cada item duas vezes.
 *
 * @return list<string>
 */
function rail_aceso(string $html): array
{
    $dom = new DOMDocument();
    $anterior = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($anterior);

    $xpath = new DOMXPath($dom);
    $nos = $xpath->query('//nav[contains(concat(" ", normalize-space(@class), " "), " rail ")]//a[@aria-current="page"]//span');

    $rotulos = [];
    foreach ($nos as $no) {
        $rotulos[] = trim($no->textContent);
    }

    return $rotulos;
}

it('mantém Comarcas aceso da capa até a ficha do contato', function () {
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares', 'codigo_ibge' => '3203205', 'ordem_num' => 1,
    ]);
    $forum = Local::factory()->create([
        'nome' => 'Fórum de Linhares', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id,
    ]);
    // Comarca com um fórum só responde 302 para a página do fórum; o segundo
    // fórum garante que a tela própria da comarca (200) também seja medida.
    Local::factory()->create([
        'nome' => 'Fórum de Linhares II', 'tipo' => 'FORUM', 'comarca_id' => $comarca->id,
    ]);
    $unidade = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null, 'ordem_num' => 1,
    ]);
    $contato = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id,
        'tipo' => 'Telefone', 'valor' => '(27) 3333-0001', 'descricao' => 'Balcão',
    ]);

    $rotas = [
        '/',
        '/comarca/'.$comarca->chave,
        '/local/'.$forum->chave,
        '/local/'.$unidade->chave,
        '/contato/'.$contato->chave,
    ];

    foreach ($rotas as $rota) {
        $resposta = $this->get($rota)->assertOk();
        expect(rail_aceso($resposta->getContent()))->toBe(['Comarcas'], $rota);
    }
});

it('mantém Sede aceso em tudo o que pertence à Sede', function () {
    $sede = Local::factory()->sede()->create();
    $unidade = No::factory()->create([
        'local_id' => $sede->id, 'nome' => 'Coordenadoria Central', 'ordem_num' => 1,
    ]);
    $setor = No::factory()->create([
        'local_id' => $sede->id, 'pai_id' => $unidade->id, 'nome' => 'Protocolo', 'ordem_num' => 1,
    ]);

    $contatoSede = Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null]);
    $contatoUnidade = Contato::factory()->create(['local_id' => $sede->id, 'no_id' => $unidade->id]);
    $contatoSetor = Contato::factory()->create(['local_id' => $sede->id, 'no_id' => $setor->id]);

    $rotas = [
        '/local/'.$sede->chave,
        '/local/'.$unidade->chave,
        '/contato/'.$contatoSede->chave,
        '/contato/'.$contatoUnidade->chave,
        '/contato/'.$contatoSetor->chave,
    ];

    foreach ($rotas as $rota) {
        $resposta = $this->get($rota)->assertOk();
        expect(rail_aceso($resposta->getContent()))->toBe(['Sede'], $rota);
    }
});

it('acende os canais nos seus destinos e deixa a busca sem item', function () {
    Local::factory()->sede()->create();

    expect(rail_aceso($this->get('/local/MUN0000')->assertOk()->getContent()))->toBe(['Sede']);
    expect(rail_aceso($this->get('/telefones')->assertOk()->getContent()))->toBe(['Telefones']);
    expect(rail_aceso($this->get('/uteis')->assertOk()->getContent()))->toBe(['Úteis']);
    expect(rail_aceso($this->get('/ramais')->assertOk()->getContent()))->toBe(['Ramais']);
    expect(rail_aceso($this->get('/favoritos')->assertOk()->getContent()))->toBe(['Favoritos']);
    expect(rail_aceso($this->get('/busca?q=Linhares')->assertOk()->getContent()))->toBe([]);
});
