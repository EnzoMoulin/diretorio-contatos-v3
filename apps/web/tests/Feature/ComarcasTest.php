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

/**
 * A mesma comarca com os quatro canais distribuídos: telefones nos dois
 * fóruns e na seção, ramais no fórum e na Secretaria, e-mail na Secretaria e
 * WhatsApp só no Juizado. O fórum direto tem dois contatos (telefone e ramal)
 * para o recorte provar que o bloco some quando o canal não está nele.
 *
 * @return array{comarca: Comarca, forum: Local, outro: Local, unidades: array<string, No>}
 */
function comarcas_com_canais(): array
{
    $base = comarcas_fixture();
    ['forum' => $forum, 'outro' => $outro, 'unidades' => $unidades] = $base;

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Atendimento',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidades['secretaria']->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Balcão',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidades['secretaria']->id, 'tipo' => 'E-mail',
        'valor' => 'secretaria.linhares@exemplo.jus.br', 'descricao' => 'Atendimento',
    ]);

    Contato::factory()->create([
        'local_id' => $outro->id, 'no_id' => null, 'tipo' => 'WhatsApp',
        'valor' => '(27) 99999-0000', 'descricao' => 'Plantão',
    ]);

    return $base;
}

/** Só o trecho da folha A4 da comarca, sem o resto da página. */
function ficha_da_comarca(string $html): string
{
    $inicio = (int) strpos($html, 'class="ficha-impressao"');
    $fim = strpos($html, '<a class="voltar-topo"', $inicio);

    return substr($html, $inicio, $fim === false ? null : $fim - $inicio);
}

/** Só o menu do botão de imprimir da comarca. */
function menu_da_comarca(string $html): string
{
    $inicio = (int) strpos($html, '<details class="menu-impressao"');
    $trecho = substr($html, $inicio);

    return substr($trecho, 0, (int) strpos($trecho, '</details>') + 10);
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

it('não escreve contagem zerada no resumo da linha do painel (25/12)', function () {
    // Como as comarcas da região Norte: um fórum, contatos pendurados nele e
    // nenhuma unidade. O resumo dizia "1 fórum · 0 unidades" ao lado dos
    // contatos — lia como comarca vazia. Zero no resumo não se escreve; a
    // ausência do termo já diz que aquele nível não existe ali.
    $comarca = Comarca::factory()->create([
        'nome' => 'Jaguaré', 'codigo_ibge' => '3203056', 'ordem_num' => 1,
    ]);
    $forum = Local::factory()->create([
        'nome' => 'Fórum Desembargador Rômulo Finamori', 'tipo' => 'FORUM',
        'comarca_id' => $comarca->id, 'ordem_num' => 1,
    ]);
    Contato::factory()->count(9)->create(['local_id' => $forum->id, 'no_id' => null]);

    $html = $this->get('/')->assertOk()->getContent();

    // Sem unidade, a linha termina em "1 fórum" — nada de "·" sobrando.
    expect((bool) preg_match('/<span class="linha-meta">\s*1 fórum\s*<\/span>/', $html))->toBeTrue()
        ->and($html)->not->toContain('0 unidades')
        ->and($html)->not->toContain('0 fóruns')
        ->and($html)->toContain('contatos: </span>9');
});

it('nomeia a coluna de contatos e conta as comarcas no rótulo da seção', function () {
    // 13/12: o número à direita não dizia do que era, e "Grande Vitória · 7"
    // deixava a unidade implícita. O rótulo da coluna e a palavra no fim da
    // seção dizem as duas coisas sem abrir a linha.
    Comarca::factory()->create(['nome' => 'Vitória', 'codigo_ibge' => '3205309', 'ordem_num' => 1]);
    Comarca::factory()->create(['nome' => 'Serra', 'codigo_ibge' => '3205002', 'ordem_num' => 2]);

    $this->get('/')
        ->assertOk()
        ->assertSee('<div class="lista-cabecalho" aria-hidden="true"><span>contatos</span></div>', false)
        ->assertSee('Grande Vitória')
        ->assertSee('· 2 comarcas');
});

it('deixa a Sede fora da lista de comarcas (14/12)', function () {
    // A Sede não é comarca: na mesma lista ela lia como uma, e o resumo do
    // painel passou a dizer só "N comarcas". O caminho até ela é a entrada
    // própria na sidebar e o brasão no mapa — não esta lista.
    Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('Estrutura central')
        ->assertDontSee('sem polígono no mapa');
});

it('resume só os contatos das comarcas, sem somar os da Sede (14/12)', function () {
    // O resumo do painel dizia "69 comarcas · 1.807 contatos", mas 1.807 é a
    // base inteira: a Sede tem entrada própria e seus contatos não são de
    // comarca. Aqui a comarca tem 4 contatos e a Sede, 3 — o painel mostra 4.
    comarcas_fixture();
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    Contato::factory()->count(3)->create(['local_id' => $sede->id, 'no_id' => null]);

    $this->get('/')
        ->assertOk()
        ->assertSee('1 comarca')
        ->assertSee('4 contatos')
        ->assertDontSee('7 contatos');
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
        ->assertSee('Copiar link da comarca de Linhares')
        // Ordem do cabeçalho (15/12, noite): título → rótulo → ação.
        ->assertSeeInOrder(['id="painel-titulo"', 'class="comarca-chave"', 'class="cabeca-acoes"'], false)
        ->assertSee('Fórum de Linhares')
        ->assertSee('Juizado Especial de Linhares')
        // Os três números do painel, na ordem em que a tela os mostra.
        ->assertSeeInOrder(['<dt>fóruns</dt>', '<dd>2</dd>', '<dt>unidades</dt>', '<dd>3</dd>', '<dt>contatos</dt>', '<dd>4</dd>'], false)
        // O JS enquadra o município da comarca aberta, não o estado.
        ->assertSee('"foco":"3203205"', false);
});

it('imprime a folha da comarca com os fóruns agrupados e o botão de imprimir', function () {
    ['comarca' => $comarca] = comarcas_fixture();

    $html = $this->get('/comarca/'.$comarca->chave)->assertOk()->getContent();
    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Comarca')
        ->toContain('comarca · IBGE 3203205')
        // Os números do cartão no cabeçalho da folha: 2 fóruns, 3 unidades, 4 contatos.
        ->toContain('<dt>fóruns</dt>')
        ->toContain('<dt>unidades</dt>')
        ->toContain('<dt>contatos</dt>')
        // Cada fórum abre um grupo que atravessa as colunas, com endereço e números.
        ->toContain('<header class="ficha-grupo">')
        ->toContain('class="ficha-grupo-nome">Fórum de Linhares</h3>')
        ->toContain('class="ficha-grupo-end"')
        ->toContain('class="ficha-grupo-nome">Juizado Especial de Linhares</h3>')
        ->toContain('3 unidades')
        ->toContain('1 contato')
        // Os blocos são os mesmos da ficha do local, em tabela (aqui todos com
        // até 2 linhas, então ganham a classe que impede a quebra).
        ->toContain('<table class="ficha-bloco ficha-bloco--breve">');

    // Ordem do catálogo: o primeiro fórum vem antes do segundo.
    expect(strpos($ficha, 'Fórum de Linhares'))
        ->toBeLessThan((int) strpos($ficha, 'Juizado Especial de Linhares'));

    expect($html)
        ->toContain('aria-label="Imprimir/Salvar PDF da comarca de Linhares"')
        ->toContain('onclick="window.print()"')
        // O cabeçalho de página distingue a folha da comarca da ficha de um local.
        ->toContain('content: "Ramal · Linhares · comarca"');
});

it('abre no botão de imprimir da comarca um menu só com os canais que existem nela', function () {
    ['comarca' => $comarca, 'outro' => $outro] = comarcas_fixture();

    // Um ramal no Juizado: o menu lista telefones e ramais, na ordem do
    // catálogo, e não oferece os canais que a comarca não tem.
    Contato::factory()->create([
        'local_id' => $outro->id, 'no_id' => null, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Plantão',
    ]);

    $html = $this->get('/comarca/'.$comarca->chave)->assertOk()->getContent();
    $menu = menu_da_comarca($html);

    expect($menu)
        ->toContain('aria-label="Escolher canal para imprimir da comarca de Linhares"')
        ->toContain('Imprimir/Salvar PDF')
        ->toContain('?imprimir=todos')
        ->toContain('Todos os canais')
        ->toContain('?imprimir=telefones')
        ->toContain('?imprimir=ramais')
        ->not->toContain('?imprimir=whatsapp')
        ->not->toContain('WhatsApp')
        ->not->toContain('?imprimir=emails')
        ->not->toContain('E-mails')
        // Totais: 5 contatos, 4 telefones, 1 ramal.
        ->toContain('menu-impressao-conta">5</span>')
        ->toContain('menu-impressao-conta">4</span>')
        ->toContain('menu-impressao-conta">1</span>')
        // O botão principal continua imprimindo a comarca inteira em um
        // clique; sem `?imprimir=` a página não chama a impressão sozinha.
        ->and($html)->toContain('onclick="window.print()"')
        ->and($html)->toContain('aria-label="Imprimir/Salvar PDF da comarca de Linhares"')
        ->and($html)->not->toContain('afterprint')
        ->and(substr_count($menu, 'class="menu-impressao-item"'))->toBe(3);
});

it('imprime só o canal pedido na folha da comarca e abre a impressão', function () {
    ['comarca' => $comarca] = comarcas_com_canais();

    $html = $this->get('/comarca/'.$comarca->chave.'?imprimir=ramais')
        ->assertOk()
        ->getContent();

    $ficha = ficha_da_comarca($html);

    expect($ficha)
        ->toContain('Ficha A4 · Comarca · Ramais')
        ->toContain('<dt>fóruns com ramais</dt>')
        ->toContain('<dt>unidades com ramais</dt>')
        ->toContain('<dt>ramais</dt>')
        // O bloco direto do fórum diz o canal; a Secretaria fica e a seção
        // (só telefone) e o Juizado (sem ramal) saem inteiros.
        ->toContain('Ramais do fórum')
        ->not->toContain('Contatos do fórum')
        ->toContain('Fórum de Linhares')
        ->not->toContain('Juizado Especial de Linhares')
        ->not->toContain('Seção de Atendimento')
        ->not->toContain('sem canal cadastrado')
        // A folha é só de ramais: o tipo não se repete e os outros valores não vão.
        ->not->toContain('<em>Ramal</em>')
        ->not->toContain('(27) 3333-0000')
        ->not->toContain('secretaria.linhares@exemplo.jus.br')
        ->not->toContain('99999-0000');

    expect((bool) preg_match('/<dt>fóruns com ramais<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>unidades com ramais<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>ramais<\/dt>\s*<dd>2<\/dd>/', $ficha))->toBeTrue();

    // O grupo do fórum que sobrou conta só o recorte: a Secretaria tem ramal;
    // o bloco direto do fórum não é unidade.
    expect((bool) preg_match(
        '/<p class="ficha-grupo-conta">\s*1 unidade\s*· 2 ramais\s*<\/p>/',
        $ficha,
    ))->toBeTrue();

    // Cabeçalho de página: comarca, canal e o rodapé de papel compartilhado.
    expect($html)
        ->toContain('content: "Ramal · Linhares · comarca · Ramais"')
        ->toContain('content: "folha " counter(page) " de " counter(pages)')
        ->toContain('window.print()')
        ->toContain('afterprint');
});

it('recorta a comarca por e-mail e mantém só o grupo e o bloco do canal', function () {
    ['comarca' => $comarca] = comarcas_com_canais();

    $ficha = ficha_da_comarca($this->get('/comarca/'.$comarca->chave.'?imprimir=emails')
        ->assertOk()
        ->getContent());

    expect($ficha)
        ->toContain('Ficha A4 · Comarca · E-mails')
        ->toContain('secretaria.linhares@exemplo.jus.br')
        ->toContain('Fórum de Linhares')
        ->toContain('Secretaria')
        ->not->toContain('Juizado Especial de Linhares')
        ->not->toContain('Ramais do fórum')
        ->not->toContain('XXXX')
        ->not->toContain('(27) 3333-0000')
        ->not->toContain('<em>E-mail</em>');

    expect((bool) preg_match('/<dt>fóruns com e-mails<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>unidades com e-mails<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>e-mails<\/dt>\s*<dd>1<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match(
        '/<p class="ficha-grupo-conta">\s*1 unidade\s*· 1 e-mail\s*<\/p>/',
        $ficha,
    ))->toBeTrue();
});

it('diz quando o canal pedido não existe na comarca, sem grupos nem blocos falsos', function () {
    ['comarca' => $comarca] = comarcas_fixture();

    $html = $this->get('/comarca/'.$comarca->chave.'?imprimir=whatsapp')
        ->assertOk()
        ->getContent();

    $ficha = ficha_da_comarca($html);

    expect($ficha)
        ->toContain('Ficha A4 · Comarca · WhatsApp')
        ->toContain('Nenhum WhatsApp nesta comarca.')
        ->not->toContain('class="ficha-grupo"')
        ->not->toContain('ficha-bloco')
        ->not->toContain('Contatos do fórum')
        ->not->toContain('sem canal cadastrado');

    expect((bool) preg_match('/<dt>fóruns com WhatsApp<\/dt>\s*<dd>0<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>unidades com WhatsApp<\/dt>\s*<dd>0<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>WhatsApp<\/dt>\s*<dd>0<\/dd>/', $ficha))->toBeTrue();

    expect($html)
        ->toContain('content: "Ramal · Linhares · comarca · WhatsApp"')
        ->toContain('afterprint');
});

it('imprime a folha inteira da comarca com Todos os canais', function () {
    ['comarca' => $comarca] = comarcas_com_canais();

    $html = $this->get('/comarca/'.$comarca->chave.'?imprimir=todos')
        ->assertOk()
        ->getContent();

    $ficha = ficha_da_comarca($html);

    expect($ficha)
        ->toContain('Ficha A4 · Comarca')
        ->not->toContain('Ficha A4 · Comarca · ')
        ->not->toContain('Todos os canais')
        ->toContain('<dt>fóruns</dt>')
        ->toContain('<dt>unidades</dt>')
        ->toContain('<dt>contatos</dt>')
        ->toContain('Contatos do fórum')
        ->toContain('Fórum de Linhares')
        ->toContain('Juizado Especial de Linhares')
        ->toContain('sem canal cadastrado')
        ->toContain('<em>Telefone</em>');

    expect((bool) preg_match('/<dt>fóruns<\/dt>\s*<dd>2<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>unidades<\/dt>\s*<dd>3<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>contatos<\/dt>\s*<dd>8<\/dd>/', $ficha))->toBeTrue();

    expect($html)
        ->toContain('content: "Ramal · Linhares · comarca"')
        ->toContain('afterprint');
});

it('ignora canal desconhecido na comarca e não abre a impressão ao carregar', function () {
    ['comarca' => $comarca] = comarcas_fixture();

    $html = $this->get('/comarca/'.$comarca->chave.'?imprimir=telegrama')
        ->assertOk()
        ->getContent();

    expect(ficha_da_comarca($html))
        ->toContain('Ficha A4 · Comarca')
        ->not->toContain('telegrama')
        ->toContain('<dt>fóruns</dt>')
        ->toContain('Contatos do fórum')
        ->toContain('Juizado Especial de Linhares')
        ->and($html)->not->toContain('afterprint');
});

it('conta só os contatos do fórum quando o grupo não tem unidade', function () {
    // O Juizado tem só contatos pendurados no próprio fórum (um contato
    // padrão do fixture e o WhatsApp): no recorte por canal e na folha inteira
    // o resumo diz "1 WhatsApp do fórum" / "2 contatos do fórum", não
    // "0 unidades · 1 ...".
    ['comarca' => $comarca] = comarcas_com_canais();

    $recorte = ficha_da_comarca($this->get('/comarca/'.$comarca->chave.'?imprimir=whatsapp')
        ->assertOk()
        ->getContent());

    expect((bool) preg_match(
        '/<p class="ficha-grupo-conta">\s*1 WhatsApp do fórum\s*<\/p>/',
        $recorte,
    ))->toBeTrue();
    expect($recorte)->not->toContain('0 unidades');

    $inteira = ficha_da_comarca($this->get('/comarca/'.$comarca->chave.'?imprimir=todos')
        ->assertOk()
        ->getContent());

    expect((bool) preg_match(
        '/<p class="ficha-grupo-conta">\s*2 contatos do fórum\s*<\/p>/',
        $inteira,
    ))->toBeTrue();
    expect($inteira)->not->toContain('0 unidades');
});

it('pula para a tela do fórum quando a comarca tem um só fórum (14/12)', function () {
    // Sem escolha a fazer, o painel de seleção é um clique a mais: a comarca
    // com um único fórum ativo responde 302 para a tela dele, e o link antigo
    // continua valendo. O voltar dessa tela vai para as comarcas, porque a
    // comarca deixa de ter página própria.
    $comarca = Comarca::factory()->create([
        'nome' => 'Cachoeiro de Itapemirim',
        'codigo_ibge' => '3201209',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'nome' => 'Fórum Desembargador Horta Araújo',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
    ]);

    // Fórum arquivado não conta como opção: a comarca continua tendo um só.
    Local::factory()->create(['comarca_id' => $comarca->id, 'arquivado_em' => now()]);

    $this->get('/comarca/'.$comarca->chave)
        ->assertRedirect(route('local', $forum->chave));

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('aria-label="Voltar para as comarcas"', false)
        ->assertDontSee('Para comarca', false)
        ->assertSee('<span class="trilha-texto">Cachoeiro de Itapemirim</span>', false)
        ->assertDontSee('href="'.route('comarca', $comarca->chave).'"', false);
});

it('manda a comarca da Sede para a página do local, que é a tela dela', function () {
    // A Sede não é comarca (13/12): a tela dela é a do local — setores,
    // contatos e ficha. A rota da comarca responde 302 para não montar uma
    // segunda tela para o mesmo nome, e o link antigo não vira 404.
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);

    $this->get('/comarca/'.$sede->chave)
        ->assertRedirect(route('local', $sede->chave));

    $this->get('/local/'.$sede->chave)
        ->assertOk()
        ->assertSee('Sede Administrativa');
});

it('responde 404 para comarca que não existe ou está arquivada', function () {
    $arquivada = Comarca::factory()->create(['arquivado_em' => now()]);

    $this->get('/comarca/MUN9999')->assertNotFound();
    $this->get('/comarca/'.$arquivada->chave)->assertNotFound();
    $this->get('/comarca/FOR0001')->assertNotFound();
});

it('não repete o atalho de Úteis no fim do painel de Comarcas (19/12)', function () {
    // O bloco .atalhos-mapa nasceu com três atalhos e ficou com um só; em
    // 1440×950 o botão caía em y 3.699, no fim de uma rolagem de 3.736 px,
    // depois das 69 comarcas. O destino é item fixo do rail (desde 15/12), e
    // o rodapé do painel fecha no "Voltar ao topo".
    comarcas_fixture();

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('atalhos-mapa')
        ->and($html)->not->toContain('Consultar →');
});
