<?php

use App\Models\Contato;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

// O fixture é o `contatos_fixture()` de ContatosTest.php — Vitória, Fórum
// Cível, 1ª Vara, Cartório e Sede. Aqui o que se prova é a folha A4: o recorte,
// a máscara e a volta única. As telas por canal (`/telefones`, `/whatsapp`,
// `/emails`) saíram da navegação em 18/12/2026 e respondem 404.

it('tira as telas das listagens por canal da navegação', function () {
    foreach (['/telefones', '/whatsapp', '/emails'] as $rota) {
        $this->get($rota)->assertNotFound();
    }
});

it('imprime a folha de telefones com o recorte inteiro', function () {
    contatos_fixture();

    $this->get('/telefones/impressao')
        ->assertOk()
        ->assertSee('size: A4 portrait', false)
        ->assertSee('Folha A4 · telefones')
        ->assertSee('(27) 3333-0003')
        ->assertSee('(27) 3333-0001')
        ->assertSee('(27) 3333-0002')
        ->assertSee('1ª Vara Cível')
        ->assertSee('Fórum Cível')
        ->assertSee('Recorte')
        ->assertSee('Todo o diretório')
        ->assertSee('ordem do catálogo')
        ->assertSee('href="'.route('listas').'"', false)
        ->assertDontSee('<form', false);
});

it('abre cada linha pelo lugar e fecha o contato à direita', function () {
    contatos_fixture();

    $html = $this->get('/telefones/impressao')->assertOk()->getContent();

    // Duas colunas (19/12/2026): o lugar à esquerda (unidade · setor, origem
    // embaixo quando difere) e o contato à direita; no HTML a ordem é a de leitura.
    expect($html)
        ->toContain('<th scope="col">Lugar</th>')
        ->toContain('<th scope="col" class="th-valor">Telefone</th>')
        ->not->toContain('cel-unidade')
        ->not->toContain('cel-setor');

    expect(preg_match('#<td class="cel-lugar"[^>]*>.*?1ª Vara Cível.*?<span class="lugar-origem">Vitória · Fórum Cível</span>.*?</td>\s*<td class="cel-valor"[^>]*>.*?\(27\) 3333-0002#s', $html))->toBe(1);
    expect(preg_match('#<td class="cel-lugar"[^>]*>.*?Sede Administrativa.*?</td>\s*<td class="cel-valor"[^>]*>.*?\(27\) 3333-0003#s', $html))->toBe(1);

    // O papel do contato saiu da coluna do número e anda na linha do lugar
    // (19/12/2026); a coluna da direita fica só com os números.
    expect($html)
        ->toContain('<span class="lugar">1ª Vara Cível <span class="lugar-descricao">· Gabinete</span></span>')
        ->toContain('<span class="lugar">Fórum Cível <span class="lugar-descricao">· Atendimento</span></span>')
        ->toContain('<span class="lugar">Sede Administrativa <span class="lugar-descricao">· Atendimento</span></span>')
        ->not->toContain('class="descricao"');
});

it('folha A4 obedece ao recorte por comarca, por nó e pela busca', function () {
    $f = contatos_fixture();

    $this->get('/telefones/impressao?comarca='.$f['vitoria']->chave)
        ->assertOk()
        ->assertSee('(27) 3333-0001')
        ->assertDontSee('(27) 3333-0003')
        ->assertSee('Vitória')
        ->assertSee('href="'.route('comarca', $f['vitoria']->chave).'"', false);

    $this->get('/telefones/impressao?no='.$f['vara']->chave)
        ->assertOk()
        ->assertSee('(27) 3333-0002')
        ->assertDontSee('(27) 3333-0001')
        ->assertSee('1ª Vara Cível')
        ->assertSee('href="'.route('local', $f['vara']->chave).'"', false);

    $this->get('/telefones/impressao?q=gabinete')
        ->assertOk()
        ->assertSee('(27) 3333-0002')
        ->assertDontSee('(27) 3333-0003')
        ->assertSee('href="'.route('listas').'"', false);
});

it('imprime a folha de e-mails com o endereço do recorte', function () {
    contatos_fixture();

    $this->get('/emails/impressao')
        ->assertOk()
        ->assertSee('Folha A4 · e-mails')
        ->assertSee('cartorio@exemplo.jus.br')
        // O e-mail do cartório tem descrição "Cartório" igual ao setor: o
        // lugar mostra uma vez só, sem "Cartório · Cartório".
        ->assertSee('<span class="lugar-setor"> · Cartório</span>', false)
        ->assertDontSee('<span class="lugar-descricao">· Cartório</span>', false);
});

it('imprime a folha de WhatsApp com o mascarado como texto, sem discador', function () {
    $f = contatos_fixture();

    Contato::factory()->create([
        'local_id' => $f['forum']->id,
        'tipo' => 'WhatsApp',
        'valor' => '(27) 99999-0001',
        'descricao' => 'Balcão',
        'ordem_num' => 1,
        'ordem_idx' => 11,
    ]);

    Contato::factory()->create([
        'local_id' => $f['forum']->id,
        'tipo' => 'WhatsApp',
        'valor' => '(27) 9XXXX-XXXX',
        'descricao' => 'Plantão',
        'ordem_num' => 1,
        'ordem_idx' => 12,
    ]);

    $this->get('/whatsapp/impressao')
        ->assertOk()
        ->assertSee('Folha A4 · WhatsApp')
        ->assertSee('(27) 99999-0001')
        ->assertSee('(27) 9XXXX-XXXX')
        ->assertDontSee('wa.me', false)
        ->assertDontSee('href="tel:', false);
});

it('traz o recorte inteiro na folha, não só a primeira página de 100 linhas', function () {
    $f = contatos_fixture();

    for ($i = 1; $i <= 105; $i++) {
        Contato::factory()->create([
            'local_id' => $f['forum']->id,
            'tipo' => 'E-mail',
            'valor' => sprintf('setor%03d@exemplo.jus.br', $i),
            'descricao' => 'Setor '.$i,
            'ordem_num' => 1,
            'ordem_idx' => 1000 + $i,
        ]);
    }

    // A tela paginava em 100 e saiu; papel não pagina.
    $this->get('/emails')->assertNotFound();

    $this->get('/emails/impressao')
        ->assertOk()
        ->assertSee('setor001@exemplo.jus.br')
        ->assertSee('setor105@exemplo.jus.br');
});

it('não inventa rota para canal que não existe', function () {
    $this->get('/fax')->assertNotFound();
    $this->get('/fax/impressao')->assertNotFound();
});
