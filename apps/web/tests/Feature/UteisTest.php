<?php

use App\Models\TelefoneUtil;

/**
 * Telefones úteis — fatia 3, passo 5 da #75.
 *
 * A lista é a única tela de consulta sem comarca: o teste confere a ordem do
 * seed, o valor mascarado (não disca) e a regra de procedência — selo só com
 * fonte **e** data, a mesma de `ObterContato`.
 */
it('lista os telefones úteis na ordem do seed e não disca valor mascarado', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0002',
        'nome' => 'Central de ajuda',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 2,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Detran',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-0000',
        'ordem_idx' => 1,
        'fonte' => 'Portal do Detran',
        'vigente_desde' => '2026-03-01',
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertSee('Telefones úteis')
        ->assertSeeInOrder(['Detran', 'Central de ajuda'])
        ->assertSee('Detran')
        ->assertSee('(27) 3232-0000')
        ->assertSee('Central de ajuda')
        ->assertSee('(27) 3232-XXXX')
        ->assertSee('Portal do Detran · desde 03/2026')
        ->assertSee('href="tel:2732320000"', false)
        ->assertDontSee('números mascarados');
});

it('não inventa discador para número mascarado e omite as notas de rodapé', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0009',
        'nome' => 'Ouvidoria',
        'valor' => '(27) 3232-XXXX',
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertDontSee('Nenhum destes números tem documento de origem')
        ->assertDontSee('não disca')
        ->assertDontSee('href="tel:', false)
        ->assertDontSee('Portal do Detran');
});

it('diz quando a base não tem telefone útil', function () {
    $this->get('/uteis')
        ->assertOk()
        ->assertSee('Nenhum telefone útil cadastrado nesta base.')
        // A folha de impressão sai mesmo vazia, com a moldura e o vazio dito.
        ->assertSee('ficha-uteis')
        ->assertSee('class="ficha-vazio"', false);
});

it('imprime a folha de Telefones úteis na moldura do papel, não o painel', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Detran',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-0000',
        'ordem_idx' => 1,
        'fonte' => 'Portal do Detran',
        'vigente_desde' => '2026-03-01',
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0002',
        'nome' => 'Detran',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 2,
    ]);

    $html = $this->get('/uteis')->assertOk()->getContent();
    $inicio = (int) strpos($html, 'class="ficha-impressao');
    $fim = strpos($html, '<a class="voltar-topo"', $inicio);
    $ficha = substr($html, $inicio, $fim === false ? null : $fim - $inicio);

    expect($ficha)
        ->toContain('ficha-impressao ficha-uteis')
        ->toContain('aria-hidden="true"')
        // A moldura do papel (19/12/2026): marca + data, olho em mono, título
        // e contagem, corpo em blocos; rodapé e cabeçalho por página via @page.
        ->toContain('class="ficha-topo"')
        ->toContain('Contatos do Judiciário do Espírito Santo')
        ->toContain('Folha A4 · Telefones úteis')
        ->toContain('<h2 class="ficha-titulo">Telefones úteis</h2>')
        // A folha conta os serviços (o local de cada grupo) e os números.
        ->toContain('<dt>serviços</dt>')
        ->toContain('<dt>números</dt>')
        ->toContain('<dd>2</dd>')
        // Um bloco por serviço, uma linha por número, a fonte à direita.
        ->toContain('class="ficha-bloco"')
        ->toContain('class="ficha-bloco-nome">Detran</span>')
        ->toContain('(27) 3232-0000')
        ->toContain('(27) 3232-XXXX')
        ->toContain('Portal do Detran · desde 03/2026')
        // Dois números e um grupo: a folha curta ganha uma coluna e corpo maior.
        ->toContain('ficha-corpo--curta')
        ->not->toContain('ficha-pe')
        // Papel não clica: nem link tel:, nem botão de copiar dentro da folha.
        ->not->toContain('href="tel:')
        ->not->toContain('<button')
        ->and($html)
        ->toContain('content: "Ramal · Telefones úteis"')
        ->toContain('content: "folha " counter(page) " de " counter(pages)')
        ->toContain('@bottom-left')
        ->toContain('Demonstração — dados fictícios')
        ->toContain('impresso em');
    expect((bool) preg_match('/<dt>serviços<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
});

/**
 * Itens do `<nav class="rail">` na ordem em que o Blade os desenha: href e se
 * o item está aceso. Recorte por regex de propósito — o que importa é o rail,
 * não o HTML inteiro da página.
 */
function itensDoRail(string $html): array
{
    preg_match('/<nav class="rail"[^>]*>(.*?)<\/nav>/s', $html, $bloco);
    preg_match_all('/<a class="rail-item" href="([^"]+)"([^>]*)>/', $bloco[1] ?? '', $achados, PREG_SET_ORDER);

    return array_map(
        fn (array $a) => ['href' => $a[1], 'atual' => str_contains($a[2], 'aria-current="page"')],
        $achados,
    );
}

it('dá a Úteis um item próprio no rail, entre a Sede e Favoritos', function () {
    $itens = itensDoRail($this->get('/uteis')->assertOk()->getContent());

    expect(array_column($itens, 'href'))->toBe([
        route('inicio'),
        route('local', 'MUN0000'),
        route('uteis'),
        route('favoritos'),
    ]);

    $acesos = array_values(array_filter($itens, fn (array $item) => $item['atual']));

    expect($acesos)->toHaveCount(1)
        ->and($acesos[0]['href'])->toBe(route('uteis'));
});

it('não tem mais o bloco de folhas — a folha de um canal saiu daqui em 18/12', function () {
    $html = $this->get('/uteis')->assertOk()->getContent();

    expect(substr_count($html, 'class="folha-item"'))->toBe(0)
        ->and(substr_count($html, 'folha-item'))->toBe(0);

    $this->get('/uteis')
        ->assertOk()
        ->assertDontSee('id="folhas"', false)
        ->assertDontSee('folhas para imprimir');
});

it('dá ao painel de úteis as ações de consulta e nenhum botão de voltar', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Detran',
        'valor' => '(27) 3232-0000',
        'ordem_idx' => 1,
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertSeeInOrder(['id="painel-titulo"', 'class="cabeca-acoes"', 'data-copiar="'.route('uteis').'"'], false)
        ->assertSee('aria-label="Copiar link de Telefones úteis"', false)
        ->assertSee('aria-label="Imprimir/Salvar PDF de Telefones úteis"', false)
        ->assertSee('onclick="window.print()"', false)
        ->assertSee('data-favorito="UTEIS"', false)
        ->assertSee('Salvar Telefones úteis nos favoritos')
        ->assertDontSee('class="botao-voltar"', false)
        ->assertDontSee('Voltar para as comarcas');
});

it('faz do número real um link tel: e do mascarado um botão de copiar', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0001',
        'nome' => 'Detran',
        'valor' => '(27) 3232-0000',
        'ordem_idx' => 1,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0002',
        'nome' => 'Central de ajuda',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 2,
    ]);

    $this->get('/uteis')
        ->assertOk()
        ->assertSee('class="contato-valor util-valor-link"', false)
        ->assertSee('href="tel:2732320000">(27) 3232-0000</a>', false)
        ->assertSee('data-copiar="(27) 3232-0000"', false)
        ->assertSee('aria-label="Copiar Detran: (27) 3232-0000"', false)
        ->assertSee('class="contato-valor util-valor-copia"', false)
        ->assertSee('data-copiar="(27) 3232-XXXX"', false)
        ->assertSee('data-aviso="Número copiado"', false)
        ->assertDontSee('<span class="contato-valor">(27) 3232-XXXX</span>', false)
        ->assertDontSee('Discar para', false);
});

it('agrupa os números por serviço, na ordem do seed, sem repetir o nome em cada linha', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0005',
        'nome' => 'Escola de formação',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 5,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0006',
        'nome' => 'Escola de formação',
        'tipo' => 'Telefone',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 6,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0007',
        'nome' => 'Previdência (perícia)',
        'tipo' => 'Telefone',
        'valor' => '(27) 3231-XXXX',
        'ordem_idx' => 7,
    ]);

    $html = $this->get('/uteis')->assertOk()->getContent();

    expect(substr_count($html, 'class="linha-util"'))->toBe(3)
        ->and(substr_count($html, 'class="contato-icone" aria-hidden="true">'))->toBe(3)
        ->and(substr_count($html, 'class="grupo-util"'))->toBe(2)
        ->and(substr_count($html, '<h3 class="util-nome">Escola de formação</h3>'))->toBe(1)
        ->and(substr_count($html, '<h3 class="util-nome">Previdência (perícia)</h3>'))->toBe(1)
        ->and(substr_count($html, '<span class="util-grupo-conta">2</span>'))->toBe(1)
        ->and(substr_count($html, 'class="util-grupo-conta"'))->toBe(1)
        ->and(substr_count($html, 'Telefone ·'))->toBe(0)
        ->and(substr_count($html, 'id="UTL0005"'))->toBe(1)
        ->and(substr_count($html, 'id="UTL0006"'))->toBe(1)
        ->and(substr_count($html, 'id="UTL0007"'))->toBe(1)
        ->and(substr_count($html, 'class="util-sub"'))->toBe(0);
});

it('dá uma estrela ao serviço no cabeçalho do grupo, não em cada número', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0005',
        'nome' => 'Escola de formação',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 5,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0006',
        'nome' => 'Escola de formação',
        'valor' => '(27) 3232-XXXX',
        'ordem_idx' => 6,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0007',
        'nome' => 'Previdência (perícia)',
        'valor' => '(27) 3231-XXXX',
        'ordem_idx' => 7,
    ]);

    $html = $this->get('/uteis')->assertOk()->getContent();

    expect(substr_count($html, 'class="util-grupo-cabeca"'))->toBe(2)
        ->and(substr_count($html, 'data-favorito="UTEIS-ESCOLA-DE-FORMACAO"'))->toBe(1)
        ->and(substr_count($html, 'data-favorito="UTEIS-PREVIDENCIA-PERICIA"'))->toBe(1)
        ->and(substr_count($html, 'data-favorito="UTEIS"'))->toBe(1)
        ->and(substr_count($html, 'data-favorito="'))->toBe(3)
        ->and(substr_count($html, 'data-favorito-nome="Escola de formação"'))->toBe(1)
        ->and(substr_count($html, 'data-favorito="UTL000'))->toBe(0);
});
