<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Ficha A4 por unidade, fórum e Sede (fatia 3, passo 4 da #75; fórum e Sede
 * em 14/12). A ficha é peça própria: oculta na tela e impressa inteira, com
 * todos os setores abertos — inclusive os recolhidos e os sem canal. No fórum
 * e na Sede ela desce a árvore: contatos diretos, unidades e setores na ordem
 * do catálogo. Desde 19/12/2026 o botão "Imprimir/Salvar PDF" da página abre
 * um menu curto — "Todos os canais" ou um canal existente no local — e a
 * mesma ficha sai filtrada por canal, sem blocos vazios.
 *
 * @return array{forum: Local, unidade: No, setor: No, vazio: No}
 */
function ficha_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares',
        'codigo_ibge' => '3203205',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'chave' => 'FOR0710',
        'nome' => 'Fórum de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'endereco' => 'Rua Exemplo, 101',
        'cep' => '29900-000',
        'ordem_num' => 1,
    ]);

    $unidade = No::factory()->create([
        'chave' => 'UNI0711',
        'local_id' => $forum->id,
        'nome' => 'Secretaria',
        'pai_id' => null,
        'ordem_num' => 2,
    ]);

    $setor = No::factory()->create([
        'chave' => 'UNI0712',
        'local_id' => $forum->id,
        'nome' => 'Balcão',
        'pai_id' => $unidade->id,
        'ordem_num' => 1,
    ]);

    // Setor sem canal: entra na ficha com o vazio declarado, não desaparece.
    $vazio = No::factory()->create([
        'chave' => 'UNI0713',
        'local_id' => $forum->id,
        'nome' => 'Arquivo',
        'pai_id' => $unidade->id,
        'ordem_num' => 2,
    ]);

    // Contato do próprio fórum: na ficha do fórum ele abre o bloco "Contatos
    // do fórum", antes das unidades.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0000', 'descricao' => 'Atendimento',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Balcão',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0002', 'descricao' => 'Geral',
    ]);

    // E-mail no bloco da unidade: valor comprido ganha a linha inteira.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'E-mail',
        'valor' => 'secretaria.linhares@exemplo.jus.br', 'descricao' => 'Atendimento',
    ]);

    return compact('forum', 'unidade', 'setor', 'vazio');
}

it('imprime a ficha da unidade inteira, com os setores abertos', function () {
    ['unidade' => $unidade] = ficha_fixture();

    $html = $this->get('/local/'.$unidade->chave)->assertOk()->getContent();
    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Unidade')
        // Cabeçalho de marca com a data, na moldura do papel (19/12/2026).
        ->toContain('class="ficha-topo"')
        ->toContain('Contatos do Judiciário do Espírito Santo')
        ->toContain('aria-hidden="true"')
        // O contato da própria unidade e os dois do setor, mesmo recolhido.
        ->toContain('(27) 3333-0002')
        ->toContain('XXXX')
        // Setor homogêneo: o tipo sobe para o título e não se repete na linha.
        ->toContain('<em>Ramal</em>')
        ->not->toContain('Ramal · Balcão')
        // Setor sem canal também sai, com o vazio declarado.
        ->toContain('Arquivo')
        ->toContain('sem canal cadastrado')
        // Unidade pequena em uma coluna; e-mail em linha inteira.
        ->toContain('ficha-corpo--curta')
        ->toContain('ficha-linha--larga')
        // A conta de locais inclui o bloco direto da unidade: dois setores
        // (Balcão e Arquivo) mais a própria unidade.
        ->toContain('<dt>locais</dt>');
    expect((bool) preg_match('/<dt>locais<\/dt>\s*<dd>3<\/dd>/', $ficha))->toBeTrue();

    // A nota de dados fictícios vive no rodapé de página do `@page`.
    expect($html)
        ->toContain('@bottom-left')
        ->toContain('Demonstração — dados fictícios')
        ->toContain('@bottom-right')
        ->toContain('impresso em');
});

it('imprime a ficha do fórum com os contatos e a árvore de unidades e setores', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('Imprimir/Salvar PDF de Fórum de Linhares')
        ->getContent();

    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Fórum')
        ->toContain('Contatos do fórum')
        ->toContain('(27) 3333-0000')
        ->toContain('Secretaria')
        ->toContain("Secretaria ›\u{00A0}Balcão")
        ->toContain("Secretaria ›\u{00A0}Arquivo")
        // O tipo do setor homogêneo sobe para o título; o vazio continua dito.
        ->toContain('<em>Ramal</em>')
        ->toContain('sem canal cadastrado')
        ->toContain('Contatos do Judiciário do Espírito Santo')
        ->not->toContain('Ficha A4 · Unidade');
});

it('repete cabeçalho e rodapé a cada página pelo @page e cala o topo na folha 1', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave.'?imprimir=ramais')->assertOk()->getContent();
    $ficha = ficha_impressa($html);

    expect($html)
        ->toContain('@top-left')
        ->toContain('content: "Ramal · Fórum de Linhares · Ramais"')
        ->toContain('content: "folha " counter(page) " de " counter(pages)')
        ->toContain('@bottom-left')
        ->toContain('Demonstração — dados fictícios')
        ->toContain('@bottom-right')
        ->toContain('impresso em')
        // `@page :first` suprime só o topo; o rodapé vale para as demais.
        ->toContain('@page :first')
        ->toContain('@top-left { content: none; }')
        ->toContain('@top-right { content: none; }')
        // Sem rodapé em fluxo: a nota não se repete no fim da peça.
        ->and($ficha)->not->toContain('ficha-pe');
});

it('leva o tipo homogêneo para a contagem à direita e não deixa "›" pendurado', function () {
    ['forum' => $forum] = ficha_fixture();

    $ficha = ficha_impressa($this->get('/local/'.$forum->chave)->assertOk()->getContent());

    // "Balcão" só tem ramal: o tipo fica no conjunto da direita, ao lado do
    // número, em vez de virar uma linha órfã quando o título quebra.
    expect((bool) preg_match(
        '/<span class="ficha-bloco-conta">\s*<em>Ramal<\/em> · 1\s*<\/span>/',
        $ficha,
    ))->toBeTrue();

    // O separador de hierarquia fica com o termo seguinte (NBSP): se o título
    // quebrar, a linha não termina com um "›" pendurado.
    expect($ficha)
        ->toContain("Secretaria ›\u{00A0}Balcão")
        ->not->toMatch('/›\s*$/m');
});

it('não parte bloco de até duas linhas: título e linha nunca caem em colunas diferentes', function () {
    ['forum' => $forum, 'unidade' => $unidade] = ficha_fixture();

    // A unidade fica com 3 linhas (telefone e e-mail do fixture mais este):
    // bloco longo, com tabela que pode quebrar entre colunas; os demais têm
    // até 2 linhas e ganham a classe que proíbe a quebra. Sem ela, o título
    // fica no pé de uma coluna e a linha órfã abre a seguinte sem cabeçalho
    // (medido na comarca de Vila Velha, pág. 4, em 21/12/2026).
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $unidade->id, 'tipo' => 'WhatsApp',
        'valor' => '(27) 3333-0003', 'descricao' => 'Atendimento',
    ]);

    $ficha = ficha_impressa($this->get('/local/'.$forum->chave)->assertOk()->getContent());

    expect(substr_count($ficha, '<table class="ficha-bloco ficha-bloco--breve">'))->toBe(3)
        ->and(substr_count($ficha, '<table class="ficha-bloco">'))->toBe(1)
        ->and(substr_count($ficha, 'ficha-bloco--breve'))->toBe(3);
});

it('imprime a ficha da Sede com as unidades e os contatos', function () {
    $sede = Local::factory()->sede()->create([
        'endereco' => 'Palácio Exemplo, 1',
        'cep' => '29000-000',
    ]);

    $presidencia = No::factory()->create([
        'chave' => 'UNI0001',
        'local_id' => $sede->id,
        'nome' => 'Presidência',
        'pai_id' => null,
        'ordem_num' => 1,
    ]);

    Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => null, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Protocolo',
    ]);

    Contato::factory()->create([
        'local_id' => $sede->id, 'no_id' => $presidencia->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Gabinete',
    ]);

    $html = $this->get('/local/MUN0000')
        ->assertOk()
        ->assertSee('Imprimir/Salvar PDF de Sede Administrativa')
        ->getContent();

    $ficha = substr($html, (int) strpos($html, 'class="ficha-impressao"'));

    expect($ficha)
        ->toContain('Ficha A4 · Sede')
        ->toContain('Contatos da sede')
        ->toContain('Sede Administrativa')
        // A Sede fala "sede", nunca "estrutura central" — inclusive na ficha.
        ->not->toContain('estrutura central')
        // A folha não repete "sede" num meta: o título já diz Sede Administrativa.
        ->not->toContain('<p class="ficha-meta">sede</p>')
        // A Sede com contato direto conta como local, além da unidade.
        ->toContain('<dt>locais</dt>')
        ->toContain('Presidência')
        ->toContain('Gabinete')
        ->not->toContain('Ficha A4 · Fórum');
    expect((bool) preg_match('/<dt>locais<\/dt>\s*<dd>2<\/dd>/', $ficha))->toBeTrue();

    // No recorte de ramais, o bloco direto da Sede também nomeia o canal.
    $recorte = ficha_impressa($this->get('/local/MUN0000?imprimir=ramais')->assertOk()->getContent());
    expect($recorte)
        ->toContain('<dt>locais com ramais</dt>')
        ->toContain('Ramais da sede')
        ->not->toContain('Contatos da sede');
    expect((bool) preg_match('/<dt>locais com ramais<\/dt>\s*<dd>2<\/dd>/', $recorte))->toBeTrue();
});

/**
 * Só o trecho da ficha A4 e só o menu do botão de imprimir, para as
 * asserções não dependerem do resto da página.
 */
function ficha_impressa(string $html): string
{
    $inicio = (int) strpos($html, 'class="ficha-impressao"');
    $fim = strpos($html, '<a class="voltar-topo"', $inicio);

    return substr($html, $inicio, $fim === false ? null : $fim - $inicio);
}

function menu_impressao(string $html): string
{
    $inicio = (int) strpos($html, '<details class="menu-impressao"');
    $trecho = substr($html, $inicio);

    return substr($trecho, 0, (int) strpos($trecho, '</details>') + 10);
}

it('abre no botão de imprimir um menu só com os canais que existem no local', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->getContent();

    $menu = menu_impressao($html);

    expect($menu)
        ->toContain('aria-label="Escolher canal para imprimir de Fórum de Linhares"')
        ->toContain('Imprimir/Salvar PDF')
        ->toContain('?imprimir=todos')
        ->toContain('Todos os canais')
        ->toContain('?imprimir=telefones')
        ->toContain('?imprimir=emails')
        ->toContain('?imprimir=ramais')
        ->not->toContain('?imprimir=whatsapp')
        ->not->toContain('WhatsApp')
        ->toContain('<span class="menu-impressao-conta">4</span>')
        // O botão principal continua imprimindo tudo em um clique; a página
        // sem `?imprimir=` não chama a impressão sozinha.
        ->and($html)->toContain('onclick="window.print()"')
        ->and($html)->toContain('aria-label="Imprimir/Salvar PDF de Fórum de Linhares"')
        ->and($html)->not->toContain('afterprint')
        ->and(substr_count($menu, 'class="menu-impressao-item"'))->toBe(4);
});

it('imprime só o canal pedido, na ficha do fórum, e abre a impressão', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave.'?imprimir=telefones')
        ->assertOk()
        ->getContent();

    $ficha = ficha_impressa($html);

    expect($ficha)
        ->toContain('Ficha A4 · Fórum · Telefones')
        ->toContain('<dt>telefones</dt>')
        ->toContain('<dd>2</dd>')
        ->toContain('(27) 3333-0000')
        ->toContain('(27) 3333-0002')
        // A folha é só de telefones: o bloco direto do fórum diz o canal,
        // não "Contatos do fórum".
        ->toContain('Telefones do fórum')
        ->not->toContain('Contatos do fórum')
        ->toContain('Secretaria')
        ->toContain('Atendimento')
        ->toContain('Geral')
        // Só o canal: saem os blocos que ficaram sem telefone, inclusive o
        // setor vazio, e os valores dos outros canais.
        ->not->toContain('Balcão')
        ->not->toContain('Arquivo')
        ->not->toContain('sem canal cadastrado')
        ->not->toContain('XXXX')
        ->not->toContain('secretaria.linhares@exemplo.jus.br')
        // A folha inteira é de um canal; o tipo não se repete em cada bloco.
        ->not->toContain('<em>Telefone</em>')
        // Cabeçalho de página: local e canal no `@top-left`, páginas no `@top-right`.
        ->and($html)
        ->toContain('content: "Ramal · Fórum de Linhares · Telefones"')
        ->toContain('content: "folha " counter(page) " de " counter(pages)')
        ->and($html)->toContain('window.print()')
        ->and($html)->toContain("afterprint");
});

it('imprime só o canal pedido, na ficha da unidade', function () {
    ['unidade' => $unidade] = ficha_fixture();

    $html = $this->get('/local/'.$unidade->chave.'?imprimir=emails')
        ->assertOk()
        ->getContent();

    $ficha = ficha_impressa($html);

    expect($ficha)
        ->toContain('Ficha A4 · Unidade · E-mails')
        ->toContain('<dt>e-mails</dt>')
        ->toContain('<dd>1</dd>')
        ->toContain('E-mails da unidade')
        ->not->toContain('Contatos da unidade')
        ->toContain('secretaria.linhares@exemplo.jus.br')
        ->not->toContain('(27) 3333-0002')
        ->not->toContain('XXXX')
        ->not->toContain('Balcão')
        ->not->toContain('Arquivo')
        ->and($html)->toContain('content: "Ramal · Secretaria · E-mails"');
});

it('conta no recorte por canal só os lugares que têm o canal, com o próprio fórum', function () {
    ['forum' => $forum, 'unidade' => $unidade] = ficha_fixture();

    // Ramal direto do fórum: o fórum conta como lugar.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Atendimento',
    ]);

    // Segunda unidade do fórum, só com telefone: não entra no recorte de ramais.
    $outra = No::factory()->create([
        'chave' => 'UNI0714',
        'local_id' => $forum->id,
        'nome' => 'Protocolo',
        'pai_id' => null,
        'ordem_num' => 3,
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $outra->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0003', 'descricao' => 'Geral',
    ]);

    $ficha = ficha_impressa($this->get('/local/'.$forum->chave.'?imprimir=ramais')->assertOk()->getContent());

    expect($ficha)
        ->toContain('<dt>locais com ramais</dt>')
        ->toContain('<dt>ramais</dt>')
        ->toContain('Ramais do fórum')
        ->not->toContain('Contatos do fórum')
        ->not->toContain('Protocolo');

    expect((bool) preg_match('/<dt>locais com ramais<\/dt>\s*<dd>2<\/dd>/', $ficha))->toBeTrue();
    expect((bool) preg_match('/<dt>ramais<\/dt>\s*<dd>2<\/dd>/', $ficha))->toBeTrue();

    // A ficha inteira também conta os locais: as duas unidades do fórum mais
    // o próprio fórum, que tem contatos diretos.
    $inteira = ficha_impressa($this->get('/local/'.$forum->chave)->assertOk()->getContent());
    expect($inteira)
        ->toContain('<dt>locais</dt>')
        ->toContain('Contatos do fórum');
    expect((bool) preg_match('/<dt>locais<\/dt>\s*<dd>3<\/dd>/', $inteira))->toBeTrue();

    // Na unidade, a conta é de setores com ramal (Balcão), não dos dois setores.
    $recorte = ficha_impressa($this->get('/local/'.$unidade->chave.'?imprimir=ramais')->assertOk()->getContent());

    expect($recorte)
        ->toContain('<dt>locais com ramais</dt>')
        ->toContain('<dt>ramais</dt>')
        ->not->toContain('Arquivo');

    expect((bool) preg_match('/<dt>locais com ramais<\/dt>\s*<dd>1<\/dd>/', $recorte))->toBeTrue();
    expect((bool) preg_match('/<dt>ramais<\/dt>\s*<dd>1<\/dd>/', $recorte))->toBeTrue();
});

it('imprime o número do ramal à esquerda e o papel à direita', function () {
    ['forum' => $forum, 'setor' => $setor] = ficha_fixture();

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Atendimento',
    ]);

    $ficha = ficha_impressa($this->get('/local/'.$forum->chave.'?imprimir=ramais')->assertOk()->getContent());

    expect($ficha)
        ->not->toContain('ficha-linha--ramal')
        ->toContain('<span class="ficha-canal">Atendimento</span>')
        // O papel que repete o título do bloco ("Balcão") não volta na linha.
        ->not->toContain('<span class="ficha-canal">Balcão</span>');

    expect((bool) preg_match(
        '/<tr class="ficha-linha">\s*<td colspan="2" class="ficha-celula">\s*<div class="ficha-linha-conteudo">\s*<span class="ficha-valor">XXXX<\/span>\s*<span class="ficha-canal">Atendimento<\/span>/s',
        $ficha,
    ))->toBeTrue();
});

it('guarda cada bloco numa tabela para o cabeçalho repetir na coluna seguinte', function () {
    // Segmentação (21/12/2026): o título mora no <thead> e o Chromium o repete
    // no alto de cada coluna em que a tabela continua. Um bloco de 10 ramais
    // deixa de pular inteiro para a coluna seguinte, e o corte só acontece
    // quando falta espaço — nada de partes com "continua" uma embaixo da outra.
    ['forum' => $forum, 'setor' => $setor] = ficha_fixture();

    foreach (range(1, 10) as $i) {
        Contato::factory()->create([
            'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
            'valor' => 'XXXX', 'descricao' => 'Atendimento '.$i,
        ]);
    }

    $ficha = ficha_impressa($this->get('/local/'.$forum->chave.'?imprimir=ramais')->assertOk()->getContent());

    expect($ficha)
        ->toContain('<table class="ficha-bloco">')
        ->toContain('<thead>')
        ->toContain('<th colspan="2" class="ficha-bloco-cabeca">')
        ->not->toContain('continua');

    // O bloco do setor sai inteiro numa tabela só: as 10 linhas novas mais a
    // do fixture no mesmo <tbody>, sem segunda parte com o mesmo título.
    expect((bool) preg_match(
        '/<table class="ficha-bloco">\s*<thead>.*?Balcão.*?<\/thead>\s*<tbody>(.*?)<\/tbody>/s',
        $ficha,
        $bloco,
    ))->toBeTrue();

    expect(substr_count($bloco[1], 'class="ficha-linha"'))->toBe(11);
});

it('dá ao bloco direto o nome do canal no recorte, inclusive WhatsApp', function () {
    ['forum' => $forum] = ficha_fixture();

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'WhatsApp',
        'valor' => '(27) 99999-0000', 'descricao' => 'Plantão',
    ]);

    expect(ficha_impressa($this->get('/local/'.$forum->chave.'?imprimir=whatsapp')->assertOk()->getContent()))
        ->toContain('Ficha A4 · Fórum · WhatsApp')
        ->toContain('WhatsApp do fórum')
        ->not->toContain('Contatos do fórum')
        ->toContain('(27) 99999-0000');
});

it('diz quando o canal pedido não existe no local, sem blocos falsos', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave.'?imprimir=whatsapp')
        ->assertOk()
        ->getContent();

    expect(ficha_impressa($html))
        ->toContain('Ficha A4 · Fórum · WhatsApp')
        ->toContain('<dt>WhatsApp</dt>')
        ->toContain('<dd>0</dd>')
        ->toContain('Nenhum WhatsApp neste local.')
        ->not->toContain('Contatos do fórum')
        ->not->toContain('sem canal cadastrado')
        ->and($html)->toContain("afterprint");
});

it('imprime a ficha inteira com Todos os canais', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave.'?imprimir=todos')
        ->assertOk()
        ->getContent();

    expect(ficha_impressa($html))
        ->toContain('Ficha A4 · Fórum')
        ->not->toContain('Todos os canais')
        ->toContain('<dt>contatos</dt>')
        ->toContain('<dd>4</dd>')
        ->toContain('(27) 3333-0000')
        ->toContain('XXXX')
        ->toContain('secretaria.linhares@exemplo.jus.br')
        ->toContain('sem canal cadastrado')
        ->toContain('<em>Ramal</em>')
        ->and($html)->toContain('content: "Ramal · Fórum de Linhares"')
        ->and($html)->toContain("afterprint");
});

it('ignora canal desconhecido e não abre a impressão ao carregar', function () {
    ['forum' => $forum] = ficha_fixture();

    $html = $this->get('/local/'.$forum->chave.'?imprimir=telegrama')
        ->assertOk()
        ->getContent();

    expect(ficha_impressa($html))
        ->toContain('Ficha A4 · Fórum')
        ->not->toContain('Ficha A4 · Fórum · telegrama')
        ->toContain('XXXX')
        ->toContain('sem canal cadastrado')
        ->and($html)->not->toContain('afterprint');
});

it('não tem mais o índice /listas nem as folhas globais por canal', function () {
    $rotas = [
        '/listas',
        '/telefones',
        '/whatsapp',
        '/emails',
        '/ramais',
        '/telefones/impressao',
        '/whatsapp/impressao',
        '/emails/impressao',
        '/ramais/impressao',
    ];

    foreach ($rotas as $rota) {
        $this->get($rota)->assertNotFound();
    }
});
