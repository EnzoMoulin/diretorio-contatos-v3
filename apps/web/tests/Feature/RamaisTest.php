<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Duas comarcas na árvore: um fórum com vara e cartório, e a Sede com uma
 * presidência. Os quatro ramais cobrem número completo, prefixo comum e o
 * valor mascarado do seed de demonstração.
 *
 * @return array{forum: Local, vara: No, cartorio: No, sede: Local, presidencia: No}
 */
function ramais_fixture(): array
{
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'ordem_num' => 2]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum Cível',
        'comarca_id' => $vitoria->id,
        'ordem_num' => 2,
    ]);

    $vara = No::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'VARA',
        'nome' => 'Vara Cível',
        'pai_id' => null,
        'ordem_num' => 1,
    ]);

    $cartorio = No::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'SETOR',
        'nome' => 'Cartório',
        'pai_id' => $vara->id,
        'ordem_num' => 1,
    ]);

    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa', 'ordem_num' => 1]);

    $presidencia = No::factory()->create([
        'local_id' => $sede->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Presidência',
        'pai_id' => null,
        'ordem_num' => 1,
    ]);

    $ramais = [
        ['local' => $forum, 'no' => $cartorio, 'valor' => '(27) 3333-0045', 'ordem' => 3],
        ['local' => $forum, 'no' => $cartorio, 'valor' => '(27) 3333-0012', 'ordem' => 2],
        ['local' => $forum, 'no' => $vara, 'valor' => '(27) 3333-0011', 'ordem' => 1],
        ['local' => $sede, 'no' => $presidencia, 'valor' => 'XXXX', 'ordem' => 1],
    ];

    foreach ($ramais as $i => $ramal) {
        Contato::factory()->create([
            'chave' => sprintf('C%06d', $i + 1),
            'local_id' => $ramal['local']->id,
            'no_id' => $ramal['no']->id,
            'tipo' => 'Ramal',
            'valor' => $ramal['valor'],
            'ordem_num' => $ramal['ordem'],
            'ordem_idx' => $i + 1,
        ]);
    }

    return compact('forum', 'vara', 'cartorio', 'sede', 'presidencia');
}

it('imprime o índice de ramais em ordem do catálogo, com o lugar à esquerda e o ramal à direita', function () {
    ramais_fixture();

    $resposta = $this->get('/ramais/impressao')->assertOk();
    $html = $resposta->getContent();

    // Ordem do catálogo (19/12/2026), a mesma das folhas de contato: a Sede
    // (ordem_num 1) abre, e cada local segue por ordem_idx — não pelo número.
    $resposta->assertSee('size: A4 portrait', false)
        ->assertSee('Índice de ramais')
        ->assertSee('ordem do catálogo')
        ->assertSeeInOrder([
            'class="valor">XXXX',
            'class="valor">(27) 3333-0045',
            'class="valor">(27) 3333-0012',
            'class="valor">(27) 3333-0011',
        ], false)
        ->assertSee('Vitória')
        ->assertSee('Fórum Cível')
        ->assertSee('Vara Cível')
        ->assertSee('Cartório')
        ->assertSee('Sede Administrativa')
        ->assertSee('Presidência')
        ->assertSee('href="'.route('listas').'"', false)
        ->assertDontSee('<form', false)
        ->assertDontSee('sem setor');

    // Duas colunas: lugar à esquerda (unidade · setor, origem embaixo quando
    // difere) e ramal à direita; a linha segue a ordem de leitura no HTML.
    expect($html)
        ->toContain('<th scope="col">Lugar</th>')
        ->toContain('<th scope="col" class="th-valor">Ramal</th>')
        ->toContain('<span class="lugar">Vara Cível<span class="lugar-setor"> · Cartório</span></span>')
        ->toContain('<span class="lugar">Presidência</span>')
        ->toContain('<span class="lugar-origem">Vitória · Fórum Cível</span>')
        ->toContain('<span class="lugar-origem">Sede Administrativa</span>');

    expect(preg_match('#<td class="cel-lugar"[^>]*>.*?Presidência.*?</td>\s*<td class="cel-valor"[^>]*>.*?class="valor">XXXX#s', $html))->toBe(1);

    // Uma linha por ramal, sem duplicar as linhas da tabela.
    expect(substr_count($html, 'class="valor"'))->toBe(4);
});

it('tira a tela de busca dos ramais da navegação', function () {
    ramais_fixture();

    $this->get('/ramais')->assertNotFound();
    $this->get('/ramais?q=001')->assertNotFound();
});

it('põe o mascarado na ordem do catálogo e avisa que a base é de demonstração', function () {
    ramais_fixture();

    $this->get('/ramais/impressao')
        ->assertOk()
        ->assertSeeInOrder([
            'class="valor">XXXX',
            'class="valor">(27) 3333-0045',
        ], false)
        ->assertSee('Base de demonstração')
        ->assertSee('1 de 4')
        ->assertSee('ordem do catálogo')
        ->assertDontSee('ordem numérica');
});

it('não avisa máscara quando todos os ramais têm número', function () {
    ramais_fixture();

    Contato::query()->where('tipo', 'Ramal')->where('valor', 'XXXX')->delete();

    $this->get('/ramais/impressao')
        ->assertOk()
        ->assertSee('<strong>3</strong>', false)
        ->assertDontSee('Base de demonstração')
        ->assertDontSee('XXXX')
        ->assertSee('dados do catálogo');
});

it('aceita o recorte por URL e imprime o recorte no cabeçalho', function () {
    ['forum' => $forum, 'cartorio' => $cartorio] = ramais_fixture();

    // Por local: só os três ramais do fórum; o aviso de demonstração some (o
    // mascarado está na Sede) e o "← Voltar" leva ao próprio fórum.
    $local = $this->get('/ramais/impressao?local='.$forum->chave)->assertOk();
    $html = $local->getContent();

    $local->assertSee('Fórum Cível')
        ->assertSee('<b>Recorte</b> Fórum Cível', false)
        ->assertSee('<strong>3</strong>', false)
        ->assertSee('ramais no recorte')
        ->assertSee('href="'.route('local', $forum->chave).'"', false)
        ->assertDontSee('Sede Administrativa')
        ->assertDontSee('Presidência')
        ->assertDontSee('Base de demonstração');

    expect(substr_count($html, 'class="valor"'))->toBe(3);
    expect(preg_match('/<th colspan="2" scope="colgroup">.*?Índice de ramais.*?· ordem do catálogo.*?Fórum Cível.*?3 ramais.*?<\/th>/s', $html))->toBe(1);

    // Por comarca: o fórum dela; o "← Voltar" leva à comarca.
    $this->get('/ramais/impressao?comarca='.$forum->comarca->chave)
        ->assertOk()
        ->assertSee('<b>Recorte</b> Vitória', false)
        ->assertSee('href="'.route('comarca', $forum->comarca->chave).'"', false)
        ->assertDontSee('Sede Administrativa');

    // Pelo setor (nó filho): só o cartório, com o nome no recorte.
    $this->get('/ramais/impressao?no='.$cartorio->chave)
        ->assertOk()
        ->assertSee('<b>Recorte</b> Vara Cível › Cartório', false)
        ->assertSee('(27) 3333-0045')
        ->assertDontSee('(27) 3333-0011')
        ->assertSee('href="'.route('local', $cartorio->chave).'"', false);

    // A busca textual segue o filtro normalizado das folhas de contato.
    $busca = $this->get('/ramais/impressao?q=cartorio')->assertOk();

    $busca->assertSee('<b>Recorte</b> busca “cartorio”', false)
        ->assertSee('href="'.route('listas').'"', false)
        ->assertDontSee('(27) 3333-0011');

    expect(substr_count($busca->getContent(), 'class="valor"'))->toBe(2);

    // Recorte sem ramal declara o vazio do recorte, não o da base.
    $vazio = Local::factory()->create([
        'nome' => 'Fórum sem ramais',
        'comarca_id' => $forum->comarca_id,
        'ordem_num' => 9,
    ]);

    $this->get('/ramais/impressao?local='.$vazio->chave)
        ->assertOk()
        ->assertSee('Nada neste recorte')
        ->assertDontSee('Nenhum ramal na base');
});
