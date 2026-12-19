<?php

use App\Models\Contato;

/**
 * Listas — índice das folhas A4 (19/12/2026).
 *
 * As quatro folhas moravam num bloco no fim de `/uteis`; com item próprio no
 * rail, a página é o índice: as folhas na ordem em que se imprimem e, em cada
 * uma, a contagem do recorte inteiro que ela entrega.
 */
it('reúne as quatro folhas A4 no índice, na ordem em que se imprimem', function () {
    $html = $this->get('/listas')->assertOk()->getContent();

    expect(substr_count($html, 'class="folha-item"'))->toBe(4);

    $this->get('/listas')
        ->assertOk()
        ->assertSee('id="painel-titulo">Listas</h1>', false)
        ->assertSee('As listagens do diretório em folha A4')
        ->assertSeeInOrder([
            route('canal.telefones.impressao'),
            route('canal.whatsapp.impressao'),
            route('canal.emails.impressao'),
            route('ramais.impressao'),
        ], false)
        ->assertSeeInOrder(['Telefones', 'WhatsApp', 'E-mails', 'Índice de ramais']);
});

it('mostra em cada folha a contagem do recorte inteiro que ela entrega', function () {
    Contato::factory()->count(3)->create(['tipo' => 'Telefone']);
    Contato::factory()->count(2)->create(['tipo' => 'WhatsApp']);
    Contato::factory()->create(['tipo' => 'E-mail', 'valor' => 'contato@exemplo.jus.br']);
    Contato::factory()->count(4)->create(['tipo' => 'Ramal']);

    $html = $this->get('/listas')->assertOk()->getContent();

    preg_match_all('/<a class="folha-item" href="([^"]+)">(.*?)<\/a>/s', $html, $itens, PREG_SET_ORDER);

    $contagens = [];

    foreach ($itens as $item) {
        preg_match('/class="folha-total">([^<]+)</', $item[2], $total);
        $contagens[$item[1]] = $total[1];
    }

    expect($contagens)->toBe([
        route('canal.telefones.impressao') => '3',
        route('canal.whatsapp.impressao') => '2',
        route('canal.emails.impressao') => '1',
        route('ramais.impressao') => '4',
    ]);
});

it('não tem botão de imprimir nem de voltar: é destino do rail, não folha', function () {
    $this->get('/listas')
        ->assertOk()
        ->assertDontSee('onclick="window.print()"', false)
        ->assertDontSee('class="botao-voltar"', false)
        ->assertDontSee('data-favorito', false);
});
