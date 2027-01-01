<?php

use App\Models\Comarca;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('dá porta à busca global na gaveta do celular', function () {
    Local::factory()->sede()->create();

    $this->get('/')
        ->assertOk()
        // Abaixo de 768 px a topbar do mapa esconde o campo de busca para
        // ficar em uma linha; o campo da gaveta é a porta que resta.
        ->assertSee('class="gaveta-busca"', false)
        ->assertSee('action="'.route('busca').'"', false)
        ->assertSee('id="busca-gaveta"', false);
});

it('devolve a hierarquia no formato do contrato do v2', function () {
    Local::factory()->sede()->create(['nome' => 'Sede Administrativa', 'ordem_num' => 1]);
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'ordem_num' => 2]);
    $vilaVelha = Comarca::factory()->create(['nome' => 'Vila Velha', 'ordem_num' => 3]);

    $forumCivel = Local::factory()->create(['nome' => 'Fórum Cível', 'comarca_id' => $vitoria->id]);
    $forumCriminal = Local::factory()->create(['nome' => 'Fórum Criminal', 'comarca_id' => $vilaVelha->id]);

    No::factory()->count(2)->create(['local_id' => $forumCivel->id]);
    No::factory()->create(['local_id' => $forumCriminal->id]);
    TelefoneUtil::factory()->count(2)->create();

    $resposta = $this->getJson('/api/v1/hierarquia')->assertOk();

    $resposta->assertExactJson([
        'foruns_total' => 2,
        'locais' => 3,
        'nos_total' => 3,
        'ordem' => ['Sede Administrativa', 'Vitória', 'Vila Velha'],
        'uteis' => 2,
    ]);

    $contrato = json_decode(
        file_get_contents(dirname(base_path(), 2).'/docs/paridade/esperado.json'),
        true,
        512,
        JSON_THROW_ON_ERROR,
    );

    expect(array_keys($resposta->json()))
        ->toEqualCanonicalizing(array_keys($contrato['rotas']['hierarquia']));
});

it('entrega a legenda que o enquadramento mede como obstáculo', function () {
    Local::factory()->sede()->create();
    Comarca::factory()->create(['codigo_ibge' => '3205309']);

    $this->get('/')
        ->assertOk()
        // `data-mapa="legenda"` é o seletor que tests/medicoes/enquadramento.mjs
        // procura; sem ele a régua falha antes de medir cobertura. O texto
        // descreve o que o mapa desenha hoje — disco e hachura.
        ->assertSee('data-mapa="legenda"', false)
        ->assertSee('Contatos por comarca')
        ->assertSee('legenda-hachura', false)
        ->assertSee('data-legenda-nota', false);
});

it('mostra a capa com os totais do diretório', function () {
    Local::factory()->sede()->create();
    Comarca::factory()->create(['nome' => 'Vitória', 'codigo_ibge' => '3205309']);
    Local::factory()->create(['nome' => 'Fórum Cível']);
    TelefoneUtil::factory()->create();

    $this->get('/')
        ->assertOk()
        // A marca agora é da moldura (topbar), não do conteúdo da capa.
        ->assertSee('Diretório de contatos · Espírito Santo')
        ->assertSee('Demonstração · dados fictícios')
        ->assertSee('class="selo selo-demo"', false)
        // A lista de comarcas saiu da capa na fatia 2 (volta no passo 4); o que
        // a capa prova agora é o mapa: a malha desenha, e o código IBGE da
        // comarca chega ao `#malha-dados` para o JS cruzar.
        ->assertSee('id="mapa"', false)
        ->assertSee('role="img"', false)
        ->assertSee('3205309')
        // O resumo do painel conta só comarcas (14/12): a Sede saiu da lista e
        // do cabeçalho — chamá-la de comarca era o defeito. Ela continua na
        // sidebar e no brasão do mapa.
        ->assertDontSee('e a Sede')
        ->assertDontSee('Estrutura central')
        ->assertDontSee('sem polígono no mapa')
        ->assertSee('Vitória')
        ->assertSee('data-comarca', false)
        ->assertDontSee('<small>locais</small>', false);
});
