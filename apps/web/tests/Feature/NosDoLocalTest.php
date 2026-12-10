<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Oráculo — os números que este endpoint afirma, e de onde saem.
 *
 * Medido no seed do v2 (`../diretorio-contatos-v2/seed_mascarado.json`,
 * 10/12/2026) contra o banco carregado: **244 nós de primeiro nível** nos 73
 * locais (Sede `MUN0000`: 21), profundidade máxima de **1** nível abaixo da
 * raiz, e **572 contatos sem nó** — de 1 a 25 por local, o bloco que o catálogo
 * do PJES imprime sem título e o v2 chamava de unidade virtual "Atendimento
 * geral". Nenhum nó de primeiro nível tem zero contatos, então o
 * `HAVING COUNT(ct.id)>0` do `/api/unidades` do v2 não descarta ninguém: nos
 * seis fóruns do fixture, nome e ordem batem item a item, e os totais batem
 * número a número.
 *
 * O seed não tem nó arquivado — quem prova a regra de arquivamento por
 * subárvore é a base sintética abaixo, não o banco real.
 *
 * @return array{vitoria: Comarca, forum: Local, sede: Local, protocolo: No, vara: No}
 */
function nos_do_local_fixture(): array
{
    $vitoria = Comarca::factory()->create(['nome' => 'Vitória', 'ordem_num' => 2]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum Cível',
        'comarca_id' => $vitoria->id,
        'ordem_num' => 1,
    ]);

    $sede = Local::factory()->sede()->create(['ordem_num' => 1]);

    // Dois nós de primeiro nível ativos — um com subárvore, outro sem contato
    // nenhum — e um arquivado, que não aparece.
    $protocolo = No::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Protocolo • Distribuição',
        'ordem_num' => 1,
    ]);

    No::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Distribuição',
        'ordem_num' => 2,
        'arquivado_em' => now(),
    ]);

    $vara = No::factory()->create([
        'local_id' => $forum->id,
        'tipo' => 'VARA',
        'nome' => '1ª Vara Cível',
        'ordem_num' => 3,
    ]);

    $cartorio = No::factory()->create([
        'local_id' => $forum->id,
        'pai_id' => $protocolo->id,
        'tipo' => 'SETOR',
        'nome' => 'Cartório',
        'ordem_num' => 1,
    ]);

    $arquivado = No::factory()->create([
        'local_id' => $forum->id,
        'pai_id' => $protocolo->id,
        'tipo' => 'SETOR',
        'nome' => 'Setor Arquivado',
        'ordem_num' => 2,
        'arquivado_em' => now(),
    ]);

    // Contatos: 1 no próprio protocolo, 2 no cartório (subárvore ativa), 1 no
    // setor arquivado (não conta) e 1 no nível do local (`no_id` nulo).
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $protocolo->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $cartorio->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $cartorio->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $arquivado->id]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => null]);

    $sedeNo = No::factory()->create([
        'local_id' => $sede->id,
        'tipo' => 'UNIDADE',
        'nome' => 'Gabinete da Presidência',
        'ordem_num' => 1,
    ]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => $sedeNo->id]);

    return [
        'vitoria' => $vitoria,
        'forum' => $forum,
        'sede' => $sede,
        'protocolo' => $protocolo,
        'vara' => $vara,
    ];
}

it('lista os nós de primeiro nível ativos na ordem do catálogo', function () {
    $f = nos_do_local_fixture();

    $resposta = $this->getJson('/api/v1/locais/'.$f['forum']->chave.'/nos')->assertOk()->json();

    expect($resposta)->toHaveKeys(['local', 'contatos_sem_no', 'total', 'nos'])
        ->and($resposta['total'])->toBe(2)
        ->and(array_column($resposta['nos'], 'nome'))->toBe(['Protocolo • Distribuição', '1ª Vara Cível'])
        ->and($resposta['local'])->toBe([
            'chave' => $f['forum']->chave,
            'tipo' => 'FORUM',
            'nome' => 'Fórum Cível',
            'comarca' => ['chave' => $f['vitoria']->chave, 'nome' => 'Vitória'],
        ]);
});

it('conta em `contatos` a subárvore ativa e separa o contato sem nó', function () {
    $f = nos_do_local_fixture();

    $resposta = $this->getJson('/api/v1/locais/'.$f['forum']->chave.'/nos')->assertOk()->json();
    $protocolo = collect($resposta['nos'])->firstWhere('chave', $f['protocolo']->chave);
    $vara = collect($resposta['nos'])->firstWhere('chave', $f['vara']->chave);

    expect($protocolo['nos'])->toBe(1)        // o setor arquivado não conta
        ->and($protocolo['contatos'])->toBe(3) // 1 no nó + 2 no cartório
        ->and($vara['contatos'])->toBe(0)      // nó sem contato continua na lista
        ->and($resposta['contatos_sem_no'])->toBe(1); // o "Geral" do local não é nó
});

it('responde a Sede por MUN0000, com comarca nula', function () {
    nos_do_local_fixture();

    $resposta = $this->getJson('/api/v1/locais/MUN0000/nos')->assertOk()->json();

    expect($resposta['local'])->toBe([
        'chave' => 'MUN0000',
        'tipo' => 'SEDE',
        'nome' => 'Sede Administrativa',
        'comarca' => null,
    ])
        ->and($resposta['total'])->toBe(1)
        ->and($resposta['nos'][0]['contatos'])->toBe(1);
});

it('aceita a chave em minúscula, como o resto da API normaliza', function () {
    $f = nos_do_local_fixture();

    $this->getJson('/api/v1/locais/'.strtolower($f['forum']->chave).'/nos')
        ->assertOk()
        ->assertJsonPath('local.chave', $f['forum']->chave);
});

it('devolve 404 para chave que não é local, local arquivado ou forma inválida', function (string $url) {
    nos_do_local_fixture();

    Local::factory()->create([
        'chave' => 'FOR0999',
        'nome' => 'Fórum Arquivado',
        'arquivado_em' => now(),
    ]);

    $this->getJson($url)->assertNotFound();
})->with([
    'fórum inexistente' => ['/api/v1/locais/FOR9999/nos'],
    'chave de comarca' => ['/api/v1/locais/'.'MUN0001'.'/nos'],
    'local arquivado' => ['/api/v1/locais/FOR0999/nos'],
    'forma inválida' => ['/api/v1/locais/123/nos'],
]);
