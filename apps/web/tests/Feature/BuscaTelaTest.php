<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\Sinonimo;
use App\Models\TelefoneUtil;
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

it('mostra o total, corta em 20 e avisa o corte', function () {
    $sede = Local::factory()->sede()->create();

    foreach (range(1, 21) as $i) {
        No::factory()->create(['local_id' => $sede->id, 'nome' => 'Unidade cadeia '.$i]);
    }

    $resposta = $this->get('/busca?q=unidade')->assertOk();
    $html = $resposta->getContent();

    // O número de destaque é o total; o recorte de 20 é o que a tela desenha.
    expect($html)->toContain('<dd>21</dd>')
        ->toContain('Mostrando os 20 primeiros')
        ->and(substr_count($html, 'class="linha-busca"'))->toBe(20);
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
