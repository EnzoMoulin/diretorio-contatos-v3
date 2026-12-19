<?php

use App\Models\Comarca;
use App\Models\Contato;
use App\Models\Local;
use App\Models\No;
use App\Models\TelefoneUtil;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Favoritos de nó (fatia 3, passo 4 da #75).
 *
 * O oráculo é a regra do plano §5.8: favorito é de local, unidade ou setor,
 * nunca de contato; o navegador guarda só o código e o servidor devolve nome,
 * tipo, contagem e destino. A lista é histórica — código que não existe mais
 * some sem erro.
 *
 * @return array{forum: Local, unidade: No, setor: No, arquivado: No, contatoLocal: Contato, contatoSetor: Contato}
 */
function favoritos_fixture(): array
{
    $comarca = Comarca::factory()->create([
        'nome' => 'Linhares',
        'codigo_ibge' => '3203205',
        'ordem_num' => 1,
    ]);

    $forum = Local::factory()->create([
        'chave' => 'FOR0700',
        'nome' => 'Fórum de Linhares',
        'tipo' => 'FORUM',
        'comarca_id' => $comarca->id,
        'ordem_num' => 1,
    ]);

    $unidade = No::factory()->create([
        'chave' => 'UNI0701',
        'local_id' => $forum->id,
        'nome' => 'Secretaria',
        'pai_id' => null,
        'ordem_num' => 2,
    ]);

    $setor = No::factory()->create([
        'chave' => 'UNI0702',
        'local_id' => $forum->id,
        'nome' => 'Balcão',
        'pai_id' => $unidade->id,
        'ordem_num' => 1,
    ]);

    // Raiz arquivada não vira favorito: o código continua no navegador, mas a
    // linha não existe mais na navegação.
    $arquivado = No::factory()->create([
        'chave' => 'UNI0703',
        'local_id' => $forum->id,
        'nome' => 'Arquivo',
        'pai_id' => null,
        'ordem_num' => 3,
        'arquivado_em' => now(),
    ]);

    $contatoLocal = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => null, 'tipo' => 'Telefone',
        'valor' => '(27) 3333-0001', 'descricao' => 'Geral',
        'ordem_num' => 1, 'ordem_idx' => 1,
    ]);

    $contatoSetor = Contato::factory()->create([
        'local_id' => $forum->id, 'no_id' => $setor->id, 'tipo' => 'Ramal',
        'valor' => 'XXXX', 'descricao' => 'Balcão',
    ]);

    return [
        'forum' => $forum,
        'unidade' => $unidade,
        'setor' => $setor,
        'arquivado' => $arquivado,
        'contatoLocal' => $contatoLocal,
        'contatoSetor' => $contatoSetor,
    ];
}

it('resolve local, unidade e setor na ordem do navegador', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = favoritos_fixture();

    $this->getJson('/favoritos/dados?chaves='.$forum->chave.','.$setor->chave.','.$unidade->chave)
        ->assertOk()
        ->assertJsonCount(3, 'favoritos')
        ->assertJsonPath('favoritos.0.chave', $forum->chave)
        ->assertJsonPath('favoritos.0.nome', 'Fórum de Linhares')
        ->assertJsonPath('favoritos.0.tipo', 'fórum/órgão')
        ->assertJsonPath('favoritos.0.contexto', 'Linhares')
        // Dois contatos no recorte do fórum: o do local e o do Balcão.
        ->assertJsonPath('favoritos.0.contatos', 2)
        ->assertJsonPath('favoritos.0.url', route('local', $forum->chave))
        ->assertJsonPath('favoritos.1.chave', $setor->chave)
        ->assertJsonPath('favoritos.1.tipo', 'setor')
        ->assertJsonPath('favoritos.1.contexto', 'Secretaria')
        ->assertJsonPath('favoritos.1.contatos', 1)
        ->assertJsonPath('favoritos.1.url', route('local', $unidade->chave).'#'.$setor->chave)
        ->assertJsonPath('favoritos.2.chave', $unidade->chave)
        ->assertJsonPath('favoritos.2.tipo', 'unidade')
        ->assertJsonPath('favoritos.2.nome', 'Secretaria')
        ->assertJsonPath('favoritos.2.contatos', 1)
        ->assertJsonPath('favoritos.2.url', route('local', $unidade->chave));
});

it('chama a Sede de sede no favorito, nunca de estrutura central', function () {
    $sede = Local::factory()->sede()->create(['nome' => 'Sede Administrativa']);

    $this->getJson('/favoritos/dados?chaves='.$sede->chave)
        ->assertOk()
        ->assertJsonPath('favoritos.0.tipo', 'sede')
        ->assertJsonPath('favoritos.0.contexto', 'Espírito Santo');
});

it('descarta código desconhecido, arquivado e de contato sem erro', function () {
    ['arquivado' => $arquivado, 'contatoLocal' => $contatoLocal] = favoritos_fixture();

    $this->getJson('/favoritos/dados?chaves=FOR9999,UNI0999,'.$arquivado->chave.','.$contatoLocal->chave)
        ->assertOk()
        ->assertJsonCount(0, 'favoritos')
        ->assertJsonPath('favoritos', []);
});

it('aceita lista vazia e só separadores', function () {
    $this->getJson('/favoritos/dados')
        ->assertOk()
        ->assertExactJson(['favoritos' => []]);

    $this->getJson('/favoritos/dados?chaves=,,,')
        ->assertOk()
        ->assertExactJson(['favoritos' => []]);
});

it('abre a tela de favoritos com o estado vazio e o rail ativo', function () {
    $this->get('/favoritos')
        ->assertOk()
        ->assertSee('Favoritos')
        ->assertSee('guardados neste navegador')
        ->assertSee('Nenhum favorito ainda.')
        ->assertSee('O favorito é sempre de lugar')
        ->assertSee('fórum/órgão, unidade, setor, serviço de Telefones úteis')
        ->assertSee('Abra um fórum/órgão, uma unidade, um setor ou Telefones úteis e toque na estrela do cabeçalho — em Úteis, cada serviço tem a sua ao lado do nome.')
        ->assertSee('Ver comarcas')
        ->assertSee('Ver sede')
        ->assertSee('Ver telefones úteis')
        ->assertSee('href="'.route('local', 'MUN0000').'"', false)
        ->assertSee('href="'.route('uteis').'"', false)
        ->assertSee('href="'.route('favoritos').'"', false)
        ->assertSee('aria-current="page"', false);
});

it('marca com a estrela o cabeçalho e cada setor da página do local', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor] = favoritos_fixture();

    // No fórum a estrela é do fórum: os setores só existem na página da unidade.
    $this->get('/local/'.$forum->chave)
        ->assertOk()
        ->assertSee('data-favorito="'.$forum->chave.'"', false)
        ->assertSee('Salvar Fórum de Linhares nos favoritos')
        ->assertSee('title="Salvar nos favoritos"', false);

    $this->get('/local/'.$unidade->chave)
        ->assertOk()
        ->assertSee('data-favorito="'.$unidade->chave.'"', false)
        ->assertSee('data-favorito="'.$setor->chave.'"', false)
        ->assertSee('data-favorito-nome="Secretaria"', false);
});

it('marca com a estrela o dono do título do contato, nunca o contato', function () {
    ['forum' => $forum, 'unidade' => $unidade, 'setor' => $setor, 'contatoLocal' => $contatoLocal, 'contatoSetor' => $contatoSetor] = favoritos_fixture();

    $this->get('/contato/'.$contatoLocal->chave)
        ->assertOk()
        ->assertSee('data-favorito="'.$forum->chave.'"', false)
        ->assertDontSee('data-favorito="'.$contatoLocal->chave.'"', false);

    // Contato de setor: a estrela é do setor, o mesmo dono do título; a
    // unidade fica no fio e no "voltar" (17/12/2026).
    $this->get('/contato/'.$contatoSetor->chave)
        ->assertOk()
        ->assertSee('data-favorito="'.$setor->chave.'"', false)
        ->assertDontSee('data-favorito="'.$unidade->chave.'"', false)
        ->assertDontSee('data-favorito="'.$contatoSetor->chave.'"', false);
});

it('resolve Telefones úteis como favorita de lugar, sem contagem de contatos', function () {
    ['forum' => $forum] = favoritos_fixture();

    $this->getJson('/favoritos/dados?chaves=UTEIS,'.$forum->chave)
        ->assertOk()
        ->assertJsonCount(2, 'favoritos')
        ->assertJsonPath('favoritos.0.chave', 'UTEIS')
        ->assertJsonPath('favoritos.0.nome', 'Telefones úteis')
        ->assertJsonPath('favoritos.0.tipo', 'lista')
        ->assertJsonPath('favoritos.0.contexto', 'Espírito Santo')
        ->assertJsonPath('favoritos.0.contatos', null)
        ->assertJsonPath('favoritos.0.url', route('uteis'))
        ->assertJsonPath('favoritos.1.chave', $forum->chave);
});

it('resolve serviço de Telefones úteis como setor, com contagem e âncora do primeiro número', function () {
    TelefoneUtil::factory()->create([
        'chave' => 'UTL0007',
        'nome' => 'Previdência (perícia)',
        'valor' => '0800 283  XXXX',
        'ordem_idx' => 7,
    ]);

    TelefoneUtil::factory()->create([
        'chave' => 'UTL0008',
        'nome' => 'Previdência (perícia)',
        'valor' => '(27) 3381-XXXX',
        'ordem_idx' => 8,
    ]);

    $this->getJson('/favoritos/dados?chaves=UTEIS-PREVIDENCIA-PERICIA,UTEIS-NAO-EXISTE,UTEIS')
        ->assertOk()
        ->assertJsonCount(2, 'favoritos')
        ->assertJsonPath('favoritos.0.chave', 'UTEIS-PREVIDENCIA-PERICIA')
        ->assertJsonPath('favoritos.0.nome', 'Previdência (perícia)')
        ->assertJsonPath('favoritos.0.tipo', 'setor')
        ->assertJsonPath('favoritos.0.contexto', 'Telefones úteis')
        ->assertJsonPath('favoritos.0.contatos', 2)
        ->assertJsonPath('favoritos.0.url', route('uteis').'#UTL0007')
        ->assertJsonPath('favoritos.1.chave', 'UTEIS');
});
