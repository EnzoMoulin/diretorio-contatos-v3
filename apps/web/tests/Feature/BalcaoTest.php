<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// Modo balcão (backlog 07, 23/12/2026): a mesma busca de BuscaTelaTest, num
// caminho de tela feito para quem atende o telefone. Aqui se prova o que é
// promessa do item: foco no campo, teclado numérico para ramal, resultado com
// "copiar telefone"/"copiar e-mail" ao lado do valor e contatos primeiro.
//
// O fixture é cópia local do `busca_fixture()`: o Pest carrega cada arquivo
// isolado quando o teste é filtrado, e depender do arquivo vizinho quebraria
// a execução de um teste só.
function balcao_fixture(): void
{
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória']);
    $forum = Local::factory()->create(['nome' => 'Fórum Cível', 'comarca_id' => $vitoria->id]);

    foreach (['Cartório de Notas', 'Vara de Família', 'Órfãos e Sucessões'] as $i => $nome) {
        No::factory()->create(['local_id' => $forum->id, 'nome' => $nome, 'ordem_num' => $i + 1]);
    }

    Contato::factory()->create([
        'local_id' => $forum->id,
        'descricao' => 'Cartório',
        'valor' => '(27) 3333-0000',
    ]);
}

it('abre sem consulta com o campo focado e o caminho de volta para a busca', function () {
    balcao_fixture();

    $html = $this->get('/balcao')->assertOk()->getContent();

    expect($html)->toContain('Modo balcão')
        ->toContain('id="balcao-q"')
        ->toContain('autofocus')
        ->toContain('aria-describedby="balcao-dica"')
        ->toContain('Pronto para atender')
        ->toContain('href="'.route('busca').'"')
        ->not->toContain('<li class="balcao-item')
        ->not->toContain('class="busca-tipos"');
});

it('usa teclado numérico quando o campo é ramal, sem perder o modo ao buscar', function () {
    balcao_fixture();

    $ramal = $this->get('/balcao?campo=ramal')->assertOk();

    expect($ramal->getContent())
        ->toContain('inputmode="numeric"')
        ->toContain('placeholder="Digite o número do ramal"')
        ->toContain('Buscar ramal')
        ->toContain('<input type="hidden" name="campo" value="ramal">')
        ->toContain('aria-current="page"')
        ->not->toContain('inputmode="search"');

    // O modo vai junto no GET e nos links da paginação; não some ao buscar.
    $comResultado = $this->get('/balcao?q=cartorio&campo=ramal')->assertOk();
    expect($comResultado->getContent())
        ->toContain('inputmode="numeric"')
        ->toContain('<li class="balcao-item');
});

it('mostra contato e e-mail com copiar ao lado do valor, fora do link da ficha', function () {
    balcao_fixture();

    $forum = Local::query()->where('nome', 'Fórum Cível')->firstOrFail();
    $contatoEmail = Contato::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'E-mail',
        'descricao' => 'Cartório',
        'valor' => 'cartorio@exemplo.jus.br',
    ]);

    $html = $this->get('/balcao?q=cartorio')->assertOk()->getContent();

    expect($html)->toContain('<li class="balcao-item')
        ->toContain('data-copiar="(27) 3333-0000"')
        ->toContain('aria-label="Copiar telefone (27) 3333-0000"')
        ->toContain('copiar telefone')
        ->toContain('data-copiar="cartorio@exemplo.jus.br"')
        ->toContain('aria-label="Copiar e-mail cartorio@exemplo.jus.br"')
        ->toContain('copiar e-mail')
        ->toContain('href="'.route('contato', $contatoEmail->chave).'"');

    // O botão é irmão do link, não filho: um toque no copiar não abre a ficha.
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);
    $botoesDentroDeLinks = $xpath->query('//a//button[@data-copiar]');

    expect($botoesDentroDeLinks->length)->toBe(0)
        ->and($xpath->query('//li[contains(@class, "balcao-item")]//button[@data-copiar]')->length)->toBeGreaterThanOrEqual(2);
});

it('põe contatos e telefones úteis antes das unidades na ordem do balcão', function () {
    balcao_fixture();
    TelefoneUtil::factory()->create([
        'nome' => 'Central do cartório',
        'valor' => '(27) 3232-0000',
    ]);

    $html = $this->get('/balcao?q=cartorio')->assertOk()->getContent();

    expect($html)->toContain('id="balcao-grupo-contato"')
        ->toContain('id="balcao-grupo-util"')
        ->toContain('id="balcao-grupo-no"')
        ->and(strpos($html, 'id="balcao-grupo-contato"'))->toBeLessThan(strpos($html, 'id="balcao-grupo-no"'))
        ->and(strpos($html, 'id="balcao-grupo-util"'))->toBeLessThan(strpos($html, 'id="balcao-grupo-no"'));
});

it('copia o valor útil mascarado sem transformar o X em tel:', function () {
    balcao_fixture();
    $mascarado = TelefoneUtil::factory()->create([
        'nome' => 'Central mascarada',
        'valor' => '(27) 3232-XXXX',
    ]);

    $this->get('/balcao?q=central')
        ->assertOk()
        ->assertSee('data-copiar="(27) 3232-XXXX"', false)
        ->assertSee('copiar telefone')
        ->assertSee('Números com X estão mascarados na demonstração')
        ->assertDontSee('href="tel:', false)
        ->assertSee(route('uteis').'#'.$mascarado->chave, false);
});

it('não inventa cópia para unidade e respeita o teto de 80 caracteres', function () {
    balcao_fixture();

    $this->get('/balcao?q=cartorio')
        ->assertOk()
        ->assertSee('de Notas')
        ->assertDontSee('data-copiar="Cartório de Notas"', false);

    $this->get('/balcao?q='.str_repeat('a', 120))
        ->assertOk()
        ->assertSee('Nada encontrado');
});

it('pagina de 20 em 20 mantendo o modo ramal no link da próxima página', function () {
    $sede = Local::factory()->sede()->create();

    foreach (range(1, 21) as $i) {
        No::factory()->create(['local_id' => $sede->id, 'nome' => 'Unidade cadeia '.$i]);
    }

    $html = $this->get('/balcao?q=unidade&campo=ramal')->assertOk()->getContent();

    expect($html)->toContain('Mostrando 1–20 de 21 resultados')
        ->toContain('Página 1 de 2')
        ->and(substr_count($html, '<li class="balcao-item'))->toBe(20);

    $proxima = explode('rel="next"', $html)[0];
    expect($proxima)->toContain('campo=ramal')
        ->toContain('pagina=2')
        ->and(explode('rel="next"', $html))->toHaveCount(2);

    $pagina2 = $this->get('/balcao?q=unidade&campo=ramal&pagina=2')->assertOk();
    expect($pagina2->getContent())
        ->toContain('Página 2 de 2')
        ->toContain('Mostrando 21–21 de 21 resultados')
        ->and(substr_count($pagina2->getContent(), '<li class="balcao-item'))->toBe(1);
});

it('coloca o atalho do modo balcão ao lado da busca completa', function () {
    balcao_fixture();

    $this->get('/busca')
        ->assertOk()
        ->assertSee('href="'.route('balcao').'"', false)
        ->assertSee('modo balcão');

    // Com termo, o atalho leva a mesma consulta para a tela que copia em um
    // toque — espelha o "Busca geral" de /balcao, que já preserva o q (31/12/2026).
    $this->get('/busca?q=cartório')
        ->assertOk()
        ->assertSee('href="'.route('balcao', ['q' => 'cartório']).'"', false);
});
