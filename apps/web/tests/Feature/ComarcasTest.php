<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Comarcas na capa e no painel — fatia 2, passo 4 da #75.
 *
 * A capa deixou de ser só o mapa: ela lista as 69 comarcas e a estrutura
 * central na ordem do catálogo, e cada linha abre /comarca/{chave}. O que estes
 * testes provam é a regra (ordem, agrupamento, régua de contagem, 404); os
 * totais do seed são medidos pelo comparador de contrato contra o banco cheio.
 *
 * @return array{comarca: Comarca, forum: Local, outro: Local, unidades: array<string, No>}
 */
function comarcas_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares',
        'codigo_ibge' => '3203205',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'ordem_num' => 1,
    ]);

    $outro = Local::factory()->create([
        'nome' => 'Juizado Especial de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'ordem_num' => 2,
    ]);

    $unidades = [
        'secretaria' => No::factory()->create([
            'local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null, 'ordem_num' => 1,
        ]),
        'diretoria' => No::factory()->create([
            'local_id' => $forum->id, 'nome' => 'Diretoria', 'pai_id' => null, 'ordem_num' => 2,
        ]),
        'atendimento' => No::factory()->create([
            'local_id' => $forum->id, 'nome' => 'Atendimento', 'pai_id' => null, 'ordem_num' => 3,
        ]),
        // Arquivamento é por subárvore: este nó e o filho dele saem da conta.
        'antigo' => No::factory()->create([
            'local_id' => $forum->id, 'nome' => 'Gabinete antigo', 'pai_id' => null, 'arquivado_em' => now(),
        ]),
    ];

    $unidades['secao'] = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Seção de Atendimento', 'pai_id' => $unidades['secretaria']->id,
    ]);

    $unidades['divisao'] = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Divisão', 'pai_id' => $unidades['antigo']->id,
    ]);

    // Contados: o do próprio local, o da unidade, o da seção (filho ativo) e o
    // do segundo fórum. O da divisão sob nó arquivado não conta.
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => null]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidades['secretaria']->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidades['secao']->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $unidades['divisao']->id]);
    Contato::factory()->create(['local_id' => $outro->id, 'no_id' => null]);

    return compact('comarca', 'forum', 'outro', 'unidades');
}

it('lista as comarcas na ordem do catálogo e usa região só como rótulo', function () {
    // A ordem do catálogo manda: Vila Velha vem antes de Cachoeiro, que vem
    // antes de Vitória. Como a Grande Vitória abre, fecha e abre de novo, a
    // seção se repete — a linha nunca é reordenada nem some.
    Comarca::factory()->create(['nome' => 'Vila Velha', 'codigo_ibge' => '3205200', 'ordem_num' => 1]);
    Comarca::factory()->create(['nome' => 'Cachoeiro de Itapemirim', 'codigo_ibge' => '3201209', 'ordem_num' => 2]);
    Comarca::factory()->create(['nome' => 'Vitória', 'codigo_ibge' => '3205309', 'ordem_num' => 3]);

    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, 'class="secao-lista"'))->toBe(3)
        ->and(mb_strpos($html, '<span class="linha-nome">Vila Velha</span>'))
        ->toBeLessThan(mb_strpos($html, '<span class="linha-nome">Cachoeiro de Itapemirim</span>'))
        ->and(mb_strpos($html, '<span class="linha-nome">Cachoeiro de Itapemirim</span>'))
        ->toBeLessThan(mb_strpos($html, '<span class="linha-nome">Vitória</span>'));
});

it('conta fórum, unidade e contato com a régua do painel', function () {
    comarcas_fixture();

    $this->get('/')
        ->assertOk()
        // 2 fóruns, 3 unidades de primeiro nível (a seção e a divisão são
        // filhos, não unidades) e 4 contatos.
        ->assertSee('2 fóruns')
        ->assertSee('3 unidades')
        ->assertSee('contatos: </span>4', false)
        ->assertSee('Linhares');
});

it('entrega disco de densidade e amostra de legenda com a contagem do painel', function () {
    ['comarca' => $comarca] = comarcas_fixture();

    $this->get('/')
        ->assertOk()
        // O disco leva chave, nome, IBGE e a mesma contagem da linha do painel
        // (4: o contato sob nó arquivado não conta, como na régua da lista).
        ->assertSee('{"chave":"'.$comarca->chave.'","nome":"Linhares","ibge":"3203205","contatos":4}', false)
        // A rota que o disco abre vem do servidor, não de string montada no JS.
        ->assertSee('"rotaComarca":', false)
        // A amostra da legenda sai do dado desta base: 4 é o máximo (e o mínimo).
        ->assertSee('data-legenda-disco="4"', false)
        ->assertSee('sem comarca');
});

it('não põe disco em comarca sem código IBGE — sem polígono não há onde ancorar', function () {
    Comarca::factory()->create(['nome' => 'Sem polígono', 'codigo_ibge' => '']);

    $this->get('/')
        ->assertOk()
        ->assertSee('"comarcas":[]', false);
});

it('abre a comarca com os números, os fóruns e o foco do mapa', function () {
    ['comarca' => $comarca] = comarcas_fixture();

    $this->get('/comarca/'.$comarca->chave)
        ->assertOk()
        ->assertSee('IBGE 3203205')
        ->assertSee('Fórum de Linhares')
        ->assertSee('Juizado Especial de Linhares')
        // Os três números do painel, na ordem em que a tela os mostra.
        ->assertSeeInOrder(['<dt>fóruns</dt>', '<dd>2</dd>', '<dt>unidades</dt>', '<dd>3</dd>', '<dt>contatos</dt>', '<dd>4</dd>'], false)
        // O JS enquadra o município da comarca aberta, não o estado.
        ->assertSee('"foco":"3203205"', false);
});

it('abre a estrutura central como local, sem polígono no mapa', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);

    $unidade = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Presidência', 'pai_id' => null]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => $unidade->id]);

    $this->get('/comarca/'.$sede->chave)
        ->assertOk()
        ->assertSee('estrutura central')
        ->assertSee('sem polígono no mapa')
        ->assertSee('Presidência')
        // O local tem 1 contato solto: a linha "Sem unidade" existe para a
        // soma das unidades fechar com o total.
        ->assertSee('Sem unidade')
        // A linha não é beco sem saída: leva à seção dos contatos soltos na
        // página do local, que é onde eles aparecem.
        ->assertSee('href="'.route('local', $sede->chave).'#contatos"', false)
        ->assertSeeInOrder(['<dt>fóruns</dt>', '<dd>—</dd>', '<dt>unidades</dt>', '<dd>1</dd>', '<dt>contatos</dt>', '<dd>2</dd>'], false)
        // Sem comarca não há polígono para destacar: o mapa fica no estado.
        ->assertSee('"foco":null', false);
});

it('responde 404 para comarca que não existe ou está arquivada', function () {
    $arquivada = Comarca::factory()->create(['arquivado_em' => now()]);

    $this->get('/comarca/MUN9999')->assertNotFound();
    $this->get('/comarca/'.$arquivada->chave)->assertNotFound();
    $this->get('/comarca/FOR0001')->assertNotFound();
});
