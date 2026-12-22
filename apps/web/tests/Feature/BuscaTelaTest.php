<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Sinonimo;
use App\Models\TelefoneUtil;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

// O fixture da busca é o `busca_fixture()` de BuscaTest.php — Vitória, Fórum
// Cível, três setores e um contato com o número do cartório. A tela consome o
// mesmo `Buscar`, então o conjunto de resultados já está provado lá; aqui o que
// se prova é a leitura: agrupamento, origem no subtítulo, contagem e destino.

it('abre sem consulta com o campo, as sugestões e sem grupo nenhum', function () {
    busca_fixture();

    $this->get('/busca')
        ->assertOk()
        ->assertSee('O que você procura?')
        ->assertSee('reconhecimento de firma')
        ->assertSee('A busca ignora acento')
        ->assertDontSee('id="busca-grupo-comarca"', false)
        ->assertDontSee('Mostrando os');
});

it('agrupa por tipo e mostra a origem, não o nome repetido', function () {
    busca_fixture();

    $this->get('/busca?q=cartorio')
        ->assertOk()
        ->assertSee('id="busca-grupo-no"', false)
        ->assertSee('id="busca-grupo-contato"', false)
        ->assertDontSee('id="busca-grupo-comarca"', false)
        ->assertSee('Fórum Cível · Vitória');
});

it('no setor, o subtítulo é a unidade pai', function () {
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória']);
    $forum = Local::factory()->create(['nome' => 'Fórum Cível', 'comarca_id' => $vitoria->id]);
    $vara = No::factory()->create(['local_id' => $forum->id, 'nome' => '1ª Vara Cível']);
    No::factory()->create(['local_id' => $forum->id, 'pai_id' => $vara->id, 'nome' => 'Cartório de Notas']);

    $this->get('/busca?q=cartorio')
        ->assertOk()
        ->assertSee('1ª Vara Cível · Vitória')
        ->assertDontSee('Fórum Cível · Vitória');
});

it('busca pelo vocabulário do cidadão e mostra a expansão', function () {
    busca_fixture();
    Sinonimo::query()->create(['termo' => 'reconhecimento de firma', 'expansao' => ['cartorio']]);

    $this->get('/busca?q='.urlencode('reconhecimento de firma'))
        ->assertOk()
        ->assertSee('Também buscando:')
        ->assertSee('Cartório de Notas');
});

it('diz o termo e a expansão quando não acha nada', function () {
    busca_fixture();
    // A expansão substitui a consulta: se apontasse para "sucessoes", acharia o
    // setor do fixture e o teste viraria o caso com resultado.
    Sinonimo::query()->create(['termo' => 'heranca', 'expansao' => ['testamento']]);

    $this->get('/busca?q=heranca')
        ->assertOk()
        ->assertSee('Nada encontrado para “heranca”.')
        ->assertSee('A busca foi expandida para')
        ->assertSee('testamento');
});

it('mostra o total, pagina de 20 em 20 e deixa ver o resto', function () {
    $sede = Local::factory()->sede()->create();

    foreach (range(1, 21) as $i) {
        No::factory()->create(['local_id' => $sede->id, 'nome' => 'Unidade cadeia '.$i]);
    }

    $resposta = $this->get('/busca?q=unidade')->assertOk();
    $html = $resposta->getContent();

    // O número de destaque é o total; o recorte de 20 é a página 1 de 2.
    expect($html)->toContain('<dd>21</dd>')
        ->toContain('Mostrando 1–20 de 21 resultados')
        ->toContain('Página 1 de 2')
        ->toContain('rel="next"')
        ->and(substr_count($html, 'class="linha-busca"'))->toBe(20);

    // A página 2 traz o último resultado: nada fica fora do alcance.
    $pagina2 = $this->get('/busca?q=unidade&pagina=2')->assertOk();
    expect(substr_count($pagina2->getContent(), 'class="linha-busca"'))->toBe(1)
        ->and($pagina2->getContent())->toContain('Página 2 de 2')
        ->toContain('Mostrando 21–21 de 21 resultados')
        ->not->toContain('rel="next"');

    // Página fora do intervalo cai na última, em vez de virar lista vazia.
    $this->get('/busca?q=unidade&pagina=99')
        ->assertOk()
        ->assertSee('Página 2 de 2');
});

it('conta por tipo e filtra pelo grupo escolhido', function () {
    busca_fixture();

    // O fixture dá 1 unidade/setor e 1 contato para "cartorio": os dois chips
    // aparecem com a contagem, e cada um filtra a própria lista.
    $todos = $this->get('/busca?q=cartorio')->assertOk();
    $todos->assertSee('class="busca-tipos"', false)
        ->assertSee('busca-grupo-no', false)
        ->assertSee('busca-grupo-contato', false)
        ->assertSee('tipo=no', false)
        ->assertSee('tipo=contato', false);

    $soContato = $this->get('/busca?q=cartorio&tipo=contato')->assertOk();
    $soContato->assertSee('busca-grupo-contato', false)
        ->assertDontSee('busca-grupo-no', false)
        ->assertSee('aria-current="page"', false);

    // Tipo inválido na URL não quebra nem filtra: vale como "todos".
    $this->get('/busca?q=cartorio&tipo=inventado')
        ->assertOk()
        ->assertSee('busca-grupo-no', false)
        ->assertSee('busca-grupo-contato', false);
});

it('avisa quando o filtro não tem resultado e devolve o caminho de volta', function () {
    busca_fixture();

    $this->get('/busca?q=cartorio&tipo=util')
        ->assertOk()
        ->assertSee('Nenhum resultado deste tipo para “cartorio”.')
        ->assertSee('ver todos')
        ->assertDontSee('class="linha-busca"', false);
});

it('leva cada resultado para a tela que já existe', function () {
    busca_fixture();

    $vitoria = Comarca::query()->where('nome', 'Vitória')->firstOrFail();
    $cartorio = No::query()->where('nome', 'Cartório de Notas')->firstOrFail();
    $contato = Contato::query()->firstOrFail();

    $this->get('/busca?q=vitoria')
        ->assertOk()
        ->assertSee(route('comarca', $vitoria->chave));

    $this->get('/busca?q=cartorio')
        ->assertOk()
        ->assertSee(route('local', $cartorio->chave))
        ->assertSee(route('contato', $contato->chave));
});

it('anuncia o teclado de resultados na página de busca', function () {
    busca_fixture();

    $this->get('/busca?q=cartorio')
        ->assertOk()
        ->assertSee('class="busca-atalhos"', false)
        ->assertSee('percorrem os resultados');
});

it('aciona o telefone útil só quando o valor não está mascarado', function () {
    $aberto = TelefoneUtil::factory()->create(['nome' => 'Central de ajuda', 'valor' => '(27) 3232-0000']);
    TelefoneUtil::factory()->create(['nome' => 'Central mascarada', 'valor' => '(27) 3232-XXXX']);

    $discavel = preg_replace('/\D/', '', $aberto->valor);

    $this->get('/busca?q=central')
        ->assertOk()
        ->assertSee('href="tel:'.$discavel.'"', false)
        ->assertSee('estão mascarados na demonstração');
});

it('corta consulta acima de 80 caracteres sem erro de formulário', function () {
    busca_fixture();

    $this->get('/busca?q='.str_repeat('a', 120))
        ->assertOk()
        ->assertSee('Nada encontrado');
});

it('mostra o x para limpar a busca e volta para a busca sem termo', function () {
    busca_fixture();

    $html = $this->get('/busca?q=cartorio')->assertOk()->getContent();

    expect($html)->toContain('data-limpar-para="busca-q"')
        ->and($html)->toContain('data-limpar-para="busca-topo"')
        ->and($html)->toContain('<a class="campo-limpar" href="'.route('busca').'" data-limpar-para="busca-q" aria-label="Limpar busca" title="Limpar busca">')
        ->and($html)->not->toContain('data-limpar-para="busca-q" aria-label="Limpar busca" title="Limpar busca" hidden');

    // Sem termo não há filtro para zerar: o x nasce botão escondido, que o JS
    // mostra quando o usuário digita e limpa o rascunho sem navegar.
    $this->get('/busca')
        ->assertOk()
        ->assertSee('data-limpar-para="busca-q" aria-label="Limpar busca" title="Limpar busca" hidden', false)
        ->assertSee('data-limpar-para="busca-topo" aria-label="Limpar busca" title="Limpar busca" hidden', false);
});

it('realça o termo no título e no subtítulo do resultado', function () {
    busca_fixture();

    $this->get('/busca?q=forum')
        ->assertOk()
        ->assertSee('<mark class="realce">Fórum</mark> Cível', false);
});

it('mantém o role combobox no campo, não no contêiner', function () {
    busca_fixture();

    $html = $this->get('/busca')->assertOk()->getContent();
    $dom = new DOMDocument();
    @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
    $xpath = new DOMXPath($dom);
    $topo = $xpath->query('//input[@id="busca-topo"]')->item(0);
    $gaveta = $xpath->query('//input[@id="busca-gaveta"]')->item(0);

    if (! $topo instanceof DOMElement || ! $gaveta instanceof DOMElement) {
        $this->fail('Os campos de busca do topo e da gaveta precisam existir no HTML.');
    }

    /** @var DOMElement $topo */
    /** @var DOMElement $gaveta */
    expect($topo->getAttribute('role'))->toBe('combobox')
        ->and($topo->getAttribute('aria-expanded'))->toBe('false')
        ->and($topo->getAttribute('aria-controls'))->toBe('busca-topo-sugestoes')
        ->and($gaveta)->not->toBeNull()
        ->and($gaveta->getAttribute('role'))->toBe('combobox')
        ->and($xpath->query('//*[@role="combobox"]')->length)->toBe(2)
        ->and($xpath->query('//form[@role="combobox"]')->length)->toBe(0);
});

it('prepara a barra do topo e a gaveta como combobox com lista de sugestões', function () {
    busca_fixture();

    $html = $this->get('/busca')->assertOk()->getContent();

    expect($html)->toContain('data-sugestoes-busca')
        ->and($html)->toContain('role="combobox"')
        ->and($html)->toContain('aria-controls="busca-topo-sugestoes"')
        ->and($html)->toContain('id="busca-topo-sugestoes"')
        ->and($html)->toContain('aria-controls="busca-gaveta-sugestoes"')
        ->and($html)->toContain('id="busca-gaveta-sugestoes"')
        ->and($html)->toContain('role="listbox"')
        ->and($html)->toContain('data-sugestoes-lista');
});
