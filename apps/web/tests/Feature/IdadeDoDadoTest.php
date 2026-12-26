<?php

use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Idade do dado na unidade (ideia 15 do backlog, 26/12/2026).
 *
 * A linha abaixo dos números responde "este número está atual?": documento
 * de origem mais recente, data e idade; sem documento, a frase do backlog.
 * A unidade soma os contatos dos seus setores; a ficha impressa leva a mesma
 * linha; no recorte por canal ela olha só o que a folha imprime.
 */
it('mostra abaixo dos números a idade do documento mais recente, somando os setores', function () {
    $this->travelTo('2026-12-26 10:00:00');

    $forum = Local::factory()->create(['nome' => 'Fórum de Linhares']);
    $secretaria = No::factory()->create(['local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null]);
    $balcao = No::factory()->create(['local_id' => $forum->id, 'nome' => 'Balcão', 'pai_id' => $secretaria->id]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $secretaria->id,
        'fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01',
    ]);
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $balcao->id,
        'fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01',
    ]);
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $balcao->id]);

    $esperada = '<p class="local-idade">Mais recente: ofício de março/2024 · 01/03/2024 · há 2 anos e 9 meses · 2 de 3 contatos com documento</p>';

    // Na unidade: os 2 documentos (unidade e setor) e o contato sem documento.
    $this->get('/local/'.$secretaria->chave)
        ->assertOk()
        ->assertSeeInOrder(['<dt>contatos</dt>', '<dd>3</dd>', '</dl>', $esperada], false);

    // No fórum: o mesmo conjunto, visto da página do local.
    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee($esperada, false);
});

it('diz que não há documento de origem registrado no painel e na ficha', function () {
    $this->travelTo('2026-12-26 10:00:00');

    $forum = Local::factory()->create(['nome' => 'Fórum de Linhares']);
    Contato::factory()->create(['local_id' => $forum->id]);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('<p class="local-idade">Sem documento de origem registrado</p>', false)
        ->assertSee('<p class="ficha-idade">Sem documento de origem registrado</p>', false);
});

it('leva a idade do dado para a ficha impressa, logo abaixo do endereço', function () {
    $this->travelTo('2026-12-26 10:00:00');

    $forum = Local::factory()->create([
        'nome' => 'Fórum de Linhares',
        'endereco' => 'Rua Exemplo, 101',
        'cep' => '29900-000',
    ]);
    Contato::factory()->create([
        'local_id' => $forum->id,
        'fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01',
    ]);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSeeInOrder([
            'class="ficha-endereco"',
            '<p class="ficha-idade">Mais recente: ofício de março/2024 · 01/03/2024 · há 2 anos e 9 meses</p>',
        ], false);
});

it('no recorte por canal a ficha conta só os contatos daquele canal, e o painel conta o local inteiro', function () {
    $this->travelTo('2026-12-26 10:00:00');

    $forum = Local::factory()->create(['nome' => 'Fórum de Linhares']);
    Contato::factory()->create([
        'local_id' => $forum->id, 'tipo' => 'Telefone',
        'fonte' => 'catalogo-sede-2026-08-28.pdf', 'vigente_desde' => '2026-08-28',
    ]);
    Contato::factory()->create([
        'local_id' => $forum->id, 'tipo' => 'E-mail', 'valor' => 'forum@exemplo.jus.br',
        'fonte' => 'oficio-2024-03.pdf', 'vigente_desde' => '2024-03-01',
    ]);

    $html = $this->get('/local/'.$forum->chave.'?imprimir=telefones')->assertOk()->getContent();
    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)->toContain('<p class="ficha-idade">Mais recente: catálogo da Sede de agosto/2026 · 28/08/2026 · há 3 meses</p>');
    expect($html)->toContain('<p class="local-idade">Mais recente: catálogo da Sede de agosto/2026 · 28/08/2026 · há 3 meses · documentos desde 01/03/2024</p>');
});

it('não mostra a linha quando o local não tem contato nenhum', function () {
    $forum = Local::factory()->create(['nome' => 'Fórum de Linhares']);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertDontSee('local-idade')
        ->assertDontSee('ficha-idade')
        ->assertDontSee('Sem documento de origem registrado');
});
