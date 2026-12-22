<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Página do local — fatia 3, passo 1 da #75.
 *
 * A mesma rota resolve os três níveis com tela: fórum, sede e unidade.
 * O que estes testes provam é a regra (ordem do catálogo, seção
 * por setor, 302 do setor e 404 do que não existe); os totais do seed são
 * medidos pela comparação com o banco cheio, como no resto da suíte.
 *
 * @return array{comarca: Comarca, forum: Local, secretaria: No, protocolo: No, balcao: No, arquivo: No}
 */
function local_fixture(): array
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
        'endereco' => 'Rua Exemplo, 101',
        'cep' => '29900-000',
        'email' => 'linhares@exemplo.jus.br',
    ]);

    // Ordem do catálogo de propósito fora do alfabeto: Protocolo (1) antes de
    // Secretaria (2), como no seed.
    $protocolo = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Protocolo', 'pai_id' => null, 'ordem_num' => 1,
    ]);

    $secretaria = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null, 'ordem_num' => 2,
    ]);

    $balcao = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Balcão', 'pai_id' => $secretaria->id, 'ordem_num' => 1,
    ]);

    // Setor sem canal: a página diz isso em texto, não some com a seção.
    $arquivo = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Arquivo', 'pai_id' => $secretaria->id, 'ordem_num' => 2,
    ]);

    // O e-mail do cabeçalho do catálogo vem antes do Geral: a página não puxa
    // nenhum rótulo para o topo, só segue `ordem_num` e `ordem_idx`.
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'E-mail',
        'valor' => 'forum@exemplo.jus.br', 'descricao' => 'Institucional',
        'ordem_num' => 1, 'ordem_idx' => 1,
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Telefone',
        'valor' => '(27) 3372-XXXX', 'descricao' => 'Geral',
        'ordem_num' => 1, 'ordem_idx' => 2,
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $protocolo->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => '',
    ]);

    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $balcao->id, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0001', 'descricao' => 'Balcão',
    ]);

    return compact('comarca', 'forum', 'protocolo', 'secretaria', 'balcao', 'arquivo');
}

/** Texto puro do "copiar tudo", como o navegador lê do atributo. */
function texto_copiado_do_local(string $html): string
{
    $achou = preg_match(
        '/<button(?=[^>]*data-copiar-tudo)[^>]*data-copiar="([^"]*)"/s',
        $html,
        $trecho,
    );

    expect($achou)->toBe(1);

    return html_entity_decode($trecho[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

it('abre o fórum com os contatos na ordem do catálogo, as unidades em ordem e os números da régua', function () {
    ['comarca' => $comarca, 'forum' => $forum, 'protocolo' => $protocolo] = local_fixture();

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('Fórum de Linhares')
        ->assertSee('contatos do fórum')
        ->assertSee('class="bloco-contatos bloco-recolhivel"', false)
        ->assertSee('aria-controls="contatos-lista"', false)
        ->assertSee('Copiar link de Fórum de Linhares')
        // Ordem do cabeçalho (15/12, noite): título → rótulo → ações.
        ->assertSeeInOrder(['id="painel-titulo"', 'class="local-meta"', 'class="cabeca-acoes"'], false)
        // Comarca de um só fórum não tem painel de escolha (14/12): o voltar
        // leva às comarcas e o elo da comarca vira texto.
        ->assertSee('aria-label="Voltar para as comarcas"', false)
        ->assertSee('<span class="trilha-texto">Linhares</span>', false)
        ->assertDontSee('href="'.route('comarca', $comarca->chave).'"', false)
        // O contato do próprio local vem antes das unidades, na ordem gravada:
        // o e-mail do cabeçalho abre o bloco e o Geral vem em seguida.
        ->assertSeeInOrder(['E-mail · Institucional', 'Telefone · Geral'], false)
        ->assertSeeInOrder(['<span class="linha-nome">Protocolo</span>', '<span class="linha-nome">Secretaria</span>'], false)
        // A unidade é link: é o último nível da navegação.
        ->assertSee('href="'.route('local', $protocolo->chave).'"', false)
        // 2 unidades e 4 contatos: 2 do local, 1 do Protocolo e 1 do Balcão.
        ->assertSeeInOrder(['<dt>unidades</dt>', '<dd>2</dd>', '<dt>contatos</dt>', '<dd>4</dd>'], false)
        // Endereço do local com o mapa externo e a cópia.
        ->assertSee('Rua Exemplo, 101')
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query=', false)
        ->assertSee('linhares@exemplo.jus.br');
});

it('recolhe os contatos do local no cabeçalho, como um setor', function () {
    ['forum' => $forum, 'secretaria' => $secretaria] = local_fixture();
    Contato::factory()->create(['local_id' => $forum->id, 'no_id' => $secretaria->id]);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSeeInOrder([
            'aria-expanded="true"',
            'aria-controls="contatos-lista"',
            'contatos do fórum',
            'id="contatos-lista"',
        ], false)
        ->assertSee('<span class="secao-seta" aria-hidden="true">', false);

    // A unidade com contato próprio tem o mesmo cabeçalho recolhível.
    $this->get('/local/'.$secretaria->chave)
        ->assertOk()
        ->assertSee('contatos da unidade')
        ->assertSee('aria-controls="contatos-lista"', false);

    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null]);

    $this->get('/local/'.$sede->chave)
        ->assertOk()
        ->assertSee('contatos da sede')
        ->assertSee('aria-controls="contatos-lista"', false);
});

it('abre a unidade com cada setor como seção ancorada e o vazio declarado', function () {
    ['secretaria' => $secretaria, 'balcao' => $balcao, 'arquivo' => $arquivo] = local_fixture();

    $this->get('/local/'.$secretaria->chave)
        ->assertOk()
        ->assertSee('Secretaria')
        // O setor é seção com âncora: id da chave e cabeçalho que recolhe.
        ->assertSee('id="'.$balcao->chave.'"', false)
        ->assertSee('aria-controls="setor-'.$balcao->chave.'"', false)
        // O clique recolhe o corpo: o x-show lê o mesmo estado do aria-expanded.
        ->assertSee('x-show="aberto(\''.$balcao->chave.'\')"', false)
        ->assertSee('@click="alternar(\''.$balcao->chave.'\')"', false)
        ->assertSeeInOrder(['Balcão', 'Arquivo'], false)
        // Setor sem contato não desaparece: diz que não há canal.
        ->assertSee('sem canal cadastrado')
        // 2 setores e 1 contato (o do Balcão; o Arquivo não tem).
        ->assertSeeInOrder(['<dt>setores</dt>', '<dd>2</dd>', '<dt>contatos</dt>', '<dd>1</dd>'], false);
});

it('volta para o painel da comarca quando ela tem mais de um fórum', function () {
    ['comarca' => $comarca, 'forum' => $forum] = local_fixture();

    Local::factory()->create(['comarca_id' => $comarca->id, 'nome' => 'Juizado de Linhares', 'ordem_num' => 2]);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('aria-label="Voltar para comarca · Linhares"', false)
        ->assertSee('href="'.route('comarca', $comarca->chave).'"', false)
        ->assertDontSee('<span class="trilha-texto">Linhares</span>', false);
});

it('redireciona o setor para a unidade com a âncora dele', function () {
    ['secretaria' => $secretaria, 'balcao' => $balcao] = local_fixture();

    $this->get('/local/'.$balcao->chave)
        ->assertRedirect(route('local', $secretaria->chave).'#'.$balcao->chave);
});

it('abre a sede como local, com as unidades dela', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);

    $unidade = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Presidência', 'pai_id' => null]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => null]);
    Contato::factory()->create(['local_id' => $sede->id, 'no_id' => $unidade->id]);

    $this->get('/local/'.$sede->chave)
        ->assertOk()
        ->assertSee('Mapa do Espírito Santo com a sede')
        // A Sede fala "sede", nunca "estrutura central" (19/12/2026).
        ->assertDontSee('estrutura central')
        ->assertSee('contatos da sede')
        ->assertSee('Presidência')
        // A Sede é órgão próprio, não comarca: não ganha trilha com "Comarcas"
        // nem botão de voltar (não há painel anterior).
        ->assertDontSee('Você está em')
        ->assertDontSee('class="botao-voltar"', false)
        ->assertSeeInOrder(['<dt>unidades</dt>', '<dd>1</dd>', '<dt>contatos</dt>', '<dd>2</dd>'], false);
});

it('unidade da Sede volta para a Sede e não para Comarcas (14/12)', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);
    $unidade = No::factory()->create(['local_id' => $sede->id, 'nome' => 'Presidência', 'pai_id' => null]);

    $this->get('/local/'.$unidade->chave)
        ->assertOk()
        ->assertSee('Você está em')
        ->assertSee('href="'.route('local', $sede->chave).'"', false)
        ->assertSee('aria-label="Voltar para sede · Sede Administrativa"', false)
        // Sem o primeiro elo "Comarcas" — a Sede não pertence a essa lista.
        ->assertDontSee('<li><a href="'.route('inicio').'">Comarcas</a></li>', false);
});

it('esconde os setores além dos três primeiros atrás de uma linha só quando passa de oito', function () {
    $forum = Local::factory()->create(['nome' => 'Fórum de Linhares']);
    $unidade = No::factory()->create(['local_id' => $forum->id, 'nome' => 'Secretaria', 'pai_id' => null]);

    foreach (range(1, 9) as $i) {
        No::factory()->create([
            'local_id' => $forum->id, 'nome' => 'Setor '.$i, 'pai_id' => $unidade->id, 'ordem_num' => $i,
        ]);
    }

    $this->get('/local/'.$unidade->chave)
        ->assertOk()
        ->assertSee('ver os outros 6 setores')
        ->assertSee('mostrar os 3 primeiros')
        ->assertSee('aria-expanded="false"', false)
        ->assertSee('class="ver-todos-caixa" x-cloak', false)
        // As nove seções saem antes da linha: o corte dos três primeiros é do JS.
        ->assertSeeInOrder(['Setor 9', 'class="ver-todos-caixa"'], false);

    $forum2 = Local::factory()->create(['nome' => 'Fórum de Vitória']);
    $unidade2 = No::factory()->create(['local_id' => $forum2->id, 'nome' => 'Protocolo', 'pai_id' => null]);

    $this->get('/local/'.$unidade2->chave)
        ->assertOk()
        ->assertDontSee('ver-todos')
        ->assertDontSee('ver os outros');
});

it('mostra o e-mail institucional uma vez só, na lista de contatos', function () {
    ['forum' => $forum] = local_fixture();
    Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'E-mail',
        'valor' => 'linhares@exemplo.jus.br', 'descricao' => 'Institucional',
        'ordem_num' => 2, 'ordem_idx' => 3,
    ]);

    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertDontSee('class="local-email"', false)
        ->assertSee('linhares@exemplo.jus.br');
});

it('unidade própria não herda o e-mail do fórum no cabeçalho', function () {
    ['forum' => $forum, 'protocolo' => $protocolo] = local_fixture();

    $this->get('/local/'.$protocolo->chave)
        ->assertOk()
        ->assertDontSee('class="local-email"', false)
        ->assertDontSee('linhares@exemplo.jus.br');
});

it('copia a unidade como texto com nome, endereço e canais', function () {
    ['secretaria' => $secretaria] = local_fixture();

    $html = $this->get('/local/'.$secretaria->chave)
        ->assertOk()
        ->assertSee('data-copiar-tudo', false)
        ->assertSee('copiar tudo')
        ->assertSee('aria-label="Copiar tudo de Secretaria como texto"', false)
        ->getContent();

    $texto = texto_copiado_do_local($html);

    expect($texto)->toBe(<<<'TEXTO'
Secretaria
unidade · Fórum de Linhares
Rua Exemplo, 101 · CEP 29900-000

Balcão
Telefone: (27) 3333-0001
TEXTO);
    expect($texto)->not->toContain('Arquivo')->not->toContain('sem canal');
});

it('copia o fórum como texto com contatos diretos e setores', function () {
    ['forum' => $forum] = local_fixture();

    $html = $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('data-copiar-tudo', false)
        ->assertSee('aria-label="Copiar tudo de Fórum de Linhares como texto"', false)
        ->getContent();

    $texto = texto_copiado_do_local($html);

    expect($texto)->toBe(<<<'TEXTO'
Fórum de Linhares
fórum · Linhares
Rua Exemplo, 101 · CEP 29900-000
E-mail: linhares@exemplo.jus.br

Contatos do fórum
E-mail: forum@exemplo.jus.br · Institucional
Telefone: (27) 3372-XXXX · Geral

Protocolo
Ramal: XXXX

Secretaria › Balcão
Telefone: (27) 3333-0001
TEXTO);
    expect($texto)->not->toContain('Arquivo');
});

it('responde 404 para chave que não existe, está arquivada ou é setor órfão', function () {
    ['forum' => $forum, 'secretaria' => $secretaria, 'balcao' => $balcao] = local_fixture();

    $arquivado = Local::factory()->create(['arquivado_em' => now()]);
    $noArquivado = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Antigo', 'arquivado_em' => now(),
    ]);

    $paiArquivado = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Unidade antiga', 'arquivado_em' => now(),
    ]);
    $filhoAtivo = No::factory()->create([
        'local_id' => $forum->id, 'nome' => 'Setor ativo', 'pai_id' => $paiArquivado->id,
    ]);

    $this->get('/local/UNI0000')->assertNotFound();
    $this->get('/local/'.$arquivado->chave)->assertNotFound();
    $this->get('/local/'.$noArquivado->chave)->assertNotFound();
    // Setor ativo sob unidade arquivada não tem tela: o pai não é destino.
    $this->get('/local/'.$filhoAtivo->chave)->assertNotFound();

    // A unidade em si continua abrindo.
    $this->get('/local/'.$secretaria->chave)->assertOk();
    $this->get('/local/'.$balcao->chave)->assertRedirect();
});
