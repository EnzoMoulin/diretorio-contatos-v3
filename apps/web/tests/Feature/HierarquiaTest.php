<?php

use App\Models\Comarca;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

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
        // descreve o que o mapa desenha hoje — discos e hachura entram no
        // passo 5, com os itens deles.
        ->assertSee('data-mapa="legenda"', false)
        ->assertSee('Malha municipal')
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
        ->assertSee('Diretório de contatos')
        ->assertSee('Demonstração')
        // A lista de comarcas saiu da capa na fatia 2 (volta no passo 4); o que
        // a capa prova agora é o mapa: a malha desenha, e o código IBGE da
        // comarca chega ao `#malha-dados` para o JS cruzar.
        ->assertSee('id="mapa"', false)
        ->assertSee('role="img"', false)
        ->assertSee('3205309')
        // O número do contrato em `locais` é `comarcas + Sede`; chamá-lo de
        // "locais" na tela colocava 70 locais ao lado de 72 fóruns, quando a
        // tabela `locais` tem 73 (72 fóruns + a Sede).
        ->assertSee('comarcas e Sede')
        ->assertDontSee('<small>locais</small>', false);
});
